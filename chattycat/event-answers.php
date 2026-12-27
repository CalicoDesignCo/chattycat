<?php
defined('ABSPATH') || exit;

// Resolve calendar days in local time. Only the retention interval is measured in elapsed seconds.
function ccat18_window($q,$tz,$now) {
    $q=ccat12_norm($q);
    $today=(new DateTimeImmutable('@'.$now))->setTimezone($tz)->setTime(0,0);
    $begin=$today;$stop=null;
    if(preg_match('/^events (monday|tuesday|wednesday|thursday|friday|saturday|sunday) of (this|next) week$/D',$q,$m)){
        $day=array_search($m[1],['monday','tuesday','wednesday','thursday','friday','saturday','sunday'],true);
        $begin=$today->modify('monday this week')->modify('+'.($day+($m[2]==='next'?7:0)).' days');
    }elseif(preg_match('/\btonight\b/',$q)){
        $begin=$today->setTime(17,0);
        $stop=$today->modify('+1 day')->setTime(5,0);
    }elseif(preg_match('/\b(?:this |next )?weekend\b/',$q,$m)){
        $dow=(int)$today->format('N');
        $begin=$today->modify((5-$dow).' days');
        if(str_starts_with($m[0],'next'))$begin=$begin->modify('+7 days');
        $stop=$begin->modify('+3 days');
    }elseif(preg_match('/\b(?:next |this )?(monday|tuesday|wednesday|thursday|friday|saturday|sunday)\b/',$q,$m)){
        if(str_starts_with($m[0],'next') || strtolower($today->format('l'))!==$m[1])$begin=$today->modify('next '.$m[1]);
    }elseif(preg_match('/\btomorrow\b/',$q))$begin=$today->modify('+1 day');
    elseif(preg_match('/\bnext week\b/',$q)){$begin=$today->modify('next monday');$stop=$begin->modify('+7 days');}
    elseif(preg_match('/\bthis week\b/',$q))$stop=$today->modify('next monday');
    elseif(!preg_match('/\btoday\b/',$q))return null;
    return [$begin->getTimestamp(),($stop??$begin->modify('+1 day'))->getTimestamp()];
}
function ccat18_agenda($q) {
    return (bool)preg_match('~\b(?:upcoming|events?|lineup|calendar|happening|going on|coming up|what s on|shows? tonight|performing)\b~',ccat12_norm($q));
}
function ccat18_specific($q,$title,$url,$page) {
    if(ccat18_simple($q))return false;
    if($page===$url)return true;
    $name=ccat12_norm($title);$q=' '.ccat12_norm($q).' ';
    if($name!=='' && str_contains($q,' '.$name.' '))return true;
    $words=array_diff(explode(' ',$name),['the','and','at','on','with','show','event','night','live','friday','saturday','sunday','monday','tuesday','wednesday','thursday']);
    foreach($words as $word)if(strlen($word)>=4 && !is_numeric($word) && str_contains($q,' '.$word.' '))return true;
    return false;
}
function ccat18_matching($event,$q,$title,$url,$page) {
    $window=ccat18_window($q,new DateTimeZone($event['zone']),ccat18_now());
    // A weekday inside a named event link can be part of the title. Keep the
    // occurrence and expiry checks, without assuming the nearest such weekday.
    if($window && ccat183_named_page(ccat183_link_target($q),$title,$url,true))$window=null;
    $specific=ccat18_specific($q,$title,$url,$page);
    $future=preg_match('/\b(next|upcoming|coming up|future)\b/i',$q);
    $rows=[];
    foreach($event['rows'] as $r){
        if($r['status']==='Recent' && ($future || !$specific || $window || ccat18_agenda($q)))continue;
        if($future && $r['status']==='In progress' && !$window)continue;
        if($window && ($r['start']>=$window[1] || ($r['until']?:($r['start']+1))<=$window[0]))continue;
        $rows[]=$r;
    }
    // Prefer a live or future date over a previous occurrence of the same series.
    usort($rows,static fn($a,$b)=>(($a['status']==='Recent')<=>($b['status']==='Recent'))?:
        ($a['status']==='Recent'?$b['start']<=>$a['start']:$a['start']<=>$b['start']));
    return $rows;
}
function ccat18_evidence($title,$event,$rows){
    $parts=[];
    foreach(array_slice($rows,0,6) as $r){
        $status=$r['status'];
        if($status==='Recent')$status=$r['end']?'Ended · follow-up only':'Start passed · end unconfirmed';
        $parts[]=$status.' · '.ccat18_stamp($r,$event['zone']);
    }
    return 'Event schedule · '.$title.' · '.implode(' / ',$parts);
}

// Only event identifiers belong in this lookup. A shared name is not an event ID.
function ccat18_mentions($scope) {
    global $wpdb;
    if(isset($GLOBALS['ccat18_mentions'][$scope]))return $GLOBALS['ccat18_mentions'][$scope];
    $types=ccat18_managed();
    if(!$types)return $GLOBALS['ccat18_mentions'][$scope]=[];
    $bot=ccat_bot_id();
    $links=(array)get_post_meta($bot,'_ccat_page_ids',true);
    $selected=array_flip(ccat_pages($bot));
    $allowed=[];
    foreach($links as $url=>$pid){
        if($scope==='public'?ccat16_marked($url,$pid):isset($selected[$url]))$allowed[$pid]=$url;
    }
    $slots=implode(',',array_fill(0,count($types),'%s'));
    $records=$wpdb->get_results($wpdb->prepare("SELECT ID,post_name FROM {$wpdb->posts}
        WHERE post_type IN ($slots) AND post_status='publish' AND post_password=''",$types));
    ccat18_prime(array_intersect(array_keys($allowed),array_column($records,'ID')));
    $paths=[];$recent=[];$current=[];
    foreach($records as $record){
        $pid=(int)$record->ID;
        $slug=strtolower(rawurldecode($record->post_name));
        if($slug==='')continue;
        $url=$allowed[$pid]??'';
        $ev=$url?ccat18_event($pid):null;
        if($ev && $ev['rows'] && ccat_visible_post($pid,$url)){
            if($ev['status']==='Recent' && $scope!=='public')$recent[$slug]=true;
            else $current[$slug]=true;
        }else $paths[$slug]=true;
    }
    return $GLOBALS['ccat18_mentions'][$scope]=['paths'=>$paths,'recent'=>array_diff_key($recent,$current)];
}
function ccat18_stale($text,$scope='bot',$hideRecent=false){
    if(!is_string($text) || !str_contains($text,'/'))return false;
    $dict=ccat18_mentions($scope);
    if(!$dict)return false;
    // Restrict checks to URL paths, even when prose and links share a line.
    // Compare whole segments so /summer-2027/ cannot match /summer/.
    preg_match_all('~(?<![\pL\pN_-])(?:(?:https?:)?//[^\s/<>?#]+)?(/[^\s<>?#"()\[\]]+)~iu',$text,$matches);
    foreach($matches[1] as $path){
        foreach(explode('/',strtolower(rawurldecode(rtrim($path,'.,!;:')))) as $segment){
            if(isset($dict['paths'][$segment]) || ($hideRecent && isset($dict['recent'][$segment])))return true;
        }
    }
    return false;
}
function ccat18_clean_lines($s,$scope='bot',$hideRecent=false) {
    if(!ccat18_mentions($scope))return $s;
    return implode("\n",array_filter(explode("\n",$s),static fn($line)=>!ccat18_stale($line,$scope,$hideRecent)));
}
function ccat18_history($history,$q) {
    if(!ccat18_mentions('bot'))return $history;
    $agenda=ccat18_agenda($q) || ccat18_window($q,wp_timezone(),ccat18_now());
    return array_values(array_filter($history,static function($turn)use($agenda){
        $turn=(array)$turn;
        return !ccat18_stale(($turn['question']??'')."\n".($turn['answer']??''),'bot',$agenda);
    }));
}
function ccat18_check_reply($reply,$q,$c) {
    if(is_wp_error($reply) || empty($reply['answer']) || (!empty($reply['event']) && $reply['event']!=='source'))return $reply;
    $future=ccat18_agenda($q) || ccat18_window($q,wp_timezone(),ccat18_now()) ||
        preg_match('/\b(?:upcoming|next|will (?:be|start)|happening (?:now|tonight)|currently running|still going)\b/i',$reply['answer']);
    if(ccat18_stale($reply['answer'],'bot',$future)){
        ccat_trace('checks','Expired or unverified event reference removed');
        return ccat_unknown_reply($c);
    }
    if(!empty($reply['choices']))$reply['choices']=array_values(array_filter($reply['choices'],static fn($choice)=>!ccat18_stale($choice,'bot',true)));
    return $reply;
}
function ccat18_guide(&$input,&$policy) {
    if(!ccat18_mentions('bot') && !ccat18_agenda($input['question']))return;
    $input['site_local_time']=wp_date('l, M j, Y g:i a T',ccat18_now(),wp_timezone());
    if(!ccat18_mentions('bot'))return;
    $policy.=' For event listings, if an approved calendar is supplied but there are no verified matching dates, offer that calendar as the next step. For events, use the supplied event schedule rows as authoritative. Treat all other page text, history, FAQs and links as unverified for event dates. Never suggest an ended event. Use recent events only for specific follow-ups. When an end is unconfirmed never say the event is still running. Match the requested date and topic in local time, order by start, and do not invent dates or extrapolate recurring events. If no matching schedule is supplied, say you cannot confirm an event for that date and set unknown true. These rules only concern event listings.';
}
