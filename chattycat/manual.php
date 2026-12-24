<?php
defined('ABSPATH') || exit;

function ccat_report_fingerprint($c) {
    return hash('sha256',wp_json_encode([$c['inbox'],$c['cc'],$c['sender'],ccat_zone($c)->getName(),$c['preview'],$c['enabled']]));
}
function ccat_manual_panel($c) {
    $today=new DateTimeImmutable('today',ccat_zone($c));
    $end=$today->format('Y-m-d');
    $ready=$c['enabled'] && !$c['preview'] && is_email($c['inbox']);
    ?>
    <section class="cat-card" id="cat-manual" data-recipient="<?php echo esc_attr(ccat_report_fingerprint($c)); ?>">
        <h2>Send a report now</h2>
        <p>Both dates are included in <?php echo esc_html(ccat_zone($c)->getName()); ?>. Only public activity recorded for the saved To and CC list is eligible. Sending once leaves the schedule unchanged.</p>
        <div class="cat-grid"><?php
        ccat_input('report_start','Start date',$today->modify('-29 days')->format('Y-m-d'),'date','max="'.$end.'"');
        ccat_input('report_end','End date',$end,'date','max="'.$end.'"');
        ?></div>
        <?php ccat_toggle('report_logs','Include eligible conversation logs in this email',[]); ?>
        <p id="cat-mail-to"><?php echo esc_html($c['inbox']?'To '.$c['inbox'].($c['cc']?' · CC '.$c['cc']:''):'Save a QA recipient to send a report.'); ?></p>
        <?php if (!$ready) echo '<p>Delivery requires public chat with private preview off and a saved recipient.</p>'; ?>
        <button type="button" class="button button-primary" id="cat-send-now" <?php disabled(!$ready); ?>>Send report now</button>
        <p role="status" id="cat-send-status"></p>
    </section>
    <?php
}
function ccat_manual_send($data) {
    $c=ccat_site_config();
    if (!$c['enabled'] || $c['preview'] || !is_email($c['inbox']) ||
        !hash_equals(ccat_report_fingerprint($c),(string)($data['recipient']??''))) {
        return new WP_Error('mail','Check the saved recipients and public chat settings, then reload the page.');
    }
    $dates=[];
    foreach (['start','end'] as $name) {
        $raw=sanitize_text_field($data[$name]??'');
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$raw,ccat_zone($c));
        if (!$date || $date->format('Y-m-d')!==$raw) return new WP_Error('date','Choose a valid start and end date.');
        $dates[$name]=$date;
    }
    $a=$dates['start']; $b=$dates['end'];
    if ($b<$a || $b>new DateTimeImmutable('today',ccat_zone($c)) || $a->diff($b)->days>365) {
        return new WP_Error('range','Choose up to 366 days in order, ending today or earlier.');
    }
    $from=$a->getTimestamp();
    $to=$b->modify('+1 day')->getTimestamp();
    $c['include_logs']=!empty($data['logs']);
    // The same address list may have used several schedules. Never include unassigned history.
    $ids=[];
    foreach (['instant','daily','weekly','monthly','off'] as $mode) {
        $ids[]=ccat_recipient_id(array_replace($c,['delivery'=>$mode]));
    }
    $stats=ccat_summary($from,$to,'public',$ids,$c['include_logs']);
    if (!$stats['messages'] && !$stats['clicks']) return new WP_Error('empty','No eligible public activity for these dates and recipients. No email sent.');
    if (ccat_report_fingerprint(ccat_site_config())!==$data['recipient']) return new WP_Error('changed','Settings changed. Reload and review recipients.');
    $subject='ChattyCat · '.wp_parse_url(home_url('/'),PHP_URL_HOST).' · Review · '.$a->format('M j, Y').' – '.$b->format('M j, Y');
    $message=ccat_digest_text($stats,$from,$to-1,$c);
    if (!wp_mail($c['inbox'],$subject,$message,ccat_mail_headers($c))) return new WP_Error('failed','WordPress could not send this report. Check the mail configuration.');
    return 'WordPress accepted the report for delivery. '.$stats['chats'].' chats · '.$stats['messages'].' replies.';
}
add_action('wp_ajax_ccat_manual_send',function(){
    ccat_verify_admin();
    $result=ccat_manual_send(wp_unslash($_POST));
    if (is_wp_error($result)) wp_send_json_error($result->get_error_message());
    wp_send_json_success($result);
});
