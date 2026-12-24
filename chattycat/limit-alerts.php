<?php
defined('ABSPATH') || exit;

function ccat_counter_read($key) {
    global $wpdb;
    return (string)$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$key));
}
function ccat_counter_claim($key,$old,$next) {
    global $wpdb;
    if ($old==='') {
        $sql=$wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$key,$next);
    } else {
        $sql=$wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",$next,$key,$old);
    }
    if ($wpdb->query($sql)!==1) return false;
    wp_cache_delete($key,'options');
    if ($old==='') wp_cache_delete('notoptions','options');
    return true;
}

// A single compare-and-swap slot per bot covers both HTTP and cron workers.
function ccat_limit_alert($bot) {
    global $wpdb;
    $cfg=ccat_site_config();
    $slot='ccat_limit_notice_'.$bot;
    $email=$cfg['limit_email'];
    $limit=(int)$cfg['limit'];
    $now=time();
    $today=gmdate('Ymd',$now);
    $used=ccat_counter_read('ccat_daily_'.$bot);
    $last=ccat_counter_read($slot);
    [$date,$count]=array_pad(explode(':',$used,2),2,0);
    if (!is_email($email) || $today!==$date || !$limit || (int)$count<$limit) {
        if ($last!=='') {
            $wpdb->delete($wpdb->options,['option_name'=>$slot,'option_value'=>$last]);
            wp_cache_delete($slot,'options');
        }
        return;
    }
    [$day,$sent]=array_pad(explode(':',$last,2),2,0);
    if ($today===$day && $now-(int)$sent<HOUR_IN_SECONDS) return;
    $claim=$today.':'.$now;
    if (!ccat_counter_claim($slot,$last,$claim)) return;
    $host=wp_parse_url(home_url('/'),PHP_URL_HOST);
    $subject='[ChattyCat] Daily AI request limit reached on '.$host;
    $body="ChattyCat on $host reached its daily limit of $limit AI requests. New AI answers are paused. Local actions still work.\n\n".
        "The counter resets at 00:00 UTC. You can raise the limit in ChattyCat settings.\n".admin_url('admin.php?page=chattycat').
        "\n\nThis reminder repeats hourly while the limit is in effect.";
    wp_mail($email,$subject,$body);
}
add_action('ccat_local_mail',function () {
    $bot=ccat_bot_id();
    if ($bot && ccat_site_config()['limit_email']!=='') ccat_limit_alert($bot);
},5);
