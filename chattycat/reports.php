<?php
defined('ABSPATH') || exit;

function ccat_recipient_id($c=null) {
    $c=$c??ccat_site_config();
    $address=$c['inbox'];
    if (!$address) return '';
    $salt=$c['cc'] || $c['delivery']!=='instant' ? '|'.$c['cc'].'|'.$c['delivery'] : '';
    return hash('sha256',strtolower($address.$salt));
}
add_filter('cron_schedules',function ($schedules) {
    $schedules['ccat_minute'] = ['interval'=>60,'display'=>'ChattyCat inbox check'];
    return $schedules;
});
add_action('init',function () {
    if (!wp_next_scheduled('ccat_local_mail')) wp_schedule_event(time()+60,'ccat_minute','ccat_local_mail');
});
register_deactivation_hook(__DIR__.'/chattycat.php',function () {
    wp_clear_scheduled_hook('ccat_local_mail');
});
function ccat_transcript($bot,$session,$turns) {
    $lines = ['Website: '.get_post_meta($bot,'_ccat_origin',true),'Full Conversation Transcript:'];
    foreach ($turns as $turn) {
        $lines[] = $turn->created.' UTC User: '.ccat_mask($turn->question);
        $lines[] = $turn->created.' UTC Chatbot: '.ccat_mask($turn->answer,false);
    }
    $lines[] = 'Session ID: '.$session;
    $lines[] = 'Conversation End Time: '.str_replace(' ','T',end($turns)->created).'Z';
    return implode("\n",$lines);
}

add_action('ccat_local_mail','ccat_deliver_transcripts');
function ccat_deliver_transcripts() {
    global $wpdb;
    $c=ccat_site_config();
    if ($c['delivery']!=='instant' || $c['preview'] || !$c['enabled']) return;
    $address = $c['inbox'];
    $recipient = ccat_recipient_id();
    if (!is_email($address) || !$recipient) return;
    $table = ccat_table();
    $lock = 'ccat_local_mail_lock';
    $expires = (int)get_option($lock,0);
    if ($expires && $expires < time()) {
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$lock,$expires));
        wp_cache_delete($lock,'options');
    }
    if (!add_option($lock,time()+600,'',false)) return;
    try {
        $cutoff = gmdate('Y-m-d H:i:s',time()-300);
        $groups = $wpdb->get_results($wpdb->prepare(
            "SELECT bot,session,MAX(id) AS until_id FROM $table WHERE mailed=0 AND recipient=%s
             GROUP BY bot,session HAVING MAX(created)<=%s ORDER BY MIN(id) LIMIT 25",$recipient,$cutoff
        ));
        foreach ($groups as $group) {
            if (ccat_recipient_id()!==$recipient) break;
            $turns = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE bot=%d AND session=%s AND recipient=%s AND mailed IN (0,1) AND id<=%d ORDER BY id",
                $group->bot,$group->session,$recipient,$group->until_id
            ));
            if (!$turns) continue;
            $subject = 'New Chat - '.wp_parse_url(home_url('/'),PHP_URL_HOST);
            $accepted = wp_mail($address,$subject,ccat_transcript($group->bot,$group->session,$turns),ccat_mail_headers($c));
            if ($accepted) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE $table SET mailed=1 WHERE bot=%d AND session=%s AND recipient=%s AND mailed=0 AND id<=%d",
                    $group->bot,$group->session,$recipient,$group->until_id
                ));
            }
        }
    } finally {
        delete_option($lock);
    }
}
// Pull one completed UTC day at a time. Re-reading a day produces a replacement snapshot.
add_action('rest_api_init',function () {
    register_rest_route('chattycat/v1','/usage',[
        'methods'=>'GET','permission_callback'=>function () {return current_user_can('chattycat_read_usage') || current_user_can('manage_options');},
        'callback'=>function ($req) {
            global $wpdb;
            $day = $req->get_param('day');
            if (!is_string($day) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day) || gmdate('Y-m-d',strtotime($day.' UTC') ?: 0)!==$day || $day>=gmdate('Y-m-d')) return ccat_error('Choose a completed UTC day as YYYY-MM-DD.',400);
            $table = ccat_table();
            $next = gmdate('Y-m-d',strtotime($day.' +1 day UTC'));
            $rows = $wpdb->get_results($wpdb->prepare("SELECT bot,brand_id,COUNT(*) AS replies,COUNT(DISTINCT session) AS conversations FROM $table WHERE created >= %s AND created < %s GROUP BY bot,brand_id ORDER BY bot,brand_id",$day,$next),ARRAY_A);
            if ($wpdb->last_error) return ccat_error('Usage unavailable.',503);

            return ['day_utc'=>$day,'bots'=>$rows];
        }
    ]);
});
