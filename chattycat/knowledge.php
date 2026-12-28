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
    if(!is_array($pages) || !$pages)return [];
    $origin = get_post_meta($id,'_ccat_origin',true);
    // Also enforce the saved rule on older snapshots and URLs saved before a
    // post was published. Markdown uses the separate shared source list.
    $policy=ccat16_policy();
    $links=[];
    $filtered=$policy['urls_off'] || $policy['quarantine'] || !empty($policy['excluded_types']) || !empty($policy['branches']);
    if($filtered){
        // Discovery already resolved sitemap URLs, including non-posts (0).
        // Only legacy addresses need a new WordPress lookup during chat.
        $links=(array)get_post_meta($id,'_ccat_page_ids',true)+(array)get_option('ccat16_sources',[]);
        $ids=array_filter(array_intersect_key($links,array_flip($pages)));
        foreach(array_chunk($ids,100) as $batch)_prime_post_caches($batch,false,false);
    }
    return array_values(array_filter($pages, function ($url) use ($origin,$policy,$links,$filtered) {
        if(!ccat_valid_source($url,$origin))return false;
        if(!$filtered)return true;
        $pid=$links[$url]??url_to_postid($url);
        return $pid?!ccat261_paused($pid,$policy):!ccat262_urls_off($policy);
    }));
}
function ccat_source_key($url) {
    return '_ccat_source_'.hash('sha256',$url);
}
function ccat_page_text($html,&$calendar=null,&$button=null,&$images=null,&$anchors=null) {
    if (!class_exists('DOMDocument')) throw new RuntimeException('Enable the PHP DOM extension on this site.');
    $dom = new DOMDocument();
    if (!$html || !@$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        throw new RuntimeException('Page could not be read.');
    }
    $xpath = new DOMXPath($dom);
    if(is_array($anchors))$anchors=ccat280_anchors($xpath);
    $button='';
    // Remember a known public navigation label only, never its external URL.
    foreach($xpath->query('//a[@href and (ancestor::header or ancestor::nav or ancestor::*[@data-elementor-type="header"])]') as $a){
        if($xpath->query('ancestor-or-self::*[@hidden or @data-nosnippet or @aria-hidden="true" or self::template or self::form]',$a)->length)continue;
        if(!preg_match('~^(?:https://|/(?!/))~i',trim($a->getAttribute('href'))))continue;
        $label=trim(preg_replace('/\s+/u',' ',$a->textContent));
        foreach(['Reserve','Reserve a table','Book online','Make a reservation','Reservations','Book now'] as $choice){
            if(strcasecmp($label,$choice)===0){$button=$choice;break 2;}
        }
    }
    foreach ($xpath->query('//script|//style|//noscript|//nav|//footer|//form|//template|//svg|//textarea|//input|//select|//button|//*[@hidden]|//*[@data-nosnippet]|//*[@aria-hidden="true"]') as $node) {
        $node->parentNode->removeChild($node);
    }
    // Calico review carousels contain guest comments, not approved business facts.
    foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " cgr-reviews ")]') as $reviews) {
        $reviews->parentNode->removeChild($reviews);
    }
    $root = $xpath->query('//main|//*[@role="main"]')->item(0) ?: $xpath->query('//article')->item(0) ?: $dom->getElementsByTagName('body')->item(0);
    if (!$root) throw new RuntimeException('No readable page body.');
    if(is_array($images))$images=ccat20_image_list($xpath,$root);
    $calendar=str_contains($html,'jet-calendar-grid')?ccat18_calendar($xpath,$root):[];
    foreach ($xpath->query('.//a[@href]', $root) as $link) {
        $href = $link->getAttribute('href');
        // Preserve the visible link text, without adding navigation URLs to the page index.
        if(is_array($anchors) && ccat280_url(trim($href)))continue;
        if (preg_match('~^(https?://|/(?!/)|tel:|mailto:)~i',$href)) $link->appendChild($dom->createTextNode(' ('.$href.') '));
    }
    // Ignore HTML source line wrapping. Only block boundaries should split evidence.
    foreach ($xpath->query('.//text()',$root) as $node) {
        $node->nodeValue=preg_replace('/\s+/u',' ',$node->nodeValue);
    }
    // Compact calendars can put the day number and event label in adjacent inline elements.
    if($calendar)foreach($xpath->query('.//*[contains(@class,"__day-date") or contains(@class,"date-select-label")]',$root) as $label){
        $label->appendChild($dom->createTextNode("\n"));
    }
    foreach ($xpath->query('.//p|.//div|.//li|.//br|.//h1|.//h2|.//h3|.//tr|.//td',$root) as $block) {
        $block->appendChild($dom->createTextNode("\n"));
    }
    // Keep paragraphs for evidence verification. Normalize spacing within each block.
    $lines=preg_split('/\R/u',$root->textContent);
    $lines=array_map(static fn($line)=>trim(preg_replace('/\s+/u',' ',$line)),$lines);
    $text=implode("\n",array_filter($lines,'strlen'));
    if($text==='' && !empty($images))$text='Menu images';
    if ($text === '') throw new RuntimeException('No readable text.');
    return $text;
}
function ccat181_timeout($error){
    return is_string($error) && preg_match('/\b(?:curl error 28|timed out|timeout|HTTP 408|HTTP 504)\b/i',$error);
}
function ccat181_queue_retry($id,$url,$attempt,$offset=0){
    if($attempt>=2 || !ccat16_wanted($id,$url))return;
    $args=[$id,$url];
    if(!wp_next_scheduled('ccat181_retry',$args))
        wp_schedule_single_event(time()+($attempt?600:120)+$offset,'ccat181_retry',$args);
}
add_action('ccat181_retry',static function($id,$url){
    if(!ccat16_wanted($id,$url))return;
    $s=get_post_meta($id,ccat_source_key($url),true);
    $n=(int)($s['retry']??0);
    if($n>=2 || !ccat181_timeout($s['error']??''))return;
    ccat_sync_page($id,$url,$n?25:18,$ok,$n+1);
},10,2);
// Recover existing timeouts once after upgrading, without re-fetching the entire library.
add_action('init',static function(){
    if(get_option('ccat181_recovered'))return;
    $id=ccat_bot_id();
    if(!$id || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return;
    $offset=0;
    foreach(ccat16_all($id) as $url){
        $s=get_post_meta($id,ccat_source_key($url),true);
        if(!ccat181_timeout($s['error']??''))continue;
        ccat181_queue_retry($id,$url,(int)($s['retry']??0),$offset);
        $offset+=20;
    }
    update_option('ccat181_recovered',1,false);
},40);
function ccat_sync_page($id, $url,$timeout=10,&$synced=null,$attempt=0) {
    $synced=false;
    if (get_post_type($id)!=='ccat_local_bot' || !ccat16_wanted($id,$url)) return 'Page is no longer selected.';
    $key = ccat_source_key($url);
    $old = get_post_meta($id,$key,true);
    $state = is_array($old) ? $old : [];
    $linked=get_post_meta($id,'_ccat_page_ids',true);
    if ($reason=ccat18_reason($linked[$url]??0)) { ccat18_sweep(); return $reason; }
    if (!ccat16_post_ok($linked[$url]??0,$url)) {
        ccat16_forget($id,$url);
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
        $opt=get_post_meta($id,ccat20_image_key($url),true);
        $images=!empty($opt['on']) && ccat20_images_ok($id,$url)?[]:null;
        $anchors=in_array($url,ccat_pages($id),true)?[]:null;
        $state['text'] = ccat_page_text($body,$calendar,$button,$images,$anchors);
        unset($state['menu_images']);
        if(is_array($images))$state['menu_images']=$images;
        $state['booking_button']=$button;
        $state['calendar']=$calendar;
        $state['v16']=1;
        $state['source_url']=$url;
        $state['source_id']=(int)($linked[$url]??0);
        [$state['title'],$state['markdown'],$visible]=ccat_clean_html($body);
        if(!$visible || preg_match('/\b(noindex|none|nosnippet)\b/i',(string)wp_remote_retrieve_header($res,'x-robots-tag'))){
            $status=403;throw new RuntimeException('Indexing restricted by website.');
        }
        ccat12_public_snapshot($res,$visible,(int)($linked[$url]??0),$state);
        // A public Markdown selection alone does not make a page a referrer.
        $state['anchors']=!empty($state['allow_public']) && is_array($anchors)?$anchors:[];
        $state=ccat18_trim_snapshot($state,ccat18_event($linked[$url]??0));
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
    unset($state['retry']);
    if(ccat181_timeout($state['error']??''))$state['retry']=$attempt;
    if (!ccat16_wanted($id,$url) || !ccat16_post_ok($linked[$url]??0,$url)) return 'Page removed during sync.';
    // A slower request must not overwrite a snapshot another worker has just saved.
    if ($old === '') add_post_meta($id,$key,wp_slash($state),true);
    else update_post_meta($id,$key,wp_slash($state),$old);
    $saved = get_post_meta($id,$key,true);
    $synced=empty($state['error']) && !empty($state['success']) && $saved==$state;
    if($synced && isset($state['menu_images']))ccat20_images_schedule($id,$url,$state);
    if($saved==$state){
        wp_clear_scheduled_hook('ccat181_retry',[$id,$url]);
        if(isset($state['retry']))ccat181_queue_retry($id,$url,$attempt);
    }
    return ccat_source_status(is_array($saved) ? $saved : []);
}
function ccat_source_status($state) {
    $success = empty($state['success']) ? 'No successful sync yet' : 'Last successful sync '.ccat_at($state['success'],'M j, Y · g:i a T');
    if (isset($state['rows'])) {
        $success.=' · '.$state['rows'].($state['rows']===1?' row synced':' rows synced');
        if (!empty($state['omitted'])) $success.=' · '.$state['omitted'].($state['omitted']===1?' restricted row skipped':' restricted rows skipped');
    } elseif (!empty($state['omitted'])) $success.=' · '.$state['omitted'].' long or restricted paragraphs skipped';
    $retry='';
    if(isset($state['retry']))$retry=$state['retry']>=2?' · Both retries failed. Check this source.':' · Automatic retry '.($state['retry']+1).' of 2 pending';
    return empty($state['error']) ? $success : $success.'. Latest attempt failed: '.$state['error'].$retry;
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
// On upgrade, pick up an existing site-wide reservation button on one
// previously approved page. No external destination or new page is fetched.
add_action('init',static function(){
    if(get_option('ccat191_nav_ready'))return;
    $id=ccat_bot_id();
    if(!$id || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return;
    $c=ccat_site_config();
    if($c['sync']!=='manual' && ccat12_limits()['discover'] && !ccat_action_routes($c)['book']){
        $urls=ccat_pages($id);
        $home=home_url('/');
        if(in_array($home,$urls,true))array_unshift($urls,$home);
        foreach($urls as $url){
            $s=get_post_meta($id,ccat_source_key($url),true);
            if(!ccat19_current_source($id,$url))continue;
            if(!isset($s['booking_button']))ccat16_schedule($id,[$url]);
            break;
        }
    }
    update_option('ccat191_nav_ready',1,false);
},45);
register_deactivation_hook(__DIR__.'/chattycat.php',function () {
    wp_unschedule_hook('ccat_sync_source');
    wp_unschedule_hook('ccat181_retry');
    delete_option('ccat181_recovered');
    wp_unschedule_hook('ccat_sync_doc');
    wp_unschedule_hook('ccat_schedule_sources');
});

function ccat_visible_post($id,$url) {
    return !ccat18_reason($id) && ccat181_public_post($id,$url);
}
function ccat181_public_post($id,$url) {
    $post=get_post($id);
    return $post && $post->post_status==='publish' && !$post->post_password && is_post_type_viewable($post->post_type) && get_post_meta($id,'_yoast_wpseo_meta-robots-noindex',true)!=='1' && get_permalink($post)===$url;
}
// Fit relevant passages from the selected pages into the reply context.
function ccat_current_page($id, $path) {
    if (!is_string($path) || !str_starts_with($path,'/') || str_starts_with($path,'//')) return '';
    $path = rtrim(explode('?',explode('#',$path)[0])[0],'/');
    $ids=(array)get_post_meta($id,'_ccat_page_ids',true);
    foreach (ccat_pages($id) as $url) {
        if (ccat18_reason($ids[$url]??0)) continue;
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
        $state=ccat18_trim_snapshot($state,ccat18_event($linked[$url]??0));
        $chunks=[];
        foreach (array_intersect_key(explode("\n",$state['text']),ccat12_index_for($state,$url)['lines']) as $line) {
            if(ccat18_stale($line,'bot',ccat18_agenda($query)))continue;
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
