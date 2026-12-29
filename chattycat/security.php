<?php
defined('ABSPATH') || exit;

// The event is a fixed code on the existing metric. No second transcript or identifying data.
function ccat_event_labels() {
    return [
        'sensitive'=>'Sensitive visitor message removed',
        'internal'=>'Private configuration request declined',
        'override'=>'Instruction change declined',
        'source'=>'Restricted source text withheld',
        'output'=>'Restricted reply withheld',
    ];
}
function ccat_security_page_url() { return admin_url('admin.php?page=ccat-security'); }
function ccat_security_recent($public=false,$after=0) {
    global $wpdb;
    if (!in_array(get_option('ccat_metric_schema'),['3','4'],true)) return [];
    $events=ccat_activity(); $turns=ccat_table();
    $reason=(!$public && get_option('ccat13_schema')==='1')?",CASE WHEN a.guard_event='output' THEN a.trace_data ELSE NULL END AS reply_trace":'';
    $scope=$public?' AND a.preview=0':'';
    $since=gmdate('Y-m-d H:i:s',time()-30*DAY_IN_SECONDS);
    return $wpdb->get_results($wpdb->prepare(
        "SELECT a.turn_id,a.guard_event,a.preview,t.created $reason FROM $events a INNER JOIN $turns t ON t.id=a.turn_id
         WHERE a.guard_event<>'' AND t.created>=%s AND a.turn_id>%d $scope ORDER BY a.turn_id DESC LIMIT 100",
        $since,$after)) ?: [];
}
function ccat_last_reviewed() {
    return (int)get_user_option('ccat_guard_seen');
}
add_action('admin_menu',function() {
    add_submenu_page('chattycat','ChattyCat Security','Security','manage_options','ccat-security','ccat_security_page');
});
add_action('admin_notices',function() {
    if (!current_user_can('manage_options')) return;
    if (!in_array($_GET['page']??'',['chattycat','ccat-knowledge','ccat-stats','ccat-inbox'],true) && ($GLOBALS['pagenow']??'')!=='index.php') return;
    $events=ccat_security_recent(true,ccat_last_reviewed());
    if (!$events) return;
    echo '<div class="notice notice-warning"><p><strong>ChattyCat</strong> · New security activity in public chat. <a href="'.esc_url(ccat_security_page_url()).'">Review events</a></p></div>';
});
add_action('admin_post_ccat_guard_seen',function() {
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    $id=absint($_POST['through']??0);
    check_admin_referer('ccat_guard_seen_'.$id);
    update_user_option(get_current_user_id(),'ccat_guard_seen',max(ccat_last_reviewed(),$id),false);
    wp_safe_redirect(ccat_security_page_url());
    exit;
});
function ccat_security_page() {
    ccat_head('Security','ccat-security');
    $c=ccat_site_config(); $events=ccat_security_recent(); $labels=ccat_event_labels();
    $seen=ccat_last_reviewed();
    $new=array_filter($events,static fn($e)=>!$e->preview && (int)$e->turn_id>$seen);
    $latest=ccat_security_recent(true,$seen);
    echo '<section class="cat-card"><h2>Protection is active</h2><p>ChattyCat removes recognized sensitive messages and declines requests for private settings. It checks selected answers against approved content. Keep confidential details out of source pages and FAQs.</p>';
    echo '<p>Public alerts appear on the WordPress dashboard. Administrator email is <strong>'.(!empty($c['security_mail'])?'on':'off').'</strong>. Change it in Settings → Privacy. Private tests never send these alerts.</p></section>';
    echo '<section class="cat-card"><h2>Security events · last 30 days</h2><p>Up to 100 recent events, newest first. Events follow conversation retention. The list contains no message text or visitor identifiers.</p>';
    if ($latest) {
        $through=(int)$latest[0]->turn_id;
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ccat_guard_seen"><input type="hidden" name="through" value="'.$through.'">';
        wp_nonce_field('ccat_guard_seen_'.$through);
        echo '<p><button class="button button-primary">Mark public alerts reviewed</button> Clears your dashboard notice through '.esc_html(ccat_at(strtotime($latest[0]->created.' UTC'))).'.</p></form>';
    }
    if (!$events) echo '<p>No security events in this period.</p>';
    else {
        echo '<table class="widefat striped"><thead><tr><th>Time</th><th>Mode</th><th>Protection</th></tr></thead><tbody>';
        foreach ($events as $i=>$e) {
            $mode=$e->preview?'Private preview':(isset($new[$i])?'Public · New':'Public · Reviewed');
            $label=$labels[$e->guard_event]??'Protected message';
            if(!empty($e->reply_trace)){
                $reason=json_decode($e->reply_trace,true)['output_reason']??'';
                if($reason)$label.=' · '.ccat283_reason($reason);
            }
            echo '<tr><td>'.esc_html(ccat_at(strtotime($e->created.' UTC'),'M j, Y · g:i a T')).'</td><td>'.esc_html($mode).'</td><td>'.esc_html($label).'</td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '</section></div>';
}
// A single conditional claim prevents concurrent sends. Only a newly saved public event can trigger it.
function ccat_alert_admin($code,$preview) {
    if ($preview || !isset(ccat_event_labels()[$code])) return;
    $c=ccat_site_config();
    if (empty($c['security_mail']) || $c['preview'] || !$c['enabled']) return;
    $to=get_option('admin_email');
    if (!is_email($to)) return;
    global $wpdb;
    $now=time();
    $name='ccat_security_mail_at';
    add_option($name,'0','',false);
    if ($wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND CAST(option_value AS UNSIGNED)<=%d",$now,$name,$now-DAY_IN_SECONDS))!==1) return;
    wp_cache_delete($name,'options');
    wp_mail($to,'ChattyCat security activity · '.wp_parse_url(home_url('/'),PHP_URL_HOST),
        "A public chat triggered a protection.\n".ccat_event_labels()[$code]."\n\nReview security events in WordPress.\n".ccat_security_page_url());
}
