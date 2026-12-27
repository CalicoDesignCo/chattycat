<?php
defined('ABSPATH') || exit;

// Store no visitor data or raw field values. A row describes one occurrence in absolute seconds.
function ccat18_now() { return (int)apply_filters('ccat_event_now',time()); }
function ccat18_zone($map) {
    $key=$map['zone']??'site';
    return $key==='site' ? wp_timezone() : new DateTimeZone($key);
}
function ccat18_keys() {
    return ['start'=>'Start date','end'=>'End date','clock'=>'Start time','until'=>'End time','config'=>'Recurrence settings'];
}
function ccat18_formats() {
    return ['auto'=>'Auto · ISO, compact date or timestamp','unix'=>'Unix · seconds or milliseconds','iso'=>'YYYY-MM-DD or ISO date and time',
        'ymd'=>'YYYYMMDD','mdy'=>'MM/DD/YYYY','dmy'=>'DD/MM/YYYY'];
}
function ccat18_storage() {
    return ['auto'=>'Auto · JetEngine or Unix','wall'=>'JetEngine · local clock','utc'=>'Unix · actual instant'];
}
function ccat18_types() {
    $out=[];
    foreach(get_post_types(['public'=>true],'objects') as $t) {
        if(!ccat_excluded_type($t) && is_post_type_viewable($t)) $out[$t->name]=$t->labels->name;
    }
    return $out;
}
function ccat18_detect($type,$label='') {
    return (bool)preg_match('/(?:^|[\s_-])(?:events?|concerts?|gigs?|performances?|shows?)(?:$|[\s_-])/i',$type.' '.$label);
}
function ccat18_map($type) {
    $maps=get_option('ccat18_maps',[]);
    $t=get_post_type_object($type);
    $defaults=['on'=>ccat18_detect($type,$t->labels->name??''),'zone'=>'site','format'=>'auto','storage'=>'auto'];
    return ($maps[$type]??[])+$defaults+array_fill_keys(array_keys(ccat18_keys()),'auto');
}
function ccat18_fields($map,$keys) {
    $pick=static function($name,$options)use($map,$keys){
        $v=$map[$name]??'auto';
        if($v!=='auto')return $v;
        foreach($options as $k)if(in_array($k,$keys,true))return $k;
        return '';
    };
    $s=$pick('start',['advanced_date','date-start','start_date','event_start_date','event_start','event-start','event-date','event_date','_EventStartDate','start_datetime','start-date','date','calendar-start-date']);
    return ['start'=>$s,'end'=>$pick('end',[$s.'__end_date','end_date','date-end','event-end-date','event_end_date','event_end','event-end','_EventEndDate','end_datetime','end-date','calendar-end-date']),
        'clock'=>$pick('clock',['start_time','time-start','event_time','event-time','event_start_time','start-time','time']),
        'until'=>$pick('until',['end_time','time-end','event_end_time','event-end-time','end-time']),
        'config'=>$pick('config',[$s.'__config'])];
}
function ccat18_values($raw,$depth=0) {
    if($depth>6)return ['!invalid'];
    if(is_string($raw) && str_starts_with(ltrim($raw),'[')){
        $raw=json_decode($raw,true,8);
        if(!is_array($raw))return ['!invalid'];
    }
    if(!is_array($raw))return is_scalar($raw)?[trim((string)$raw)]:['!invalid'];
    $out=[];
    foreach($raw as $k=>$v) {
        if(!is_int($k))return ['!invalid'];
        foreach(ccat18_values($v,$depth+1) as $x){
            if(count($out)>=10000)return ['!invalid'];
            $out[]=$x;
        }
    }
    return $out;
}
function ccat18_clock($clock) {
    if(!preg_match('/^(\d{1,2})(?::([0-5]\d)(?::([0-5]\d))?)?\s*([ap]m)?$/iD',trim($clock),$m))return false;
    $hour=(int)$m[1];
    if(!empty($m[4])){
        if($hour<1 || $hour>12)return false;
        $hour=$hour%12+(strtolower($m[4])==='pm'?12:0);
    }elseif($hour>23 || !isset($m[2]))return false;
    return sprintf('%02d:%02d:%02d',$hour,$m[2]??0,$m[3]??0);
}
function ccat18_date($v,$fmt,$wall,$tz,$clock='') {
    $dt=null;$day=false;
    if(($fmt==='auto'||$fmt==='unix') && preg_match('/^(?:\d{9,10}|\d{12,13})$/D',$v)){
        $stamp=strlen($v)>10?intdiv((int)$v,1000):(int)$v;
        if(!$wall)$dt=(new DateTimeImmutable('@'.$stamp))->setTimezone($tz);
        else $v=gmdate('Y-m-d H:i:s',$stamp);
        $fmt='iso';
        $day=($dt?$dt->format('H:i:s'):gmdate('H:i:s',$stamp))==='00:00:00';
    }
    if(!$dt){
        if(($fmt==='ymd'||$fmt==='auto') && preg_match('/^\d{8}$/D',$v))
            $v=substr($v,0,4).'-'.substr($v,4,2).'-'.substr($v,6);
        elseif(in_array($fmt,['mdy','dmy'],true) && preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})(.*)$~D',$v,$m))
            $v=sprintf('%04d-%02d-%02d%s',$m[3],$m[$fmt==='mdy'?1:2],$m[$fmt==='mdy'?2:1],$m[4]);
        elseif(!in_array($fmt,['iso','auto'],true))return false;
        if(!preg_match('/^(\d{4}-\d\d-\d\d)(?:[T ]([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?(Z|[+-](?:0\d|1[0-4]):[0-5]\d)?)?$/D',$v,$m))return false;
        $day=$day||!isset($m[2]);
        $base=$m[1].' '.($m[2]??'00').':'.($m[3]??'00').':'.($m[4]??'00');
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s'.(!empty($m[5])?'P':''),$base.($m[5]??''),$tz);
        if(!$dt || $dt->format('Y-m-d H:i:s')!==$base)return false;
        $dt=$dt->setTimezone($tz);
    }
    if($clock!==''){
        $h=ccat18_clock($clock);
        if($h===false)return false;
        $day=false;
        $dt=$dt->setTime(...array_map('intval',explode(':',$h)));
        if($dt->format('H:i:s')!==$h)return false;
    }
    return [$dt,$day];
}
function ccat18_occurrences($pid,$map) {
    $keys=get_post_custom_keys($pid)?:[];
    $fields=ccat18_fields($map,$keys);
    if($map['start']==='auto' && $fields['start'] && get_post_meta($pid,$fields['start'],true)===''){
        $keys=array_values(array_filter($keys,static fn($key)=>get_post_meta($pid,$key,true)!==''));
        $fields=ccat18_fields($map,$keys);
    }
    if(!$fields['start'])return [];
    $cfg=$fields['config']?get_post_meta($pid,$fields['config'],true):[];
    if(is_string($cfg))$cfg=json_decode($cfg,true,10);
    if(!is_array($cfg))$cfg=[];
    $data=[];
    foreach(['start','end','clock','until'] as $k){
        $values=$fields[$k]?ccat18_values(get_post_meta($pid,$fields[$k],false)):[];
        $data[$k]=$values===['']?[]:$values;
    }
    if(str_ends_with($fields['end'],'__end_date'))$data['end']=array_map(static fn($v)=>$v==='0'?'':$v,$data['end']);
    foreach(['clock','until','end'] as $k)if(!array_filter($data[$k],'strlen'))$data[$k]=[];
    $n=count($data['start']);
    if(!$n || ($data['end'] && count($data['end'])!==$n))return [];
    foreach(['clock','until'] as $k)if(!in_array(count($data[$k]),[0,1,$n],true))return [];
    $tz=ccat18_zone($map);$format=$map['format'];
    $wall=$map['storage']==='wall'||($map['storage']==='auto' &&
        ($fields['config'] || str_ends_with($fields['end'],'__end_date') || in_array($fields['start'],['advanced_date','date-start','event-date','calendar-start-date'],true)));
    $out=[];
    foreach($data['start'] as $i=>$raw){
        $startTime=$data['clock'][$i]??$data['clock'][0]??'';
        $endTime=$data['until'][$i]??$data['until'][0]??'';
        // Some sites keep a display label alongside the actual start, e.g. "10am-3pm Sat & Sun".
        if($map['clock']==='auto' && !$startTime && $fields['clock']!=='time'){
            $label=get_post_meta($pid,'time',true);
            if(is_string($label) && preg_match('/\b(\d{1,2}(?::\d\d)?\s*[ap]m\s*[-–—]\s*\d{1,2}(?::\d\d)?\s*[ap]m)\b/iu',$label,$t)){
                $base=ccat18_date($raw,$format,$wall,$tz);
                if($base && !$base[1] && $base[0]->format('H:i:s')===ccat18_clock(preg_split('/[-–—]/u',$t[1])[0]))$startTime=$t[1];
            }
        }
        if($map['clock']==='auto' && $fields['clock']==='time' && $startTime && !ccat18_clock($startTime)){
            if(preg_match('/\b(\d{1,2}(?::\d\d)?\s*[ap]m\s*[-–—]\s*\d{1,2}(?::\d\d)?\s*[ap]m)\b/iu',$startTime,$t))$startTime=$t[1];
            elseif($fields['config'])$startTime='';
        }
        if(preg_match('/^([\d:]+\s*(?:am|pm)?)\s*[-–—]\s*([\d:]+\s*(am|pm)?)$/iu',$startTime,$m)){
            $startTime=trim($m[1]);$endTime=$endTime?:trim($m[2]);
            if(!preg_match('/[ap]m/i',$startTime) && !empty($m[3]) && (int)$startTime<=(int)$endTime)$startTime.=$m[3];
        }
        if($map['until']==='')$endTime='';
        $rawEnd=$data['end'][$i]??'';
        $endFormat=$format;
        if($rawEnd==='' && $n===1 && $map['end']==='auto' && !empty($cfg['is_end_date']) && is_string($cfg['end_date']??null)){
            $rawEnd=$cfg['end_date'];$endFormat='iso';
        }
        if($map['clock']!=='' && !$startTime && is_string($cfg['time']??null) && preg_match('/^(\d{9,10}|\d{12,13}|\d{4}-\d\d-\d\d)$/D',$raw)){
            $midnight=ccat18_date($raw,$format,$wall,$tz);
            if($midnight && $midnight[1])$startTime=$cfg['time'];
        }
        if($map['until']!=='' && !$endTime && is_string($cfg['end_time']??null))$endTime=$cfg['end_time'];
        $start=ccat18_date($raw,$format,$wall,$tz,$startTime);
        if(!$start)return [];
        [$from,$day]=$start;
        $end=null;$endDay=false;
        if($rawEnd!=='' || $endTime!==''){
            $until=$rawEnd!==''?ccat18_date($rawEnd,$endFormat,$wall,$tz,$endTime):
                ccat18_date($from->format('Y-m-d'),'iso',false,$tz,$endTime);
            if(!$until)return [];
            [$end,$endDay]=$until;
            if($end<$from && $from->format('Y-m-d')===$end->format('Y-m-d') && $endTime!=='')$end=$end->modify('+1 day');
            if($end<$from && !($endDay && $end->format('Y-m-d')===$from->format('Y-m-d')))return [];
        }
        $a=$from->getTimestamp();$b=$end?$end->getTimestamp():0;
        $out[$a]=['start'=>$a,'end'=>$b,'day'=>$day,'end_day'=>$endDay,
            'until'=>$endDay?$end->modify('+1 day')->getTimestamp():($b?:($day?$from->modify('+1 day')->getTimestamp():0)),
            'expires'=>($b?:$a)+48*HOUR_IN_SECONDS];
    }
    // JetEngine may expose all occurrences as repeated meta, or one seed and a bounded weekly rule.
    // Never generate extra dates when explicit rows exist, or extrapolate an open or ambiguous rule.
    if($n===1 && !empty($cfg['is_recurring'])){
        if(($cfg['recurring']??'')!=='weekly')return [];
        if(($cfg['end']??'')!=='on_date' || empty($cfg['week_days']) || !is_array($cfg['week_days']) ||
            !is_string($cfg['end_after_date']??null) || !empty($cfg['exceptions']) || !empty($cfg['exclude_dates']))return [];
        $limit=ccat18_date($cfg['end_after_date'],'iso',false,$tz);
        $period=(int)($cfg['recurring_period']??1);
        $days=array_map('intval',$cfg['week_days']);
        if(!$limit || $period<1 || min($days)<1 || max($days)>7 || $limit[0]->format('Y-m-d')<$from->format('Y-m-d'))return [];
        $daysLeft=(int)$from->setTime(0,0)->diff($limit[0]->setTime(0,0))->days;
        if($daysLeft>10000)return [];
        $seed=$out[$a];$out=[];
        for($j=0;$j<=$daysLeft;$j++){
            $date=$from->modify("+$j days");
            if(!in_array((int)$date->format('N'),$days,true) || intdiv((int)$from->format('N')-1+$j,7)%$period)continue;
            $next=$seed;
            foreach(['start','end','until'] as $k)if($seed[$k]){
                $next[$k]=(new DateTimeImmutable('@'.$seed[$k]))->setTimezone($tz)->modify("+$j days")->getTimestamp();
            }
            $next['expires']=($next['end']?:$next['start'])+48*HOUR_IN_SECONDS;
            $out[$next['start']]=$next;
        }
    }
    ksort($out,SORT_NUMERIC);
    return array_values($out);
}
function ccat18_status($row,$now) {
    if($now>$row['expires'])return 'Expired';
    if($row['start']>$now)return 'Upcoming';
    if($row['until']>$now)return 'In progress';
    return 'Recent';
}
function ccat18_event($pid,$map=null,$now=null) {
    if(!$pid)return null;
    $type=get_post_type($pid);
    if(!$type)return null;
    $map??=ccat18_map($type);
    if(empty($map['on']))return null;
    $now??=ccat18_now();
    $cache=$pid.':'.$now.':'.serialize($map);
    if(isset($GLOBALS['ccat18_events'][$cache]))return $GLOBALS['ccat18_events'][$cache];
    $rows=ccat18_occurrences($pid,$map);
    $kept=[];$old=0;$status=$rows?'Expired':'Needs review';
    $priorities=['Needs review'=>0,'Expired'=>1,'Recent'=>2,'Upcoming'=>3,'In progress'=>4];
    foreach($rows as $r){
        $label=ccat18_status($r,$now);
        if($label==='Expired'){$old++;continue;}
        $kept[]=$r+['status'=>$label];
        if($priorities[$label]>$priorities[$status])$status=$label;
    }
    return $GLOBALS['ccat18_events'][$cache]=['rows'=>$kept,'status'=>$status,'old'=>$old,'zone'=>ccat18_zone($map)->getName()];
}
function ccat18_stamp($r,$zone){
    $tz=new DateTimeZone($zone);
    $a=wp_date($r['day']?'D, M j, Y':'D, M j, Y g:i a T',$r['start'],$tz);
    if(!$r['end'] || ($r['end_day'] && wp_date('Ymd',$r['start'],$tz)===wp_date('Ymd',$r['end'],$tz)))return $a;
    return $a.' – '.wp_date($r['end_day']?'D, M j, Y':'D, M j, Y g:i a T',$r['end'],$tz);
}
