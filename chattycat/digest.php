<?php
defined('ABSPATH') || exit;
function ccat_mail_headers($c,$html=false) {
    $headers=['Content-Type: '.($html?'text/html':'text/plain').'; charset=UTF-8'];
    if (is_email($c['sender'])) $headers[]='From: ChattyCat <'.$c['sender'].'>';
    foreach (explode(', ',$c['cc']) as $cc) if (is_email($cc)) $headers[]='Cc: '.$cc;
    return $headers;
}
function ccat_digest_summary($stats,$from,$to) {
    $lines=[get_bloginfo('name').' · ChattyCat quality review',ccat_at($from).' to '.ccat_at($to).' · '.ccat_zone()->getName(),''];
    foreach (ccat_stat_labels($stats) as $label=>$value) $lines[]=$label.'  '.$value;
    foreach (['daily'=>'Unique chats per day','clicks'=>'Links clicked','keywords'=>'Top keywords'] as $key=>$label) {
        $lines[]="\n".$label;
        foreach ($stats[$key] as $name=>$total) $lines[]=$name.'  '.$total;
        if (!$stats[$key]) $lines[]='No activity.';
    }
    $lines[]="\nInformation gaps and suggested fixes";
    foreach ($stats['gaps'] as $g) {
        if (!empty($g['review'])) continue;
        $lines[]=$g['n'].' × '.$g['question'];
        $lines[]=$g['fix'];
    }
    if (!array_filter($stats['gaps'],static fn($gap)=>empty($gap['review']))) $lines[]='No open gaps.';
    return ccat_mail_clean(implode("\n",$lines));
}
function ccat_digest_text($stats,$from,$to,$c) {
    $lines=[ccat_digest_summary($stats,$from,$to)];
    if ($c['include_logs']) foreach ($stats['logs'] as $turns) {
        $lines[]="\n".ccat_transcript($turns[0]->bot,$turns[0]->session,$turns);
    }
    $lines[]="\n".admin_url('admin.php?page=ccat-stats');
    return implode("\n",$lines);
}
function ccat_send_report_email($subject,$stats,$from,$to,$c) {
    if (!$c['include_logs']) {
        return wp_mail($c['inbox'],$subject,ccat_digest_text($stats,$from,$to,$c),ccat_mail_headers($c));
    }
    $body='<div style="padding:12px 0">'.nl2br(esc_html(ccat_digest_summary($stats,$from,$to)),false).'</div>';
    foreach ($stats['logs'] as $turns) {
        if (!$turns) continue;
        $body.='<div style="margin:24px 0;border-top:1px solid #dce3e6;padding-top:12px">'
            .ccat_email_thread($turns[0]->bot,$turns[0]->session,$turns).'</div>';
    }
    $body.='<a clicktracking=off href="'.esc_url(admin_url('admin.php?page=ccat-stats')).'" style="color:#00685f">Open ChattyCat stats</a>';
    return wp_mail($c['inbox'],$subject,ccat_email_frame($body),ccat_mail_headers($c,true));
}
add_action('ccat_local_mail','ccat_send_digest',15);
function ccat_send_digest() {
    global $wpdb;
    $c=ccat_site_config();
    if (!$c['enabled'] || $c['preview'] || !is_email($c['inbox']) || !in_array($c['delivery'],['daily','weekly','monthly'],true)) return;
    $to=(int)get_option('ccat_report_due');
    $from=(int)get_option('ccat_report_from');
    if (!$to || !$from || $to>time() || $to<=$from || (int)get_option('ccat_report_error')>time()-1800) return;
    $recipient=ccat_recipient_id();
    $lock='ccat_digest_lock';
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND CAST(option_value AS UNSIGNED)<%d",$lock,time()));
    wp_cache_delete($lock,'options');
    if (!add_option($lock,time()+1200,'',false)) return;
    try {
        if ((int)get_option('ccat_report_due')!==$to || (int)get_option('ccat_report_from')!==$from) return;
        $stats=ccat_summary($from,$to,'public',$recipient,$c['include_logs']);
        if (ccat_recipient_id()!==$recipient) return;
        $subject='ChattyCat · '.wp_parse_url(home_url('/'),PHP_URL_HOST).' · '.ucfirst($c['delivery']).' review · '.ccat_at($to,'M j, Y');
        if (!ccat_send_report_email($subject,$stats,$from,$to,$c)) {
            update_option('ccat_report_error',time(),false);
            return;
        }
        update_option('ccat_report_from',$to,false);
        update_option('ccat_report_due',ccat_next_slot($c['delivery'],'send',$c),false);
        delete_option('ccat_report_error');
        $table=ccat_table();
        $wpdb->query($wpdb->prepare("UPDATE $table SET mailed=1 WHERE mailed=3 AND recipient=%s AND created>=%s AND created<%s",$recipient,gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)));
    } finally {delete_option($lock);}
}
