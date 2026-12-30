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
function ccat_mail_domain($bot) {
    return wp_parse_url(get_post_meta($bot,'_ccat_origin',true),PHP_URL_HOST) ?: wp_parse_url(home_url('/'),PHP_URL_HOST);
}
function ccat_mail_clean($text) {
    // Do not display tracking redirects already present in copied text.
    return preg_replace('~\b(?:https?://)?(?:[a-z0-9-]+\.)*sendgrid\.(?:net|com|me|info)/[^\s<>"\x27]+~i','[tracking link omitted]',(string)$text);
}
// Only the original labels go into the transcript. Never include receipt IDs,
// destinations, trace details or tracking links in the activity rows.
function ccat285_mail_controls($turn,$html=false){
    $lines=[];
    foreach($turn->qa_controls??[] as $title=>$labels){
        $safe=[];
        foreach($labels as $label){
            $label=ccat_mail_clean(sanitize_text_field($label));
            $label=trim(preg_replace('~(?:https?://|www\.)\S+~iu','[link]',$label));
            if($label!=='')$safe[$label]=true;
        }
        if(!$safe)continue;
        $text=implode(' · ',array_keys($safe));
        $ink=$title==='Clicked'?'#00685f':'#435c6e';
        $lines[]=$html?'<div style="margin-top:7px;font:13px/19px Arial,Helvetica,sans-serif;color:'.$ink.'"><strong>'.esc_html($title).'</strong> · '.esc_html($text).'</div>':$title.' · '.$text;
    }
    return implode("\n",$lines);
}
// A plain WordPress admin URL is safe to open in a mail preview. No session,
// question, login grant or edit nonce travels with it. Only the admin form can save.
function ccat_qa_correction_link($turn,$html=false){
    if(empty($turn->id) || !ccat_qa_correctable($turn))return '';
    $url=add_query_arg(['page'=>'ccat-inbox','ccat_reply'=>(int)$turn->id],admin_url('admin.php'));
    if(!$html)return 'Correct this reply · '.$url;
    return '<div style="margin-top:10px;font:13px/20px Arial,Helvetica,sans-serif"><a clicktracking=off href="'.esc_url($url).'" style="font-weight:bold;color:#00685f;text-decoration:underline">Correct this reply</a></div>';
}
function ccat_transcript($bot,$session,$turns) {
    $lines = ['Website: '.ccat_mail_domain($bot),'Full Conversation Transcript:'];
    foreach ($turns as $turn) {
        $lines[] = $turn->created.' UTC User: '.ccat_mail_clean(ccat_mask($turn->question));
        $lines[] = $turn->created.' UTC Chatbot: '.ccat_mail_clean(ccat_mask($turn->answer,false));
        if($actions=ccat285_mail_controls($turn))$lines[]=$actions;
        if($link=ccat_qa_correction_link($turn))$lines[]=$link;
    }
    $lines[] = 'Session ID: '.$session;
    $lines[] = 'Conversation End Time: '.str_replace(' ','T',end($turns)->created).'Z';
    return implode("\n\n",$lines);
}

// Inline styles and explicit spacer rows work even when mail clients strip stylesheets.
function ccat_email_frame($body) {
    return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        .'<body style="margin:0;background:#f2f5f6"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f2f5f6">'
        .'<tr><td align="center" style="padding:20px 10px"><table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width:620px;table-layout:fixed;border:1px solid #dce3e6;border-radius:14px">'
        .'<tr><td style="padding:23px 20px;font:16px/1.55 Arial,Helvetica,sans-serif;color:#172c37;word-wrap:break-word;overflow-wrap:anywhere">'
        .'<div style="font-size:13px;letter-spacing:1px;font-weight:700;color:#00685f">ChattyCat</div>'
        .$body.'</td></tr></table></td></tr></table></body></html>';
}
function ccat_email_message($text,$visitor,$origin) {
    $safe=ccat_mail_clean(ccat_mask($text,$visitor));
    if ($visitor) return '<strong style="font-weight:700">'.nl2br(esc_html($safe),false).'</strong>';
    $parts=preg_split('~(https://[^\s<>"\x27]+)~iu',$safe,-1,PREG_SPLIT_DELIM_CAPTURE);
    $out='';
    foreach ($parts as $i=>$part) {
        $url=rtrim($part,'.,;!?)');
        // Only link verified first-party URLs. Never convert visitor text into markup.
        if ($i%2 && ccat_valid_source($url,$origin)) {
            $label=wp_parse_url($url,PHP_URL_HOST).wp_parse_url($url,PHP_URL_PATH);
            $out.='<a clicktracking=off href="'.esc_url($url).'" style="color:#00685f;text-decoration:underline">'.esc_html($label).'</a>'.esc_html(substr($part,strlen($url)));
        } else {
            $out.=nl2br(esc_html($part),false);
        }
    }
    return $out;
}
function ccat_email_thread($bot,$session,$turns) {
    if (!$turns) return '';
    $origin=get_post_meta($bot,'_ccat_origin',true);
    $out='<div style="padding:5px 0 2px;font-size:22px;line-height:29px;font-weight:700">Full Conversation Transcript:</div>'
        .'<div style="font-size:14px;color:#526675;padding-bottom:18px">Website: '.esc_html(ccat_mail_domain($bot)).'</div>'
        .'<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="table-layout:fixed">';
    foreach ($turns as $turn) {
        foreach ([true,false] as $visitor) {
            $color=$visitor?'#fff2bd':'#f3f6f8';
            $accent=$visitor?'#d09916':'#bbccd3';
            $ink=$visitor?'#523800':'#28424f';
            $who=$visitor?'User':'Chatbot';
            $body=ccat_email_message($visitor?$turn->question:$turn->answer,$visitor,$origin);
            if(!$visitor)$body.=ccat285_mail_controls($turn,true).ccat_qa_correction_link($turn,true);
            $out.='<tr><td bgcolor="'.$color.'" style="background-color:'.$color.';border-left:4px solid '.$accent.';border-radius:6px;padding:13px 16px;color:'.$ink.';font:16px/24px Arial,Helvetica,sans-serif;word-wrap:break-word;overflow-wrap:anywhere">'
                .'<div style="font-size:13px;line-height:20px;padding-bottom:5px"><strong>'.$who.'</strong> &nbsp;·&nbsp; '.esc_html($turn->created).' UTC</div>'
                .$body.'</td></tr>'."\n"
                .'<tr aria-hidden="true"><td height="16" style="height:16px;font-size:1px;line-height:16px">&nbsp;</td></tr>'."\n";
        }
    }
    return $out.'</table><div style="font-size:12px;line-height:19px;color:#546976;word-break:break-word">'
        .'Session ID: '.esc_html($session).'<br>Conversation End Time: '.esc_html(str_replace(' ','T',end($turns)->created).'Z').'</div>';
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
            $fields=$join=$public='';
            if(get_option('ccat13_schema')==='1'){
                $fields=',m.trace_data,m.preview,m.guard_event,m.attention';
                $join=' LEFT JOIN '.ccat_activity().' m ON m.turn_id=t.id';
                $public=' AND COALESCE(m.preview,0)=0';
            }
            $turns = $wpdb->get_results($wpdb->prepare(
                "SELECT t.* $fields FROM $table t $join WHERE t.bot=%d AND t.session=%s AND t.recipient=%s AND t.mailed IN (0,1) AND t.id<=%d $public ORDER BY t.id",
                $group->bot,$group->session,$recipient,$group->until_id
            ));
            if (!$turns) continue;
            ccat285_load_controls($turns,false,true);
            $subject = 'New Chat - '.wp_parse_url(home_url('/'),PHP_URL_HOST);
            $body=ccat_email_frame(ccat_email_thread($group->bot,$group->session,$turns));
            $accepted = wp_mail($address,$subject,$body,ccat_mail_headers($c,true));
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
