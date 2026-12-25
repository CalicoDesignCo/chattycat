<?php
defined('ABSPATH') || exit;

// Store only canonical document URLs. Never pass a supplied URL or its sharing
// parameters through to the HTTP client, the model or the public widget.
function ccat_doc_link($input) {
    if (!is_string($input) || strlen($input)>2048) return '';
    $input=trim($input);
    if (!preg_match('~\Ahttps://docs\.google\.com/document/(?:u/\d+/)?d/(e/)?([A-Za-z0-9_-]{12,200})(?:/(edit|view|preview|export|pub|mobilebasic|copy))?/?(?:\?([^\s#\\\\]*))?(?:#[^\s\\\\]*)?\z~D',$input,$m)) return '';
    $published=$m[1]!=='';
    $action=$m[3]??'';
    if ($published!==($action==='pub')) return '';
    $base='https://docs.google.com/document/d/'.$m[1].$m[2];
    if ($published) return $base.'/pub';
    return $base.'/edit';
}
function ccat_doc_key($url) {
    return '_ccat_doc_'.hash('sha256',$url);
}
function ccat_docs($id,$active=true) {
    $saved=get_post_meta($id,'_ccat_documents',true);
    $docs=[];
    foreach (is_array($saved)?$saved:[] as $url=>$row) {
        if (!$url || !is_array($row) || ccat_doc_link($url)!==$url || ($active && empty($row['enabled']))) continue;
        $docs[$url]=$row;
    }
    return $docs;
}
function ccat_doc_settings($data) {
    $links=$data['doc_url']??[];
    if (!is_array($links) || count($links)>20) return new WP_Error('docs','Use up to 20 Google Docs.');
    $docs=[];
    foreach ($links as $index=>$value) {
        if (is_string($value) && trim($value)==='') continue;
        $url=ccat_doc_link($value);
        if (!$url) return new WP_Error('doc_link','Paste a Google Docs document link or its published web link. Drive folders, Sheets and non-Google links are not supported.');
        if (isset($docs[$url])) return new WP_Error('doc_duplicate','The same Google Doc appears twice. Keep one copy.');
        $label=$data['doc_title'][$index]??'';
        $docs[$url]=['enabled'=>!empty($data['doc_enabled'][$index]),'label'=>is_string($label)?sanitize_text_field($label):''];
    }
    return $docs;
}
function ccat_save_docs($id,$docs,$priority) {
    $previous=ccat_docs($id,false);
    update_post_meta($id,'_ccat_documents',wp_slash($docs));
    update_post_meta($id,'_ccat_doc_priority',$priority==='website'?'website':'docs');
    foreach ($previous as $url=>$entry) {
        if (!empty($docs[$url]['enabled'])) continue;
        wp_clear_scheduled_hook('ccat_sync_doc',[$id,$url]);
        delete_post_meta($id,ccat_doc_key($url));
    }
    $when=time();
    foreach ($docs as $url=>$row) {
        if (empty($row['enabled']) || !empty($previous[$url]['enabled'])) continue;
        wp_schedule_single_event($when,'ccat_sync_doc',[$id,$url]);
        $when+=3;
    }
}
function ccat_doc_redirect($url) {
    // Plain text exports are served by a short-lived, signed Google CDN URL.
    return is_string($url) && preg_match('~\Ahttps://doc-[a-z0-9-]+-docstext\.googleusercontent\.com/[^\s\\\\#]+\z~iD',$url);
}
function ccat_doc_text($url) {
    if (!$url || ccat_doc_link($url)!==$url) throw new RuntimeException('Use a Google Docs link.');
    $published=str_ends_with($url,'/pub');
    $target=$published?$url:substr($url,0,-5).'/export?format=txt';
    $type=$published?'text/html':'text/plain';
    $access='Check sharing. The document must open without signing in and allow text export.';
    for ($i=0;$i<=2;$i++) {
        $response=wp_safe_remote_get($target,[
            'timeout'=>12,'redirection'=>0,'limit_response_size'=>2097153,
            'headers'=>['Accept'=>$type,'Cache-Control'=>'no-cache'],'cookies'=>[],
        ]);
        if (is_wp_error($response)) throw new RuntimeException('Could not reach Google. Try again.');
        $code=wp_remote_retrieve_response_code($response);
        if ($code===200) break;
        if (in_array($code,[301,302,303,307,308],true)) {
            $next=wp_remote_retrieve_header($response,'location');
            if ($published || $i===2 || !ccat_doc_redirect($next)) throw new RuntimeException($access);
            $target=$next;
            continue;
        }
        if (in_array($code,[401,403,404,410],true)) throw new RuntimeException($access);
        throw new RuntimeException('Google returned HTTP '.(int)$code.'. Try again.');
    }
    $mime=strtolower(trim(explode(';',(string)wp_remote_retrieve_header($response,'content-type'))[0]));
    $body=wp_remote_retrieve_body($response);
    if ($mime!==$type) throw new RuntimeException($access);
    if (strlen($body)>2097152) throw new RuntimeException('The download exceeds 2 MB. Split this document.');
    if (str_contains($body,"\0") || !preg_match('//u',$body)) throw new RuntimeException('Expected UTF-8 text.');
    if ($published) {
        // Only the published document body is eligible. Exclude Google navigation and notices.
        $dom=new DOMDocument();
        if (!$body || !@$dom->loadHTML('<?xml encoding="UTF-8">'.$body,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) throw new RuntimeException($access);
        $content=$dom->getElementById('contents');
        if (!$content) throw new RuntimeException('No published document body. Check the published link.');
        $body=ccat_page_text('<main>'.$dom->saveHTML($content).'</main>');
    } elseif (preg_match('~<\s*(?:!doctype|html|head|body|form|script)\b~i',$body)) throw new RuntimeException($access);
    $body=preg_replace('/^\xEF\xBB\xBF/','',$body);
    if (strlen($body)>262144) throw new RuntimeException('The text exceeds 256 KB. Split this document.');
    $lines=[];
    foreach (preg_split('/\R/u',$body) as $line) {
        $line=trim(preg_replace('/[\s\p{Z}]+/u',' ',$line));
        if ($line!=='') $lines[]=$line;
    }
    if (!$lines) throw new RuntimeException('No readable text found. Check the document.');
    return implode("\n",$lines);
}
function ccat_sync_doc($id,$url,&$synced=null) {
    $synced=false;
    if (get_post_type($id)!=='ccat_local_bot' || !isset(ccat_docs($id)[$url])) return 'Document is not enabled.';
    $key=ccat_doc_key($url);
    $old=get_post_meta($id,$key,true);
    $state=['success'=>(int)($old['success']??0),'attempt'=>time()];
    try {
        $lines=explode("\n",ccat_doc_text($url));
        $usable=[];
        foreach ($lines as $line) {
            if (strlen($line)>1000 || ccat_sensitive($line,false) || ccat_protected_request($line)
                || preg_match('~(?:docs|drive)\.google\.com/|googleusercontent\.com/~i',$line)) continue;
            $usable[]=$line;
        }
        if (!$usable) throw new RuntimeException('No eligible paragraphs. Check restricted text and keep each answer under 1,000 bytes.');
        $state['text']=implode("\n",$usable);
        $state['omitted']=count($lines)-count($usable);
        $state['success']=time();
    } catch (RuntimeException $e) {
        // Sharing may have been revoked. Never answer from an old copy after a failed fetch.
        $state['error']=$e->getMessage().' Document excluded until sync succeeds.';
    }
    if (!isset(ccat_docs($id)[$url])) return 'Document is no longer enabled.';
    if ($old==='') add_post_meta($id,$key,wp_slash($state),true);
    else update_post_meta($id,$key,wp_slash($state),$old);
    $current=get_post_meta($id,$key,true);
    $synced=empty($state['error']) && !empty($state['success']) && $current==$state;
    return ccat_source_status(is_array($current)?$current:[]);
}
add_action('ccat_sync_doc','ccat_sync_doc',10,2);

// Keep complete document paragraphs separate from website URLs. Send only a
// bounded set of relevant passages and never the source link or admin label.
function ccat_doc_context($id,$query) {
    $terms=array_slice(ccat_search_terms($query),0,32);
    $matches=[];
    foreach (ccat_docs($id) as $url=>$entry) {
        $state=get_post_meta($id,ccat_doc_key($url),true);
        if (empty($state['text']) || !empty($state['error'])) continue;
        $lines=explode("\n",$state['text']);
        $previous=0;
        foreach ($lines as $line) {
            $score=0;
            foreach ($terms as $term) {
                if (strlen($term)>=2 && stripos($line,$term)!==false) $score++;
            }
            // Retain an answer immediately below a related heading or question.
            $weight=max($score*2,$previous);
            $previous=$score;
            if (!$weight) continue;
            $matches[$line]=max($matches[$line]??0,$weight);
        }
    }
    arsort($matches,SORT_NUMERIC);
    return implode("\n",array_slice(array_keys($matches),0,8));
}
