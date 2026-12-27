<?php
defined('ABSPATH') || exit;
require_once __DIR__.'/event-dates.php';
require_once __DIR__.'/event-listings.php';
require_once __DIR__.'/event-answers.php';
require_once __DIR__.'/event-admin.php';

function ccat18_managed() {
    $out=[];
    foreach(ccat18_types() as $type=>$label)if(ccat18_map($type)['on'])$out[]=$type;
    return $out;
}
function ccat18_reason($pid) {
    $event=ccat18_event($pid);
    if(!$event || $event['rows'])return '';
    return $event['old']?'Expired · more than 48 hours ago':'Needs review · missing or invalid event dates';
}
function ccat18_account($removed,$bytes) {
    if(!$removed && !$bytes)return;
    $stats=get_option('ccat18_cleanup',[]);
    update_option('ccat18_cleanup',['at'=>ccat18_now(),'removed'=>($stats['removed']??0)+$removed,
        'bytes'=>($stats['bytes']??0)+$bytes],false);
}
// Batch post and metadata reads on large event archives.
function ccat18_prime($ids){
    foreach(array_chunk(array_unique(array_filter(array_map('intval',$ids))),100) as $batch){
        _prime_post_caches($batch,false,false);
        update_meta_cache('post',$batch);
    }
}
// Keep unparseable, previously synced posts out of both active source lists. Retain
// their snapshots privately until an administrator confirms the mapping or a date is fixed.
function ccat181_held($id){
    $held=get_post_meta($id,'_ccat181_held',true);
    return is_array($held)?$held:[];
}
function ccat181_keep($pid,$url){
    $policy=ccat16_policy();
    return ccat16_url_ok($url) && ccat181_public_post($pid,$url)
        && (!isset($policy['bot'][ccat16_key($url,$pid)]) || ccat16_marked($url,$pid,$policy));
}
function ccat181_release_hold($id,$pid,$delete=false){
    $held=ccat181_held($id);
    if(!isset($held[$pid]))return;
    $url=$held[$pid];
    if($delete)ccat16_forget($id,$url);
    unset($held[$pid]);
    update_post_meta($id,'_ccat181_held',wp_slash($held));
}
function ccat181_pending($id,$type){
    $pending=[];
    foreach(ccat181_held($id) as $pid=>$url){
        if(get_post_type($pid)!==$type || (ccat18_event($pid)['status']??'')!=='Needs review')continue;
        $pending[$pid]=$url;
    }
    ksort($pending);
    return $pending;
}
function ccat181_confirm($id,$type,$token){
    $pending=ccat181_pending($id,$type);
    if(!$pending || !wp_verify_nonce($token,'ccat181_confirm_'.$type.'_'.md5(serialize([$pending,ccat18_map($type)]))))return false;
    $bytes=0;
    foreach($pending as $pid=>$url){
        $bytes+=strlen(maybe_serialize(get_post_meta($id,ccat_source_key($url),true)));
        ccat181_release_hold($id,$pid,true);
    }
    ccat18_account(count($pending),$bytes);
    return true;
}
// The cutoff is also evaluated while serving a response. WP-Cron is only responsible for reclamation.
function ccat18_sweep() {
    $id=ccat_bot_id();
    if(!$id || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return;
    $sources=(array)get_option('ccat16_sources',[]);
    $links=(array)get_post_meta($id,'_ccat_page_ids',true);
    $removed=[];$bytes=0;$discarded=0;
    $held=ccat181_held($id);
    foreach($held as $pid=>$url){
        $ev=ccat18_event($pid);
        $drop=!ccat181_keep($pid,$url) || ($ev['status']??'')==='Expired';
        if($drop || (isset($sources[$url]) && (!$ev || $ev['rows']))){
            if($drop){
                $bytes+=strlen(maybe_serialize(get_post_meta($id,ccat_source_key($url),true)));
                ccat16_forget($id,$url);$discarded++;
            }
            unset($held[$pid]);
        }
    }
    if($held!==ccat181_held($id))update_post_meta($id,'_ccat181_held',wp_slash($held));
    if(!ccat18_managed()){ccat18_account($discarded,$bytes);return;}
    ccat18_prime(array_values($links+$sources));
    foreach($links+$sources as $url=>$pid){
        $event=ccat18_event($pid);
        $key=ccat_source_key($url);
        $snap=get_post_meta($id,$key,true);
        if(!$event){
            if(empty($snap['calendar']))continue;
            $next=$snap;
            foreach($snap['calendar'] as $date=>$ids)foreach($ids as $eventId=>$_){
                $ev=ccat18_event($eventId);
                if(!$ev)continue;
                foreach($ev['rows'] as $r)if(wp_date('Y-m-d',$r['start'],new DateTimeZone($ev['zone']))===$date)continue 2;
                unset($next['calendar'][$date][$eventId]);
                if(!$next['calendar'][$date])unset($next['calendar'][$date]);
            }
            if($next!==$snap && update_post_meta($id,$key,wp_slash($next),$snap))
                $bytes+=max(0,strlen(maybe_serialize($snap))-strlen(maybe_serialize($next)));
            continue;
        }
        if(!$event['rows']){
            if($event['status']==='Needs review' && !empty($snap['success']) && ccat181_keep($pid,$url)){
                $held[$pid]=$url;
                wp_clear_scheduled_hook('ccat_sync_source',[$id,$url]);
                wp_clear_scheduled_hook('ccat181_retry',[$id,$url]);
            }else{
                if($snap)$bytes+=strlen(maybe_serialize($snap));
                ccat16_forget($id,$url);$discarded++;
            }
            $removed[$url]=true;
        }elseif($event['old'] && is_array($snap)){
            $next=ccat18_trim_snapshot($snap,$event);
            if($snap!==$next && update_post_meta($id,$key,wp_slash($next),$snap))
                $bytes+=max(0,strlen(maybe_serialize($snap))-strlen(maybe_serialize($next)));
        }
    }
    if($removed){
        update_option('ccat16_sources',array_diff_key((array)get_option('ccat16_sources',[]),$removed),false);
        update_post_meta($id,'_ccat_page_ids',array_diff_key((array)get_post_meta($id,'_ccat_page_ids',true),$removed));
        update_post_meta($id,'_ccat_pages',wp_slash(array_values(array_diff(ccat_pages($id),array_keys($removed)))));
    }
    if($held!==ccat181_held($id))update_post_meta($id,'_ccat181_held',wp_slash($held));
    ccat18_account($discarded,$bytes);
    unset($GLOBALS['ccat18_mentions']);
}
function ccat18_cron(){
    if(!ccat18_managed())return;
    if(!wp_next_scheduled('ccat18_sweep'))wp_schedule_event(time()+60,'hourly','ccat18_sweep');
    if(!get_option('ccat18_ready') && ccat_bot_id()){
        if(ccat_site_config()['sync']!=='manual' && !wp_next_scheduled('ccat16_scan'))wp_schedule_single_event(time()+20,'ccat16_scan');
        update_option('ccat18_ready',1,false);
    }
}
add_action('init','ccat18_cron',35);
add_action('ccat18_sweep','ccat18_sweep');
register_deactivation_hook(__DIR__.'/chattycat.php',static function(){wp_unschedule_hook('ccat18_sweep');});

// JetEngine and import tools can write metadata after save_post, or without changing post_modified.
function ccat18_meta_changed($mid,$pid,$key) {
    if(str_starts_with($key,'_ccat_') || !($type=get_post_type($pid)) || $type==='ccat_local_bot')return;
    $map=ccat18_map($type);
    if(!$map['on'] || get_post_status($pid)!=='publish')return;
    $keys=ccat18_fields($map,array_merge(get_post_custom_keys($pid)?:[],[$key]));
    if(!in_array($key,$keys,true) && !preg_match('/date|time|start|end|config/i',$key))return;
    unset($GLOBALS['ccat18_mentions'],$GLOBALS['ccat18_events']);
    $id=ccat_bot_id();
    if(!$id)return;
    $url=get_permalink($pid);
    if($url){
        $snapshot=get_post_meta($id,ccat_source_key($url),true);
        if(is_array($snapshot) && !empty($snapshot['revision'])){
            $snapshot['revision']='';
            update_post_meta($id,ccat_source_key($url),wp_slash($snapshot));
        }
    }
    if(ccat_site_config()['sync']!=='manual' && !wp_next_scheduled('ccat16_scan'))wp_schedule_single_event(time()+15,'ccat16_scan');
}
foreach(['added_post_meta','updated_post_meta','deleted_post_meta'] as $hook)add_action($hook,'ccat18_meta_changed',20,3);

// Remove obsolete dated lines on recurring pages without changing the source post or its schedule.
function ccat18_trim_snapshot($snap,$event) {
    if(!$event || !$event['old'])return $snap;
    $zone=new DateTimeZone($event['zone']);
    $keep=[];
    foreach($event['rows'] as $row)foreach(['start','end'] as $key)if($row[$key])$keep[wp_date('Y-m-d',$row[$key],$zone)]=1;
    $cut=wp_date('Y-m-d',ccat18_now()-48*HOUR_IN_SECONDS,$zone);
    $before=$snap['text']??'';
    foreach(['text','markdown','static_md'] as $key){
        if(empty($snap[$key]))continue;
        $lines=explode("\n",$snap[$key]);
        foreach($lines as $i=>$line){
            if(!preg_match_all('~\b(?:\d{4}-\d\d-\d\d|(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]* \d{1,2},? \d{4}|\d{1,2}/\d{1,2}/\d{4})\b~i',$line,$m))continue;
            foreach($m[0] as $found){
                $t=strtotime($found.' UTC');
                if(!$t)continue;
                $d=gmdate('Y-m-d',$t);
                if($d<=$cut && !isset($keep[$d])){unset($lines[$i]);break;}
            }
        }
        $snap[$key]=implode("\n",$lines);
    }
    if(isset($snap['text'],$snap['index']) && $before!==$snap['text'])$snap['index']=ccat12_index($snap);
    return $snap;
}
