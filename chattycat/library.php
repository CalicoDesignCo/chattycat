<?php
defined('ABSPATH') || exit;

// Markdown is derived from anonymous HTML, never from a logged-in page.
// Store both the readable blocks and the outline in the existing post snapshot.
function ccat_clean_html($html) {
    $dom=new DOMDocument();
    if (!$html || !@$dom->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return ['','',false];
    $xp=new DOMXPath($dom);
    $title=trim($xp->query('//title')->item(0)->textContent??'');
    $public=true;
    foreach ($xp->query('//meta[@name]') as $meta) {
        if (preg_match('/^(robots|googlebot|bingbot)$/i',$meta->getAttribute('name')) &&
            preg_match('/\b(noindex|none|nosnippet)\b/i',$meta->getAttribute('content'))) $public=false;
    }
    foreach ($xp->query('//header|//aside|//*[@data-nosnippet]|//*[@aria-hidden="true"]|//textarea|//input|//select|//button') as $el) $el->parentNode->removeChild($el);
    foreach ($xp->query('//h1|//h2|//h3|//h4|//h5|//h6|//li') as $el) {
        $prefix=$el->tagName==='li'?'- ':str_repeat('#',min(6,(int)substr($el->tagName,1)+1)).' ';
        $el->insertBefore($dom->createTextNode($prefix),$el->firstChild);
        if (in_array($el->tagName,['h4','h5','h6'],true)) $el->appendChild($dom->createElement('br'));
    }
    try {$body=ccat_page_text($dom->saveHTML());} catch (Throwable $e) {return ['','',false];}
    $lines=[];
    foreach (explode("\n",$body) as $line) {
        if (ccat_sensitive($line,false) || ccat_protected_request($line)) continue;
        $line=preg_replace('~(https?://[^\s?#)]+)[?#][^\s)]*~i','$1',$line);
        if ($line!=='' && $line!=='-') $lines[]=$line;
    }
    return [trim(preg_replace('/\s+/u',' ',$title)),implode("\n\n",$lines),$public];
}
function ccat_markdown($url,$state) {
    $title=$state['title']??'';
    if (!$title || ccat_sensitive($title,false)) $title=wp_parse_url($url,PHP_URL_PATH)?:'Home';
    $md=$state['markdown']??'';
    if (!$md) $md=implode("\n\n",array_filter(explode("\n",$state['text']??''),static fn($s)=>!ccat_sensitive($s,false) && !ccat_protected_request($s)));
    return '# '.$title."\n\n".strtok($url,'?')."\n\n".$md."\n";
}
function ccat_library_index($id,$search='',$current='') {
    $linked=get_post_meta($id,'_ccat_page_ids',true);
    $list=[];$terms=ccat_search_terms($search);
    foreach (ccat_pages($id) as $url) {
        if (isset($linked[$url]) && !ccat_visible_post($linked[$url],$url)) continue;
        $state=get_post_meta($id,ccat_source_key($url),true);
        if (empty($state['text']) || ccat_sensitive($url,false)) continue;
        $path=wp_parse_url($url,PHP_URL_PATH)?:'/';
        $title=$state['title']??'';
        if (!$title && isset($linked[$url])) $title=get_the_title($linked[$url]);
        if (ccat_sensitive($title,false) || ccat_protected_request($title)) $title='';
        $kind=isset($linked[$url])?get_post_type($linked[$url]):'web';
        if (preg_match('~/(locations?|services?|blog|events?)/~i',$path,$m)) $kind=$m[1];
        $label=wp_html_excerpt(trim($kind.' · '.$title.' '.$path),130);
        $score=$url===$current?50:0;
        foreach ($terms as $word) if (strlen($word)>2 && stripos($label,$word)!==false) $score++;
        $list[]=['url'=>$url,'label'=>$label,'score'=>$score];
    }
    usort($list,static fn($a,$b)=>$b['score']<=>$a['score']);
    return $list;
}
function ccat_library_search($query) {
    $sets=['airport terminal flight pickup transfer transportation chauffeur','gallery photos pictures images fleet',
        'appointment schedule hours opening closed','address directions location branch','cost price pricing rate fee fare',
        'book appointment reserve reservation','parking garage valet','menu dining food dishes','refund cancel cancellation reschedule'];
    $extra=[];
    foreach ($sets as $set) if (preg_match('/\b(?:'.str_replace(' ','|',$set).')s?\b/iu',$query)) $extra[]=$set;
    return $query.' '.implode(' ',array_slice($extra,0,2));
}
// A model can request opaque IDs only. Never load a URL supplied by a visitor or model.
function ccat_read_pages($selection,&$sources,&$context,$config,$token,$start) {
    $ids=$selection['read']??[];
    $map=$config['directory']??[];
    if (!is_array($ids) || !$ids || count($ids)>3 || !$map || microtime(true)-$start>14) return [];
    foreach ($ids as $k) if (!is_string($k) || !isset($map[$k])) return [];
    $bot=ccat_bot_id();$added=[];$opts=get_option('ccat_visibility',[]);
    $linked=get_post_meta($bot,'_ccat_page_ids',true);
    foreach (array_unique($ids) as $k) {
        $url=$map[$k]['url'];
        if (!in_array($url,ccat_pages($bot),true) || (isset($linked[$url]) && !ccat_visible_post($linked[$url],$url))) continue;
        $state=get_post_meta($bot,ccat_source_key($url),true);
        if (!empty($opts['live']) && $k===$ids[0] && !empty($linked[$url]) &&
            ($state['success']??0)<time()-DAY_IN_SECONDS && !get_transient('ccat_pull_'.$bot)) {
            set_transient('ccat_pull_'.$bot,1,10*MINUTE_IN_SECONDS);
            ccat_sync_page($bot,$url,3);
            $state=get_post_meta($bot,ccat_source_key($url),true);
        }
        if (empty($state['text'])) continue;
        $md=ccat_markdown($url,$state);
        $n=0;
        foreach (explode("\n\n",$md) as $line) {
            if ($n>=50 || strlen(implode('',array_column($added,'text')))>18000) break;
            if (strlen($line)>1900 || !$line || ccat_sensitive($line,false) || ccat_protected_request($line)) continue;
            $added[$k.'B'.(++$n)]=['text'=>$line,'page'=>$url];
        }
    }
    if (!$added || microtime(true)-$start>18 || !ccat_reserve($bot,$config['limit'])) return [];
    $sources=$added+$sources; $context['sources']=$sources;
    $context['directory']=[];$context['read_complete']=true;
    ccat_trace('offered','Additional approved pages · '.implode(', ',array_unique(array_column($sources,'page'))));
    return ccat_chat_json(ccat_generation_policy($config['order']),$context,$config,$token,1200,min(14,max(3,(int)(24-(microtime(true)-$start)))));
}
function ccat_private_export($id) {
    $list=ccat_library_index($id);
    $out="# Website index\n\n";
    foreach ($list as $row) $out.='- '.$row['label']."\n";
    foreach ($list as $row) $out.="\n---\n\n".ccat_markdown($row['url'],get_post_meta($id,ccat_source_key($row['url']),true));
    $out.="\n## Approved FAQs\n\n".get_post_field('post_content',$id,'raw');
    foreach (ccat_docs($id) as $url=>$item) {
        $state=get_post_meta($id,ccat_doc_key($url),true);
        if (!empty($state['text']) && empty($state['error'])) $out.="\n\n## Approved document\n\n".$state['text'];
    }
    return $out;
}
