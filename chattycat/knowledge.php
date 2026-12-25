<?php
defined('ABSPATH') || exit;

function ccat_valid_source($url, $origin) {
    $parts = wp_parse_url($url);
    if (!$parts || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) return false;
    $host = strtolower($parts['host'] ?? '');
    $port = isset($parts['port']) ? ':'.$parts['port'] : '';
    return ($parts['scheme'] ?? '') === 'https' && $origin === 'https://'.$host.$port
        && !preg_match('/[\s\\\\]/', $url) && filter_var($url, FILTER_VALIDATE_URL);
}
function ccat_pages($id) {
    $pages = get_post_meta($id,'_ccat_pages',true);
    $origin = get_post_meta($id,'_ccat_origin',true);
    return is_array($pages) ? array_values(array_filter($pages, function ($url) use ($origin) {
        return ccat_valid_source($url,$origin);
    })) : [];
}
function ccat_source_key($url) {
    return '_ccat_source_'.hash('sha256',$url);
}
function ccat_page_text($html) {
    if (!class_exists('DOMDocument')) throw new RuntimeException('Enable the PHP DOM extension on this site.');
    $dom = new DOMDocument();
    if (!$html || !@$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        throw new RuntimeException('Page could not be read.');
    }
    $xpath = new DOMXPath($dom);
    foreach ($xpath->query('//script|//style|//noscript|//nav|//footer|//form|//template|//svg|//textarea|//input|//select|//button|//*[@hidden]|//*[@data-nosnippet]|//*[@aria-hidden="true"]') as $node) {
        $node->parentNode->removeChild($node);
    }
    // Calico review carousels contain guest comments, not approved business facts.
    foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " cgr-reviews ")]') as $reviews) {
        $reviews->parentNode->removeChild($reviews);
    }
    $root = $xpath->query('//main|//*[@role="main"]')->item(0) ?: $xpath->query('//article')->item(0) ?: $dom->getElementsByTagName('body')->item(0);
    if (!$root) throw new RuntimeException('No readable page body.');
    foreach ($xpath->query('.//a[@href]', $root) as $link) {
        $href = $link->getAttribute('href');
        if (preg_match('~^(https?://|/(?!/)|tel:|mailto:)~i',$href)) $link->appendChild($dom->createTextNode(' ('.$href.') '));
    }
    // Ignore HTML source line wrapping. Only block boundaries should split evidence.
    foreach ($xpath->query('.//text()',$root) as $node) {
        $node->nodeValue=preg_replace('/\s+/u',' ',$node->nodeValue);
    }
    foreach ($xpath->query('.//p|.//div|.//li|.//br|.//h1|.//h2|.//h3|.//tr|.//td',$root) as $block) {
        $block->appendChild($dom->createTextNode("\n"));
    }
    // Keep paragraphs for evidence verification. Normalize spacing within each block.
    $lines=preg_split('/\R/u',$root->textContent);
    $lines=array_map(static fn($line)=>trim(preg_replace('/\s+/u',' ',$line)),$lines);
    $text=implode("\n",array_filter($lines,'strlen'));
    if ($text === '') throw new RuntimeException('No readable text.');
    return $text;
}
function ccat_sync_page($id, $url,$timeout=10,&$synced=null) {
    $synced=false;
    if (get_post_type($id)!=='ccat_local_bot' || !ccat16_wanted($id,$url)) return 'Page is no longer selected.';
    $key = ccat_source_key($url);
    $old = get_post_meta($id,$key,true);
    $state = is_array($old) ? $old : [];
    $linked=get_post_meta($id,'_ccat_page_ids',true);
    if (!ccat16_post_ok($linked[$url]??0,$url)) {
        delete_post_meta($id,$key);
        return 'Unavailable or no longer public. Scan again.';
    }
    try {
        $res = wp_safe_remote_get($url,['timeout'=>$timeout,'redirection'=>0,'limit_response_size'=>2097153,'headers'=>['Accept'=>'text/html','Cache-Control'=>'no-cache','Pragma'=>'no-cache']]);
        if (is_wp_error($res)) throw new RuntimeException($res->get_error_message());
        $status = wp_remote_retrieve_response_code($res);
        if ($status!==200) throw new RuntimeException('HTTP '.$status.'. For redirects, select the final page URL.');
        if (stripos(wp_remote_retrieve_header($res,'content-type'),'text/html')!==0) throw new RuntimeException('Select an HTML page.');
        $body = wp_remote_retrieve_body($res);
        if (strlen($body)>2097152) throw new RuntimeException('Page exceeds the 2 MB download limit.');
        if(preg_match('~<body[^>]*class=["\x27][^"\x27]*\b(?:logged-in|woocommerce-account|post-password-required)\b|class=["\x27]post-password-form|id=["\x27]wpadminbar~i',$body)){
            $status=403;throw new RuntimeException('Protected or personalized response.');
        }
        $state['text'] = ccat_page_text($body);
        $state['v16']=1;
        $state['source_url']=$url;
        $state['source_id']=(int)($linked[$url]??0);
        [$state['title'],$state['markdown'],$visible]=ccat_clean_html($body);
        if(!$visible || preg_match('/\b(noindex|none|nosnippet)\b/i',(string)wp_remote_retrieve_header($res,'x-robots-tag'))){
            $status=403;throw new RuntimeException('Indexing restricted by website.');
        }
        ccat12_public_snapshot($res,$visible,(int)($linked[$url]??0),$state);
        $state['index']=ccat12_index($state);
        $state['revision']=isset($linked[$url])?get_post_field('post_modified_gmt',$linked[$url]):'';
        $state['success'] = time();
        $state['error'] = '';
    } catch (RuntimeException $error) {
        $state=is_array($old)?$old:[];
        if(isset($status) && in_array($status,[401,403,404,410],true)) $state=[];
        $state['error'] = $error->getMessage();
    }
    $state['attempt'] = time();
    if (!ccat16_wanted($id,$url) || !ccat16_post_ok($linked[$url]??0,$url)) return 'Page removed during sync.';
    // A slower request must not overwrite a snapshot another worker has just saved.
    if ($old === '') add_post_meta($id,$key,wp_slash($state),true);
    else update_post_meta($id,$key,wp_slash($state),$old);
    $saved = get_post_meta($id,$key,true);
    $synced=empty($state['error']) && !empty($state['success']) && $saved==$state;
    return ccat_source_status(is_array($saved) ? $saved : []);
}
function ccat_source_status($state) {
    $success = empty($state['success']) ? 'No successful sync yet' : 'Last successful sync '.ccat_at($state['success'],'M j, Y · g:i a T');
    if (!empty($state['omitted'])) $success.=' · '.$state['omitted'].' long or restricted paragraphs skipped';
    return empty($state['error']) ? $success : $success.'. Latest attempt failed: '.$state['error'];
}
add_action('ccat_schedule_sources',function () {
    $config=ccat_site_config();
    ccat_schedule_library($config);
    if ($config['sync']==='manual') return;
    ccat16_scan();
    $ids = get_posts(['post_type'=>'ccat_local_bot','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids']);
    $when = time();
    foreach ($ids as $id) {
        foreach (['ccat_sync_doc'=>array_keys(ccat_docs($id))] as $hook=>$urls) {
            foreach ($urls as $url) {
                if (!wp_next_scheduled($hook,[$id,$url])) wp_schedule_single_event($when,$hook,[$id,$url]);
                $when += 3;
            }
        }
    }
});
add_action('ccat_sync_source','ccat_sync_page',10,2);
register_deactivation_hook(__DIR__.'/chattycat.php',function () {
    wp_unschedule_hook('ccat_sync_source');
    wp_unschedule_hook('ccat_sync_doc');
    wp_unschedule_hook('ccat_schedule_sources');
});

function ccat_visible_post($id,$url) {
    $post=get_post($id);
    return $post && $post->post_status==='publish' && !$post->post_password && is_post_type_viewable($post->post_type) && get_post_meta($id,'_yoast_wpseo_meta-robots-noindex',true)!=='1' && get_permalink($post)===$url;
}
// Fit relevant passages from the selected pages into the reply context.
function ccat_current_page($id, $path) {
    if (!is_string($path) || !str_starts_with($path,'/') || str_starts_with($path,'//')) return '';
    $path = rtrim(explode('?',explode('#',$path)[0])[0],'/');
    foreach (ccat_pages($id) as $url) {
        if (wp_parse_url($url,PHP_URL_QUERY)!==null) continue;
        if (rtrim((string)wp_parse_url($url,PHP_URL_PATH),'/') === $path) return $url;
    }
    return '';
}

function ccat_search_terms($query) {
    $terms = array_unique(preg_split('/[^\p{L}\p{N}]+/u',strtolower($query),-1,PREG_SPLIT_NO_EMPTY));
    return array_diff($terms,['the','and','for','are','what','does','can','you','with','that','have','how','your','any','about','from','they','this']);
}

function ccat_website_context($id,$query,$current='',$topic=null) {
    $terms=ccat_search_terms(ccat_library_search($query));
    // Expanded search terms (e.g. "opening") must not reclassify a resolved request.
    $hours=($topic??ccat_request_type($query))==='hours';
    $subject=ccat_search_terms(preg_replace(ccat_day_pattern(),'',preg_replace('/\b(?:when|hours?|open|closing|close|closed|opening|appointment|schedule|time|business|location|branch)\b/iu','',$query)));
    $candidates = [];
    $linked=get_post_meta($id,'_ccat_page_ids',true);
    foreach (ccat_pages($id) as $url) {
        if (isset($linked[$url]) && !ccat_visible_post($linked[$url],$url)) continue;
        $state = get_post_meta($id,ccat_source_key($url),true);
        if (empty($state['text'])) continue;
        $chunks=[];
        foreach (array_intersect_key(explode("\n",$state['text']),ccat12_index_for($state,$url)['lines']) as $line) {
            $line=ccat16_filename($line);
            $parts=explode("\n",wordwrap($line,1400,"\n"));
            foreach ($parts as $part) {
                if (trim($part)!=='') $chunks[]=(count($parts)>1?'[excerpt] ':'').trim($part);
            }
        }
        $branch=false;
        foreach ($subject as $term) if (strlen($term)>2 && stripos(wp_parse_url($url,PHP_URL_PATH)?:'',$term)!==false) $branch=true;
        foreach ($chunks as $index=>$chunk) {
            $score = $url===$current ? 5 : 0;
            foreach ($terms as $term) {
                if (strlen($term)<2) continue;
                $score += min(4,substr_count(strtolower($chunk),$term)) + (stripos($url,$term)!==false ? 2 : 0);
            }
            if ($hours) {
                $schedule=preg_match('/\b(?:by appointment|appointment[s ]+only|open daily|closed|holiday hours|24 hours|noon|midnight|\d{1,2}:\d{2}|\d{1,2}\s*[ap]\.?m)\b/iu',$chunk);
                if ($schedule) $score+=$branch?30:8;
                if ($branch && preg_match('/\bhours\b/iu',$chunk)) $score+=8;
            }
            $candidates[] = ['score'=>$score,'index'=>$index,'text'=>$url."\n".$chunk];
        }
    }
    usort($candidates,function ($a,$b) {return ($b['score']<=>$a['score']) ?: ($a['index']<=>$b['index']);});
    $best=array_column(array_slice($candidates,0,16),'text');
    if ($current) {
        $onPage=array_filter($candidates,static fn($x)=>str_starts_with($x['text'],$current."\n"));
        $best=array_unique(array_merge(array_column(array_slice($onPage,0,3),'text'),$best));
    }
    return implode("\n\n",$best);
}
