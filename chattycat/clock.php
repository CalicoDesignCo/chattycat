<?php
defined('ABSPATH') || exit;

// Compare clock values separately from money, dates and other numbers.
// A time must retain its minutes and AM/PM, even when written as "9 PM".
function ccat19_clocks($text,&$times) {
    $times=[];
    return preg_replace_callback('~(?<![\pL\d:])(?:(0?[1-9]|1[0-2])(?::([0-5]\d))?\h*([ap])\.?m\.?|([01]?\d|2[0-3]):([0-5]\d)(?!\s*[ap]\.?m))(?=$|[^\pL\d:])~iu',
        static function($m)use(&$times){
            if(!empty($m[3])){
                $h=(int)$m[1]%12+(strtolower($m[3])==='p'?12:0);
                $minutes=(int)($m[2]??0);
            }else{
                $h=(int)$m[4];$minutes=(int)$m[5];
            }
            $times[]=sprintf('%02d:%02d',$h,$minutes);
            return ' [clock] ';
        },$text);
}

// The schedule comes from WordPress metadata, not an apparent calendar line
// in scraped copy or the model's response.
function ccat19_event_source($selected) {
    if(count($selected)!==1)return null;
    $item=reset($selected);
    if(empty($item['page']))return null;
    $bot=ccat_bot_id();
    $ids=get_post_meta($bot,'_ccat_page_ids',true);
    $pid=(int)($ids[$item['page']]??0);
    $event=ccat18_event($pid);
    if(!$event || count($event['rows'])!==1)return null;
    $row=reset($event['rows']);
    if($row['day'] || $row['status']==='Recent')return null;
    $stamp=ccat18_stamp($row,$event['zone']);
    if(!str_contains($item['text'],$stamp))return null;
    return [$stamp,$row,$event['zone'],ccat12_title($item['page'],[],$pid)];
}

function ccat19_time_question($q) {
    return (bool)preg_match('/\b(?:what time|when|start(?:s|ing)?|begin(?:s|ning)?|end(?:s|ing)?|finish(?:es)?|how late|what day)\b/iu',$q);
}

// Only normalize equivalent display formats. Keep the currency, decimal
// value and context of every amount. Never convert currencies.
function ccat19_money($s) {
    return preg_replace_callback('/([$€£])\h*(\d+(?:,\d{3})*)(?:\.00)?(?!\d|[.,]\d)/u',
        static fn($m)=>$m[1].str_replace(',','',$m[2]),$s);
}

// Identify explicit, ungrounded money and live-inventory claims even when
// optional reviews are off. Never treat a listed time as proof of a booking.
function ccat19_unverified_claim($answer,$selected) {
    if(preg_match('/\b(?:we have (?:\d+ )?(?:seats|tables|tickets|slots) available|(?:seats|tables|tickets|slots) (?:are )?(?:still )?(?:available|left) (?:right now|now|today|tonight)|you(?: are|[’\x27]re) (?:booked|confirmed)|(?:we|i)(?: have|[’\x27]ve)? (?:booked|reserved|charged) (?:you|your))\b/iu',$answer))
        return 'Unverified booking or live inventory';
    if(preg_match_all('/(?:[$€£]\h*\d+(?:[.,]\d+)*|\b\d+(?:[.,]\d+)*\h*(?:dollars?|USD|EUR|GBP)\b)/iu',ccat19_money($answer),$prices)){
        $facts=ccat19_money(implode("\n",array_column($selected,'text')));
        foreach($prices[0] as $value)if(!preg_match('/(?<!\d)'.preg_quote($value,'/').'(?!\d|[.,]\d)/iu',$facts))
            return 'Price absent from cited material';
    }
    return '';
}

// Bypass secondary review only for a simple schedule answer whose time(s),
// order and date(s) match the one verified occurrence. All other claims keep
// their normal review path, including pricing, availability and policy.
function ccat19_time_only($q,$answer,$selected) {
    if(!ccat19_time_question($q) || ccat_price_question($q) || ccat_capacity_question($q) || ccat_policy_question($q))return false;
    if(preg_match('/\b(?:available|availability|reserve|book|sold out|seats?|capacity|tickets?|slots?)\b/iu',$q))return false;
    $event=ccat19_event_source($selected);
    if(!$event)return false;
    [$stamp,$row,$zone,$title]=$event;
    $body=ccat19_clocks($answer,$times);
    ccat19_clocks($stamp,$expected);
    if(!$times || count($times)>2 || array_diff($times,$expected))return false;
    $both=preg_match('/\b(?:start|begin)\w*\b.*\b(?:end|finish)\w*\b/iu',$q);
    $end=preg_match('/\b(?:end|ends|finish|over|until|how late)\b/iu',$q);
    if(count($times)===2){
        if($times!==$expected)return false;
    }elseif($both || $times[0]!==($expected[$end?1:0]??null))return false;
    $tz=new DateTimeZone($zone);
    // Check each explicit weekday/month pair against the actual occurrence.
    $dates=[];
    foreach(['start','end'] as $key)if(!empty($row[$key]))$dates[]=wp_date('D M j Y',$row[$key],$tz);
    if(preg_match_all('/\b(?:(Mon\w*|Tue\w*|Wed\w*|Thu\w*|Fri\w*|Sat\w*|Sun\w*),?\s+)?(Jan\w*|Feb\w*|Mar\w*|Apr\w*|May|Jun\w*|Jul\w*|Aug\w*|Sep\w*|Oct\w*|Nov\w*|Dec\w*)\s+(\d{1,2})(?:,?\s+(\d{4}))?\b/i',$answer,$found,PREG_SET_ORDER)){
        $last=-1;
        foreach($found as $match){
            $date=trim(substr($match[1],0,3).' '.substr($match[2],0,3).' '.(int)$match[3].' '.($match[4]??''));
            $ok=false;
            foreach($dates as $i=>$value)if($i>=$last && stripos(' '.$value.' ',' '.$date.' ')!==false){$ok=true;$last=$i;break;}
            if(!$ok)return false;
        }
    }
    $allowed=$title;
    foreach(['start','end'] as $key)if(!empty($row[$key]))$allowed.=' '.wp_date('l D F M j Y T',$row[$key],$tz);
    $words=static fn($s)=>explode(' ',ccat12_norm($s));
    $allowed.=' the a at from on in to through until and is it its s this that event show celebration party begins begin starts start starting ends end ending finishes runs goes takes place scheduled for will be held local time clock next day following morning';
    return !array_diff($words($body),$words($allowed));
}
