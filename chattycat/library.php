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
        if (empty($state['text']) || ccat_sensitive($url,false) || !ccat12_index_for($state,$url)['lines']) continue;
        $path=wp_parse_url($url,PHP_URL_PATH)?:'/';
        $title=$state['title']??'';
        if (!$title && isset($linked[$url])) $title=get_the_title($linked[$url]);
        if (ccat_sensitive($title,false) || ccat_protected_request($title)) $title='';
        $kind=isset($linked[$url])?get_post_type($linked[$url]):'web';
        if (preg_match('~/(locations?|services?|blog|events?)/~i',$path,$m)) $kind=$m[1];
        $title=ccat12_title($url,$state,(int)($linked[$url]??0));
        $label=wp_html_excerpt(trim($kind.' · '.$title.' '.$path),130);
        $score=$url===$current?50:0;
        foreach ($terms as $word) if (strlen($word)>2 && stripos($label,$word)!==false) $score++;
        $list[]=['url'=>$url,'label'=>$label,'title'=>$title,'score'=>$score];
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
// One extra model turn can request any topic. Page IDs are hints within the approved set.
// The request reads only cached, approved content. Time-sensitive listings
// can refresh in the background. Manual sync and private lab runs stay passive.
function ccat191_refresh($bot,$rank,$c){
    if(!empty($c['lab']) || ($c['sync']??'manual')==='manual' || empty($rank['top'][0]))return;
    $row=$rank['top'][0];$url=$row['url'];
    if(empty($row['pid']) || $row['score']<=0 || !ccat16_wanted($bot,$url))return;
    $timely=!empty($row['schedule']) || ccat18_overview($url,$row['title']) || preg_match('/\b(?:specials?|promotions?|daily deals?)\b/i',$row['title']);
    if(!$timely && empty(get_option('ccat_visibility',[])['live']))return;
    $s=get_post_meta($bot,ccat_source_key($url),true);
    $age=$timely?15*MINUTE_IN_SECONDS:DAY_IN_SECONDS;
    if(max($s['attempt']??0,$s['success']??0)>time()-$age || !empty($s['error']) || wp_next_scheduled('ccat_sync_source',[$bot,$url])
        || get_transient('ccat_pull_'.$bot) || !ccat19_current_source($bot,$url))return;
    if(wp_schedule_single_event(time()+3,'ccat_sync_source',[$bot,$url])){
        set_transient('ccat_pull_'.$bot,1,10*MINUTE_IN_SECONDS);
        ccat_trace('freshness','Background page refresh queued');
    }
}

function ccat12_expand($selection,&$sources,&$context,$config,$token,$start) {
    $budget=ccat12_limits();
    $remaining=$budget['seconds']-(microtime(true)-$start);
    if(!is_array($selection) || !isset($config['retrieval_query'])) return $selection;
    $read=$selection['read']??[];
    $query=$selection['search']??'';
    // Only an explicit lookup can trigger more generation. Unknown alone is final.
    if((!$read && !$query) || !empty($selection['answer']) || ($selection['intent']??'')==='unrelated') return $selection;
    if(!$budget['retry'] || $remaining<6) {
        ccat_trace('retry',$budget['retry']?'Time budget reached':'Expanded search disabled');
        return $selection;
    }
    if(!is_string($query) || strlen($query)>350 || ccat_sensitive($query) || ccat_protected_request($query)
        || !is_array($read) || count($read)>$budget['pages']) return [];
    $bot=ccat_bot_id();$pin='';$labels=[];
    foreach($read as $key) {
        if(!is_string($key) || !isset($config['directory'][$key])) return [];
        if(in_array($key,$config['complete_pages']??[],true))continue;
        $entry=$config['directory'][$key];$url=$entry['url'];$labels[]=$entry['label'];
        if($pin==='')$pin=$url;
    }
    if($read && !$labels){
        ccat_trace('retry','All requested pages already supplied in full');
        return ['intent'=>'unknown','answer'=>'','sources'=>[]];
    }
    $read=array_diff($read,$config['complete_pages']??[]);
    $exclude=[];
    if(!$read) foreach($sources as $s) if(!empty($s['page'])) $exclude[$s['page']."\n".$s['text']]=1;
    $reformulated=trim($query.' '.implode(' ',$labels).' '.$config['retrieval_query']);
    $result=ccat12_find($bot,$reformulated,'','fact',true,$pin,$exclude);
    $new=[];$size=0;
    if($read) {
        foreach(array_unique($read) as $key) {
            $url=$config['directory'][$key]['url'];
            $best=$result['pages'][$url]['hits']??[];
            foreach($best as $i=>$hit) {
                if(count($new)>=$budget['passages'] || $size+strlen($hit['text'])>$budget['bytes']/count($read) || $i>=ceil($budget['passages']/count($read))) break;
                $new[$key.'B'.($i+1)]=['text'=>$hit['text'],'page'=>$url];$size+=strlen($hit['text']);
            }
            $size=0;
        }
    } else {
        $pool=ccat_source_map('',$result['text'],'');
        foreach($pool as $k=>$row) if(($result['pages'][$row['page']]['score']??0)>0) $new['R'.$k]=$row;
    }
    foreach($new as $key=>$entry){
        foreach($sources as $existing){
            if(($existing['page']??'')===$entry['page'] && str_contains($existing['text'],$entry['text'])){unset($new[$key]);break;}
        }
    }
    if(!$new) {ccat_trace('retry','No additional matching evidence');return $selection;}
    $seconds=(int)floor($budget['seconds']-(microtime(true)-$start)-4);
    if($seconds<2) {ccat_trace('retry','Time budget reached');return $selection;}
    if(!ccat_reserve($bot,$config['limit'])) {ccat_trace('retry','Request limit reached');return $selection;}
    $sources=$new+$sources;$context['sources']=$sources;$context['directory']=[];$context['read_complete']=true;
    ccat_trace('offered',count($sources).' passages · '.implode(', ',array_unique(array_column($sources,'page'))));
    return ccat_chat_json(ccat_generation_policy($config['order']),$context,$config,$token,1200,min(18,$seconds));
}
function ccat_private_export($id) {
    $list=ccat_library_index($id);
    $out="# Website index\n\n";
    foreach ($list as $row) $out.='- '.$row['label']."\n";
    $links=(array)get_post_meta($id,'_ccat_page_ids',true);
    foreach ($list as $row){
        $url=$row['url'];
        $s=ccat18_trim_snapshot(get_post_meta($id,ccat_source_key($url),true),ccat18_event($links[$url]??0));
        $out.="\n---\n\n".ccat18_clean_lines(ccat_markdown($url,$s));
    }
    $out.="\n## Approved FAQs\n\n".get_post_field('post_content',$id,'raw');
    foreach (ccat_docs($id) as $url=>$item) {
        $state=get_post_meta($id,ccat_doc_key($url),true);
        if (!empty($state['text']) && empty($state['error'])) $out.="\n\n## Approved document\n\n".$state['text'];
    }
    return $out;
}
