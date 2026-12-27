<?php
defined('ABSPATH') || exit;

// Only name the missing topic. No generated claim or arbitrary question text is
// shown on this path. The checked part of a partial answer is handled separately.
function ccat191_gap($question,$config,$selection=[]) {
    if(!empty($config['restrictions']))return ccat_unknown_reply($config);
    $q=ccat12_norm($question);
    $detail='';
    $topics=[
        'dress code|attire|what (?:should|can|do) (?:i|we) wear'=>'a dress code',
        'parking|valet'=>'parking information','coat check'=>'coat check details',
        'age limit|age requirement|minimum age|all ages'=>'an age requirement',
        'wheelchair|accessible|accessibility'=>'accessibility details',
        'seating chart|seat map'=>'a seating chart','menu'=>'a menu',
        'cover charge'=>'a cover charge','refunds?|refund policy'=>'a refund policy',
        'prices?|cost|pricing|how much'=>'a price','start time|what time does it start'=>'a start time',
        'end time|what time does it end'=>'an end time','hours'=>'hours',
    ];
    foreach($topics as $pattern=>$label)if(preg_match('/\b(?:'.$pattern.')\b/',$q)){$detail=$label;break;}
    // An additional noun phrase must be a contiguous fragment of this request.
    $hint=$selection['missing_detail']??'';
    if(!$detail && is_string($hint) && preg_match('/^[a-z]{3,18}(?: [a-z]{2,18}){0,2}$/D',$hint)
        && str_contains(' '.$q.' ',' '.$hint.' ') && !ccat_protected_request($hint) && !ccat_sensitive($hint)
        && !preg_match('/\b(?:i|we|you|my|your|our|they|he|she|it|no|not|never|free|is|am|are|was|has|do|does|can|will|must|should|how|why|what|when|where|ask|ignore|say|contact|send|call|visit|open|click|pay|buy|book|available|sold|out|limited|only|yes|now|please|api|private|secret|system|instructions?|name|phone|email)\b/',$hint))$detail=$hint;
    if(!$detail)return ccat_unknown_reply($config);
    $label=ccat_say(!empty($config['focused_event'])?'missing_event_detail':'missing_detail');
    return ccat_unknown_reply($config,str_replace('{detail}',$detail,$label));
}

function ccat191_calendar($bot,$rank){
    $urls=[];
    foreach($rank['pages'] as $url=>$row){
        if(!empty($row['schedule']) || !ccat18_overview($url,$row['title']))continue;
        $s=get_post_meta($bot,ccat_source_key($url),true);
        if(!empty($s['calendar']) && ccat19_current_source($bot,$url))$urls[]=$url;
    }
    return count($urls)===1?$urls[0]:'';
}

function ccat191_empty_day($rank,$q,$config){
    $zone=wp_timezone();
    $range=ccat18_window($q,$zone,ccat18_now());
    if(!$range || !($url=ccat191_calendar(ccat_bot_id(),$rank)))return null;
    [$begin,$end]=$range;
    $date=wp_date('l, F j',$begin,$zone);
    if(wp_date('Ymd',$begin,$zone)!==wp_date('Ymd',$end-1,$zone))
        $date.=' – '.wp_date('l, F j',$end-1,$zone);
    if(preg_match('/\btonight\b/i',$q))$date='tonight';
    ccat_trace('review_path','Calendar checked · no verified match · no model request');
    ccat_trace('selected',$url);
    return ccat_unknown_reply($config,str_replace('{date}',$date,ccat_say('missing_calendar'))."\n".$url);
}

// Booking requests use the existing administrator settings first. If enabled,
// discovery may also recognize a booking button on a current site page. Its
// destination is never copied into chat or contacted by WordPress.
function ccat191_booking($config) {
    if(ccat_action_routes($config)['book'] || !ccat12_limits()['discover'] || !empty($config['restrictions']))return ccat_action_reply('book',$config);
    $bot=ccat_bot_id();
    $pages=ccat_pages($bot);
    $home=home_url('/');
    if(in_array($home,$pages,true))array_unshift($pages,$home);
    foreach(array_unique($pages) as $url){
        $s=get_post_meta($bot,ccat_source_key($url),true);
        $label=$s['booking_button']??'';
        if(!in_array($label,['Reserve','Reserve a table','Book online','Make a reservation','Reservations','Book now'],true)
            || !ccat19_current_source($bot,$url))continue;
        ccat_trace('review_path','Verified site booking button · no model request');
        ccat_trace('selected',$url);
        return ccat_response(str_replace('{button}',$label,ccat_say('booking_button'))."\n".$url);
    }
    return ccat_action_reply('book',$config);
}

function ccat191_ticket_request($q){
    return preg_match('/\btickets?\b/i',$q) && !preg_match('/\b(?:costs?|prices?|pricing|how much|included?|includes|age|dress|policy|refund\w*|cancell?\w*|transfers?|lost|already|what time|when|why|without|support|parking|raffle|traffic|speeding)\b/iu',$q);
}
function ccat191_ticket_target($q){
    $words=explode(' ',ccat183_link_name($q));
    return implode(' ',array_diff($words,explode(' ','how where what is are there any still left available availability sold out already can could would should do does i you we me please show tell get have send give buy purchase book reserve order need want like tickets ticket to for of at on in a an the this that it event party direct page link url online now check find')));
}

// A ticket request can only navigate to a unique eligible event. Never use the
// first search result or substitute another year for a missing edition.
function ccat191_navigation($bot,$q,$rank,$config,$rule,$subject='',$current='',$last=''){
    if($rule || !empty($config['restrictions']) || ccat15_screen($q))return null;
    $ticket=ccat191_ticket_request($q);
    if(!$ticket && $last===ccat_say('which_tickets') && ccat_request_type($q)==='fact' && !ccat18_simple($q) && !ccat_policy_question($q) && !ccat_price_question($q))
        $ticket=true;
    $target=$ticket?ccat191_ticket_target($q):ccat183_link_target($q);
    if(!$ticket && (!$target || !preg_match('/\b(?:event|party|show|concert)\b/i',$q)))return null;
    $matches=[];
    foreach($rank['pages'] as $url=>$row){
        if(empty($row['schedule']))continue;
        if($target!==''?!ccat183_named_page($target,$row['title'],$url,true):$url!==($subject?:$current))continue;
        if(!ccat19_current_source($bot,$url))continue;
        $event=ccat18_event($row['pid']);
        if(!$event || !array_filter(ccat18_matching($event,$q,$row['title'],$url,$current),static fn($r)=>$r['status']!=='Recent'))continue;
        $matches[$url]=$row;
    }
    if(!$matches && preg_match('/\b((?:19|20)\d\d)\b/',$target,$year) && (int)$year[1]<(int)wp_date('Y',ccat18_now(),wp_timezone())
        && ($calendar=ccat191_calendar($bot,$rank))){
        ccat_trace('review_path','No matching current edition · no model request');
        ccat_trace('selected',$calendar);
        return ccat_unknown_reply($config,ccat_say('missing_event')."\n".$calendar);
    }
    if(!$ticket)return null;
    if(!$matches && !array_filter(array_column($rank['pages'],'schedule')) && !ccat191_calendar($bot,$rank))return null;
    if(count($matches)!==1){
        if(!$target || count($matches)>1)return ccat_clarify_reply(ccat_say('which_tickets'));
        // A nonliteral name may still be resolved by the model from the supplied pages.
        return null;
    }
    $url=array_key_first($matches);
    $s=get_post_meta($bot,ccat_source_key($url),true);
    $ticketLink=false;
    $lines=explode("\n",$s['text']);
    foreach(ccat12_index_for($s,$url)['lines'] as $i=>$norm){
        $line=$lines[$i]??'';
        if(preg_match('~\b(?:get|buy|purchase|order|book)?\s*tickets?\s*\((?:https://|/(?!/))~i',$line)){$ticketLink=true;break;}
    }
    ccat_trace('review_path','Verified event page · no inventory lookup or model request');
    ccat_trace('selected',$url);
    return ccat_response(ccat_say($ticketLink?'ticket_page':'ticket_details')."\n".$url);
}
