<?php
defined('ABSPATH') || exit;

// Keep the relationship lost by flattening a month grid to plain text. Store only IDs
// and local calendar days. Post visibility, approval and dates are checked again at use.
function ccat18_calendar($xpath,$root) {
    $out=[];
    foreach($xpath->query('.//table[contains(@class,"jet-calendar-grid")]',$root) as $table){
        $caption='.//caption//*[contains(@class,"date-select-label") and contains(@class,"select-';
        $month=trim($xpath->evaluate('string('.$caption.'month")])',$table));
        $year=trim($xpath->evaluate('string('.$caption.'year")])',$table));
        if(!preg_match('/^[A-Za-z]+$/D',$month) || !preg_match('/^\d{4}$/D',$year))continue;
        $first=DateTimeImmutable::createFromFormat('!F Y',$month.' '.$year,wp_timezone());
        if(!$first || strcasecmp($month,$first->format('F'))!==0)continue;
        foreach($xpath->query('.//td[contains(@class,"has-events") and not(contains(@class,"day-pad"))]',$table) as $cell){
            $day=(int)$xpath->evaluate('string(.//*[contains(@class,"__day-date")])',$cell);
            if($day<1 || $day>(int)$first->format('t'))continue;
            $date=$first->format('Y-m-').sprintf('%02d',$day);
            foreach($xpath->query('.//*[@data-post-id and contains(@class,"__day-event")]',$cell) as $entry){
                $pid=(int)$entry->getAttribute('data-post-id');
                if($pid<1 || !trim($entry->textContent))continue;
                $out[$date][$pid]=true;
            }
        }
    }
    return $out;
}
function ccat18_overview($url,$title) {
    $path=ccat12_norm(basename(wp_parse_url($url,PHP_URL_PATH)?:''));
    return preg_match('~^(?:(?:upcoming|special|weekly|live|our) )?(?:events?|events? and specials|events? specials|events? calendar|calendar|what s on|what s happening|shows|concerts)$~D',$path)
        || preg_match('/^(?:upcoming events|events|calendar|events specials|events calendar|what s on)$/D',ccat12_norm($title));
}
function ccat18_simple($q){
    if(preg_match('/^events (?:monday|tuesday|wednesday|thursday|friday|saturday|sunday) of (?:this|next) week$/D',ccat12_norm($q)))return true;
    return (bool)preg_match('/^(?:what(?: s|s| is) (?:happening|going on|on|coming up)|(?:what |any |upcoming )?events(?: are (?:there|happening|coming up))?)(?: for| on)? (?:this week|next week|this weekend|next weekend|tonight|today|tomorrow|(?:(?:next|this) )?(?:monday|tuesday|wednesday|thursday|friday|saturday|sunday))$/D',ccat12_norm($q));
}
function ccat18_resolve($q,$last,$past=[]) {
    if(!$last || !preg_match('/^(?:what about |how about |and )?((?:next |this )?(?:weekend|monday|tuesday|wednesday|thursday|friday|saturday|sunday)|tomorrow|tonight|today|next week)$/D',ccat12_norm($q),$m))return $q;
    $calendarTurn=ccat18_simple($last->question??'') || preg_match('/^Here(?:’s what’s on the calendar\.| are the first \d+ listings\.)/u',$last->answer??'');
    // After an unanswered weekday, require a consecutive chain back to an explicit calendar request.
    $prefix=explode('{date}',ccat_say('missing_calendar'))[0];
    if($prefix!=='' && str_starts_with($last->answer??'',$prefix))$calendarTurn=true;
    if(!$calendarTurn && ($last->answer??'')!==ccat_say('unknown'))return $q;
    // Walk consecutive calendar turns only. An explicit new date always wins.
    if(preg_match('/^(monday|tuesday|wednesday|thursday|friday|saturday|sunday)$/D',$m[1])){
        foreach(array_reverse($past?:[$last]) as $turn){
            $turn=(object)$turn;
            $prev=ccat12_norm($turn->question??'');
            if(preg_match('/\b(this|next) week(?:end)?$/D',$prev,$w)){
                if(ccat18_simple($prev) || ($calendarTurn && preg_match('/^(?:(?:what|how) about |and )?(?:this|next) week(?:end)?$/D',$prev)))
                    return 'Events '.$m[1].' of '.$w[1].' week';
                break;
            }
            if(!preg_match('/^(?:(?:what|how) about |and )?(?:monday|tuesday|wednesday|thursday|friday|saturday|sunday)$/D',$prev))break;
        }
    }
    return $calendarTurn?'Events '.$m[1]:$q;
}
function ccat18_item($url,$pid,$title,$event,$row,$hit){
    if(ccat_sensitive($title,false) || ccat_protected_request($title) || ccat18_stale($title,'bot',true) ||
        (ccat16_classify($title)[2]??false) || preg_match('~(?:https?://|www\.)~i',$title))return null;
    return ['url'=>$url,'pid'=>$pid,'title'=>$title,'row'=>$row,'zone'=>$event['zone'],
        'series'=>$event['old'] || count($event['rows'])>1,'hit'=>$hit,
        'date'=>wp_date('Y-m-d',$row['start'],new DateTimeZone($event['zone']))];
}
// A large initial import can take time. While an approved detail post is still in
// the queue, require its title in searchable calendar text AND an exact day/ID
// match. Failed, removed, restricted and explicitly skipped sources cannot qualify.
function ccat18_pending($calendar,$pending,$text,$q){
    $out=[];
    foreach($calendar as $date=>$ids)foreach(array_intersect_key($pending,$ids) as $pid=>$url){
        $title=ccat12_title($url,[],$pid);
        if($title==='Website' || !str_contains($text,' '.ccat12_norm($title).' '))continue;
        $event=ccat18_event($pid);
        if(!$event)continue;
        foreach(ccat18_matching($event,$q,$title,$url,'') as $row){
            $item=ccat18_item($url,$pid,$title,$event,$row,null);
            if($item && $item['date']===$date)$out[]=$item;
        }
    }
    return $out;
}
function ccat18_occurrence_label($item){
    $r=$item['row'];$zone=new DateTimeZone($item['zone']);
    $label=wp_date('D, M j',$r['start'],$zone);
    if(!$r['day'])$label.=' · '.wp_date('g:i a',$r['start'],$zone);
    if($r['end'] && $r['end']!==$r['start']){
        $cross=wp_date('Ymd',$r['end'],$zone)!==wp_date('Ymd',$r['start'],$zone);
        if($cross || !$r['end_day'])$label.=' – '.wp_date(($cross?'D, M j ':'').($r['end_day']?'':'g:i a'),$r['end'],$zone);
    }
    if($item['zone']!==wp_timezone()->getName())$label.=' '.wp_date('T',$r['start'],$zone);
    return trim($label).' · '.$item['title'];
}
// A closure takes precedence over a recurring special, even on a stale or missing grid.
// Compare local dates for all-day closures and actual intervals for partial closures.
function ccat181_conflict($item,$closed){
    $r=$item['row'];$c=$closed['row'];
    $zone=new DateTimeZone($closed['zone']);
    $begin=$c['start'];$end=$c['until'];
    if(!$end)$end=(new DateTimeImmutable('@'.$begin))->setTimezone($zone)->modify('tomorrow midnight')->getTimestamp();
    return $r['start']<$end && ($r['until']?:$r['start']+1)>$begin;
}
// Build a date-ordered answer from eligible sources only. Never trust a historical
// calendar cell, a copied date or a link to an event removed by the administrator.
function ccat18_schedule(&$pages,$listings,$items,$q){
    if(!$items && !$listings)return null;
    $best='';$bestCount=0;$keys=[];$closures=[];
    foreach($items as $key=>$item){
        if(preg_match('/\b(?:closed|closure)\b/i',$item['title']) &&
            !preg_match('/\b(?:tickets?|sales|reservations?|registration|entries|applications?|closed captioning)\b/i',$item['title']))
            $closures[$key]=$item;
    }
    foreach($items as $key=>$item){
        if(!$item['series'] || isset($closures[$key]))continue;
        foreach($closures as $closed){
            if(!ccat181_conflict($item,$closed))continue;
            unset($items[$key]);
            if($item['hit']!==null)unset($pages[$item['url']]['hits'][$item['hit']]);
            if(empty($pages[$item['url']]['hits']))unset($pages[$item['url']]);
            break;
        }
    }
    foreach($listings as $url=>$calendar){
        $seen=[];
        foreach($items as $key=>$item){
            if(!isset($calendar[$item['date']][$item['pid']]))continue;
            $seen[$key]=true;
        }
        $keys[$url]=$seen;
        if(count($seen)>$bestCount){$best=$url;$bestCount=count($seen);}
        $pages[$url]['score']=max($pages[$url]['score'],$seen?4500+count($seen):900);
        $pages[$url]['why']=$seen?'Calendar · '.count($seen).' matching entries':'Events overview';
    }
    uasort($items,static fn($a,$b)=>$a['row']['start']<=>$b['row']['start']?:strcmp($a['title'],$b['title']));
    $lines=[];$groups=[];
    foreach($items as $key=>$item){
        $label=ccat18_occurrence_label($item);
        if(isset($lines[$label]))continue;
        $lines[$label]=$key;
        if(isset($keys[$best][$key]))$groups[]=$label;
    }
    if($groups){
        $score=$pages[$best]['score'];
        $hits=[];
        foreach(array_slice($groups,0,20) as $label)$hits[]=['text'=>'Event schedule · '.$label,'score'=>$score--];
        $pages[$best]['hits']=$hits;
    }
    if(!$lines || !ccat18_simple($q))return null;
    $body=[];$length=0;
    foreach(array_keys($lines) as $line){
        if(count($body)>=10 || ($length+=strlen($line))>1400)break;
        $body[]='• '.$line;
    }
    if(!$body)return null;
    // Use at most two verified links and only for occurrences actually displayed.
    $urls=[];$details=[];
    foreach(array_slice(array_values($lines),0,count($body)) as $key){
        $item=$items[$key];
        if(isset($keys[$best][$key]))$urls[$best]=true;
        else $details[$item['url']]=true;
    }
    $urls=array_slice(array_keys($urls+$details),0,2);
    $heading=count($lines)>count($body)?'Here are the first '.count($body).' listings.':'Here’s what’s on the calendar.';
    $answer=$heading."\n".implode("\n",$body).($urls?"\n".implode("\n",$urls):'');
    if(ccat_sensitive($answer,false) || ccat18_stale($answer,'bot',true))return null;
    return ccat_response($answer);
}
function ccat18_calendar_reply($rank,$q,$config,$correction) {
    if(!ccat18_simple($q) || $correction || !empty($config['restrictions']))return null;
    if(empty($rank['calendar_reply']))return ccat191_empty_day($rank,$q,$config);
    ccat_trace('review_path','Verified event schedule · local dates · no model request');
    ccat_trace('checks','Approved calendar and current event dates');
    return $rank['calendar_reply'];
}
