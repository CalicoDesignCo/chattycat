<?php
defined('ABSPATH') || exit;

// These labels and suggested edits are the only visitor-derived categories
// permitted in a client PDF. Never print raw questions, keywords or click URLs.
function ccat_client_topics() {
    return [
        'Pricing'=>['price|prices|pricing|fees?|fares?|costs?|rates?|how much|precios?|cu[aá]nto cuesta','Publish rates or explain how to request an estimate.'],
        'Capacity'=>['capacity|how many|seats?|passengers?|guests?|luggage|suitcases?','State group sizes and any capacity limits together.'],
        'Parking'=>['parking|park|garage|valet|estacionamiento','List parking choices, fees and arrival directions.'],
        'Policies'=>['refunds?|cancell?\w*|deposit|policy|policies|restrictions?|dress code|age limit','Explain restrictions, deadlines and exceptions in one answer.'],
        'Hours & timing'=>['hours?|open|opening|close[ds]?|time|when|horario|abren|cierran','Confirm hours, holiday changes and the local time zone.'],
        'Bookings'=>['booking|book|reserve|reservations?|available|availability|appointment|reservas?','Explain where to book and who confirms availability.'],
        'Travel & pickup'=>['airport|ride|rides|pickup|dropoff|transportation|shuttles?|transfers?|flights?|aeropuerto','Add pickup locations and directions for common trips.'],
        'Location'=>['where|location|directions?|address|service area|direcci[oó]n|d[oó]nde','List the location, directions and service boundaries.'],
        'Food & drinks'=>['food|drinks?|menus?|brunch|dinner|lunch|allerg\w*|gluten|vegan|men[uú]s?','Link the latest menu and explain dietary options.'],
        'Events'=>['events?|parties|party|concerts?|shows?|tickets?|admission|eventos?','Update event dates, ticket links and admission rules.'],
        'Contact'=>['phone|call|contact|email|speak|human|tel[eé]fono','List the best contact method and when to expect a reply.'],
        'Other questions'=>['','Review open questions and add missing answers to the FAQs.'],
    ];
}
function ccat_client_classify(&$s,$row,$id) {
    $question=preg_replace('~https?://\S+|\S+@\S+~iu',' ',(string)$row->question);
    $primary=$row->gap==='price'?'Pricing':($row->gap==='capacity'?'Capacity':'');
    foreach (ccat_client_topics() as $name=>[$pattern]) {
        if (!$pattern || !preg_match('/\b(?:'.$pattern.')\b/iu',$question)) continue;
        $s['topics'][$name][$id]=true;
        if (!$primary) $primary=$name;
    }
    if (!$row->gap) return;
    $s['flags']++;
    if ((int)$row->review!==0) return;
    $s['open']++;
    $key=$primary?:'Other questions';
    $s['needs'][$key]=($s['needs'][$key]??0)+1;
}
function ccat_client_settings() {
    return (array)get_option('ccat_client_report',[])+[
        'on'=>false,'to'=>[],'frequency'=>'monthly','pdf_day'=>2,'pdf_weekday'=>1,'pdf_time'=>'08:00',
        'zone'=>ccat_zone()->getName(),'due'=>0,'sent'=>[],'retry'=>0,'status'=>'',
    ];
}
function ccat_client_next($settings,$now=null) {
    return ccat_next_slot($settings['frequency'],'pdf',$settings,$now);
}
function ccat_client_period($settings) {
    $end=(new DateTimeImmutable('@'.$settings['due']))->setTimezone(ccat_zone($settings))->setTime(0,0);
    if ($settings['frequency']==='monthly') {
        $end=$end->modify('first day of this month');
        return [$end->modify('-1 month'),$end];
    }
    if ($settings['frequency']==='weekly') {
        $end=$end->modify('monday this week');
        return [$end->modify('-7 days'),$end];
    }
    return [$end->modify('-1 day'),$end];
}
function ccat_client_save($data) {
    $c=ccat_client_settings();
    $frequency=$data['frequency']??'monthly';
    if (!in_array($frequency,['daily','weekly','monthly'],true)) return new WP_Error('frequency','Select a report frequency.');
    $to=[];
    foreach (preg_split('/[,;\s]+/',trim((string)($data['to']??'')),-1,PREG_SPLIT_NO_EMPTY) as $address) {
        if (!is_email($address)) return new WP_Error('email','Check every client email address before saving.');
        $to[strtolower($address)]??=$address;
    }
    if (!empty($data['on']) && !$to) return new WP_Error('empty','Add recipients before enabling reports.');
    if (count($to)>20) return new WP_Error('many','Choose up to 20 recipients.');
    $new=['on'=>!empty($data['on']),'to'=>array_values($to),'frequency'=>$frequency,'zone'=>ccat_zone()->getName()]+$c;
    $valid=ccat_save_clock($new,$data+$c,'pdf');
    if (is_wp_error($valid)) return $valid;
    if ($new!==$c) {
        $new['due']=$new['on']?ccat_client_next($new):0;
        $new['retry']=0;
        $new['status']='';
        update_option('ccat_client_report',$new,false);
    }
    return true;
}
add_action('admin_post_ccat_client_settings',function(){
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat_client_settings');
    $result=ccat_client_save(wp_unslash($_POST));
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()),'',['back_link'=>true]);
    wp_safe_redirect(admin_url('admin.php?page=ccat-stats&saved=1#cat-client'));
    exit;
});
function ccat_client_panel($dates) {
    $c=ccat_client_settings();
    $download=wp_nonce_url(add_query_arg(['action'=>'ccat_client_pdf','from'=>$dates['from']->format('Y-m-d'),'to'=>$dates['to']->format('Y-m-d')],admin_url('admin-post.php')),'ccat_client_pdf');
    ?>
    <section class="cat-card" id="cat-client">
        <div class="cat-row"><h2>Client PDF reports</h2><a class="button" href="<?php echo esc_url($download); ?>">Download PDF for selected dates</a></div>
        <p>Public chat totals, topic trends and suggested updates. Visitor messages, preview chats, private QA details and costs are excluded.</p>
        <details <?php if (isset($_GET['saved'])) echo 'open'; ?>>
        <summary><?php echo $c['on']?'Edit schedule · '.esc_html(ucfirst($c['frequency'])).' · '.count($c['to']).(count($c['to'])===1?' recipient':' recipients'):'Set up email delivery · Off'; ?></summary>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('ccat_client_settings'); ?>
            <input type="hidden" name="action" value="ccat_client_settings">
            <?php ccat_toggle('on','Email client PDF reports',$c); ?>
            <label>Recipients<textarea name="to" placeholder="One email per line or separated by commas" rows="2"><?php echo esc_textarea(implode("\n",$c['to'])); ?></textarea></label>
            <p>Each recipient gets a separate email. These addresses are independent of the QA inbox.</p>
            <?php ccat_clock_fields('frequency','pdf',['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'],$c); ?>
            <p>Reports cover the previous day, Monday through Sunday, or the previous calendar month in <?php echo esc_html(ccat_zone()->getName()); ?>. The date filters below affect downloads only.</p>
            <button type="submit" class="button button-primary">Save PDF schedule</button>
        </form></details>
        <?php if ($c['on'] && $c['due']): ?><p>Next scheduled report · <?php echo esc_html(ccat_at($c['due'],'M j, Y · g:i a T')); ?>. Delivery runs on the next WordPress cron check while public chat is active.</p><?php endif; ?>
        <?php if ($c['status']): ?><p role="status"><?php echo esc_html($c['status']); ?></p><?php endif; ?>
    </section>
    <?php
}
add_action('admin_post_ccat_client_pdf',function(){
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat_client_pdf');
    $d=ccat_dates(0);
    if (!$d['from'] || !$d['to'] || $d['from']>$d['to'] || $d['from']->diff($d['to'])->days>365) wp_die('Choose up to 366 days.');
    try {$pdf=ccat_build_client_pdf($d['from'],$d['to']->modify('+1 day'));}
    catch (Throwable $e) {wp_die('Could not generate this report. Check the statistics and try again.');}
    nocache_headers();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="ChattyCat-'.$d['from']->format('Y-m-d').'-'.$d['to']->format('Y-m-d').'.pdf"');
    echo $pdf;
    exit;
});

// Reuse the existing minute check. A separate per-recipient ledger keeps a
// retry from resending mail that WordPress already accepted for this period.
add_action('ccat_local_mail','ccat_send_client_reports',20);
function ccat_send_client_reports() {
    global $wpdb;
    $c=ccat_client_settings();
    if (!$c['on'] || !$c['to']) return;
    $config=ccat_site_config();
    $zone=ccat_zone($config)->getName();
    if ($c['zone']!==$zone) {
        $c['zone']=$zone;
        $c['due']=ccat_client_next($c);
        $c['retry']=0;
        update_option('ccat_client_report',$c,false);
        return;
    }
    $now=time();
    if (!$config['enabled'] || $config['preview'] || !ccat_live() || !$c['due'] || $now<$c['due'] || $now<$c['retry']) return;
    $lock='ccat_client_mail_lock';
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND CAST(option_value AS UNSIGNED)<%d",$lock,$now));
    wp_cache_delete($lock,'options');
    if (!add_option($lock,$now+1800,'',false)) return;
    $path='';
    try {
        if (ccat_client_settings()!==$c) return;
        [$start,$end]=ccat_client_period($c);
        $period=$start->format('Y-m-d').'/'.$end->format('Y-m-d');
        $range=$start->format('M j, Y').' - '.$end->modify('-1 day')->format('M j, Y');
        $failed=0;
        try {
            $pdf=ccat_build_client_pdf($start,$end);
            $folder=trailingslashit(get_temp_dir()).'ccat-'.wp_generate_password(22,false);
            if (!mkdir($folder,0700)) throw new RuntimeException('Temporary storage unavailable.');
            $path=$folder.'/ChattyCat-'.$start->format('Y-m-d').'-'.$end->modify('-1 day')->format('Y-m-d').'.pdf';
            if (file_put_contents($path,$pdf)!==strlen($pdf)) throw new RuntimeException('Incomplete report.');
            $site=wp_parse_url(home_url('/'),PHP_URL_HOST);
            $subject='ChattyCat | '.$site.' | '.$range;
            $body="Your conversation report for ".$site." is attached.\n\n".$range."\n".$zone."\n\nChattyCat by Calico Design";
            $headers=['Content-Type: text/plain; charset=UTF-8'];
            if (is_email($config['sender'])) $headers[]='From: ChattyCat <'.$config['sender'].'>';
            foreach ($c['to'] as $recipient) {
                if (ccat_client_settings()!==$c || !ccat_live() || ccat_preview()) return;
                $key=hash('sha256',$period.'|'.strtolower($recipient));
                if (isset($c['sent'][$key])) continue;
                if (!is_email($recipient) || !wp_mail($recipient,$subject,$body,$headers,[$path])) {
                    $failed++;
                    continue;
                }
                if (ccat_client_settings()!==$c) return;
                $c['sent'][$key]=$now;
                $c['sent']=array_slice($c['sent'],-100,null,true);
                update_option('ccat_client_report',$c,false);
            }
        } catch (Throwable $e) {
            $failed=1;
        } finally {
            if ($path!=='') {
                if (is_file($path)) unlink($path);
                if (is_dir(dirname($path))) rmdir(dirname($path));
            }
        }
        if (ccat_client_settings()!==$c) return;
        if ($failed) {
            $c['retry']=$now+1800;
            $c['status']='Report incomplete for '.$range.'. Check mail and temporary storage. Retrying in 30 minutes.';
        } else {
            $c['retry']=0;
            $c['due']=ccat_client_next($c,$now);
            $c['status']='WordPress accepted the report for '.$range.' · '.count($c['to']).' recipient(s).';
        }
        update_option('ccat_client_report',$c,false);
    } finally {delete_option($lock);}
}
