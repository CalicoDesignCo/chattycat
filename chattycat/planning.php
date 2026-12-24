<?php
defined('ABSPATH') || exit;
function ccat_next_slot($freq,$p,$config,$now=null) {
    if (!in_array($freq,['daily','weekly','monthly'],true)) return 0;
    $at=(new DateTimeImmutable('@'.($now??time())))->setTimezone(ccat_zone($config));
    [$hour,$minute]=array_map('intval',explode(':',$config[$p.'_time']));
    $candidate=$at->setTime($hour,$minute);
    if ($freq==='monthly') {
        foreach ([0,1] as $skip) {
            $month=$at->modify('first day of this month')->modify("+$skip month");
            $date=$month->setDate((int)$month->format('Y'),(int)$month->format('m'),min((int)$month->format('t'),$config[$p.'_day']))->setTime($hour,$minute);
            if ($date>$at) return $date->getTimestamp();
        }
    }
    if ($freq==='weekly') {
        $days=($config[$p.'_weekday']-(int)$candidate->format('N')+7)%7;
        $candidate=$candidate->modify("+$days days");
        if ($candidate<=$at) $candidate=$candidate->modify('+7 days');
    } elseif ($candidate<=$at) $candidate=$candidate->modify('+1 day');
    return $candidate->getTimestamp();
}
function ccat_schedule_library($c) {
    wp_clear_scheduled_hook('ccat_schedule_sources');
    $at=ccat_next_slot($c['sync'],'sync',$c);
    if ($at) wp_schedule_single_event($at,'ccat_schedule_sources');
}
function ccat_plan_changes($old,$c) {
    $changed=function($keys)use($old,$c){ foreach ($keys as $k) if ($old[$k]!==$c[$k]) return true; return false; };
    if ($changed(['zone','sync','sync_time','sync_weekday','sync_day'])) ccat_schedule_library($c);
    if ($changed(['zone','delivery','inbox','cc','send_time','send_weekday','send_day','include_logs','preview','enabled'])) {
        update_option('ccat_report_from',time(),false);
        update_option('ccat_report_due',ccat_next_slot($c['delivery'],'send',$c),false);
        delete_option('ccat_report_error');
    }
    if ($changed(['expires'])) {
        wp_clear_scheduled_hook('ccat_key_expiry');
        if ($c['expires']) wp_schedule_single_event($c['expires'],'ccat_key_expiry');
    }
}
function ccat_expire_key() {
    $c=ccat_site_config();
    if (!$c['expires'] || time()<$c['expires']) return;
    $c['secret']='';
    $c['expires']=$c['key_start']=0;
    $c['enabled']=false;
    update_option('ccat_local_config',$c,false);
    delete_option('ccat_available_models');
}
add_action('ccat_key_expiry','ccat_expire_key');
add_action('init',function(){
    ccat_expire_key();
    $c=ccat_site_config();
    $zone=ccat_zone($c)->getName();
    if (get_option('ccat_plan_zone')!==$zone) {
        ccat_schedule_library($c);
        update_option('ccat_plan_zone',$zone,false);
        if (!get_option('ccat_report_due') || get_option('ccat_report_due')>time()) update_option('ccat_report_due',ccat_next_slot($c['delivery'],'send',$c),false);
    }
    if (!wp_next_scheduled('ccat_schedule_sources') && $c['sync']!=='manual') ccat_schedule_library($c);
    if (!wp_next_scheduled('ccat_maintenance')) wp_schedule_event(time()+3600,'daily','ccat_maintenance');
    if ($c['expires'] && !wp_next_scheduled('ccat_key_expiry')) wp_schedule_single_event($c['expires'],'ccat_key_expiry');
});
register_deactivation_hook(__DIR__.'/chattycat.php',function(){
    wp_clear_scheduled_hook('ccat_maintenance');
    wp_clear_scheduled_hook('ccat_purge_batch');
    wp_clear_scheduled_hook('ccat_key_expiry');
});
add_action('ccat_maintenance','ccat_purge_threads');
function ccat_purge_threads() {
    global $wpdb;
    $c=ccat_site_config();
    $wpdb->query($wpdb->prepare('DELETE FROM '.ccat_receipts().' WHERE turn_id=0 AND started<%d',time()-DAY_IN_SECONDS));
    $months=(int)$c['keep_months']; $max=(int)$c['keep_count'];
    if (!$months && !$max) return;
    $table=ccat_table();
    $cut=$months?gmdate('Y-m-d H:i:s',ccat_shift_months(time(),-$months)):'';
    $criteria=[];
    if ($months) $criteria[]=$wpdb->prepare('MAX(created)<%s',$cut);
    if ($max) {
        $boundary=$wpdb->get_var($wpdb->prepare("SELECT MAX(id) AS last_id FROM $table GROUP BY bot,session ORDER BY last_id DESC LIMIT 1 OFFSET %d",$max));
        if ($boundary) $criteria[]=$wpdb->prepare('MAX(id)<=%d',$boundary);
    }
    if (!$criteria) return;
    $groups=$wpdb->get_results("SELECT bot,session,MAX(id) AS stop_at FROM $table GROUP BY bot,session HAVING ".implode(' OR ',$criteria)." ORDER BY stop_at LIMIT 100");
    foreach ($groups as $g) {
        $where=$wpdb->prepare('bot=%d AND session=%s AND id<=%d',$g->bot,$g->session,$g->stop_at);
        foreach ([ccat_receipts(),ccat_activity(),ccat_clicks()] as $other) {
            $wpdb->query("DELETE FROM $other WHERE turn_id IN (SELECT id FROM $table WHERE $where)");
        }
        $wpdb->query("DELETE FROM $table WHERE $where");
    }
    if (count($groups)===100 && !wp_next_scheduled('ccat_purge_batch')) wp_schedule_single_event(time()+90,'ccat_purge_batch');
}
add_action('ccat_purge_batch','ccat_purge_threads');
