<?php
// Run against a disposable WordPress site only. Every mail call is intercepted.
define('CCAT261_SCENARIO',true);
require __DIR__.'/post-types260.php';
global $wpdb;
$mail=[];
add_filter('pre_wp_mail',static function($pre,$v)use(&$mail){$mail[]=$v;return true;},999,2);
$c=ccat_site_config();
$c['inbox']='qa@example.test';$c['cc']='staff@example.test';$c['enabled']=true;$c['preview']=false;
$c['include_logs']=true;$c['delivery']='instant';
update_option('ccat_local_config',$c);
$recipient=ccat_recipient_id();$session=wp_generate_uuid4();
$start=time()-1500;$end=time()-1;
function logged285($question,$answer,$trace=[],$props=[],$session_id='',$queue=0){
    global $wpdb,$bot,$session,$recipient,$start;
    $ok=$wpdb->insert(ccat_table(),['bot'=>$bot,'brand_id'=>0,'session'=>$session_id?:$session,'created'=>gmdate('Y-m-d H:i:s',$start+50),'question'=>$question,'answer'=>$answer,'mailed'=>$queue,'recipient'=>$recipient]);
    if(!$ok)throw new Exception($wpdb->last_error);
    $id=(int)$wpdb->insert_id;
    if(!$wpdb->insert(ccat_activity(),['turn_id'=>$id,'trace_data'=>wp_json_encode($trace)]+$props))throw new Exception($wpdb->last_error);
    return $id;
}
function clicked285($id,$target){
    global $wpdb,$start;
    $wpdb->insert(ccat_clicks(),['turn_id'=>$id,'target'=>$target,'created'=>gmdate('Y-m-d H:i:s',$start+60)]);
}
function filter285($attention,$q='',$scope='all'){
    global $bot;return ccat_thread_page($bot,0,20,$q,[],$attention,1,false,false,$scope)[2];
}
function summary285(){
    global $start,$end,$recipient;
    return ccat_summary($start,$end,'public',$recipient,true);
}
function open285($s){return array_sum(array_column(array_filter($s['gaps'],static fn($g)=>!$g['review']),'n'));}
$portal=['offered_controls'=>['customer_portal'=>['label'=>'Customer Portal']],'private_trace'=>'SECRET_TRACE'];
$one=logged285('How do I log in?', 'Open your portal below.', $portal);
check260(ccat284_record_shown($bot,$one,$session,['customer_portal']),'record first display');
$two=logged285('Where do I sign in?', 'Use this sign-in button.', $portal);
check260(ccat284_record_shown($bot,$two,$session,['customer_portal']),'record second display');
clicked285($two,'customer_portal');clicked285($two,'customer_portal');
$contact=logged285('Sign-in trouble','Ask support.', ['offered_controls'=>['contact_team'=>['label'=>'Message a human']]]);
check260(ccat284_record_shown($bot,$contact,$session,['contact_team']),'confirmed contact fallback');
$url='https://links.example.test/page/';
$multi=logged285('What options are there?', 'Pick one.', ['offered_controls'=>[
    'book_online'=>['label'=>'Book now'],'link0'=>['label'=>'Rates & Fees','click'=>hash('sha256',$url)],
    'choice0'=>['label'=>'More options?'],'link1'=>['label'=>'Terms & Policies'],'call_team'=>['label'=>'Call']],
    'rendered_controls'=>['link0','book_online','link1','choice0']]);
clicked285($multi,$url);clicked285($multi,$url);
logged285('Unconfirmed offer','You can ask us.', ['offered_controls'=>['contact_team'=>['label'=>'Contact us']]]);
$old=logged285('Older question','Old reply.');
$wpdb->insert(ccat_receipts(),['request_key'=>hash('sha256','old'),'fingerprint'=>hash('sha256','old'),'started'=>time(),'turn_id'=>$old,'action_name'=>'portal']);
logged285('Goodbye','No controls. Customer Portal clicked?');
logged285('Excluded visitor preview','SECRET_PREVIEW',$portal,['preview'=>1],wp_generate_uuid4(),2);
$wpdb->insert(ccat16_trials(),['bot'=>$bot,'session'=>wp_generate_uuid4(),'created'=>gmdate('Y-m-d H:i:s',$start+20),'question'=>'SECRET_TEST','answer'=>'Test answer','trace_data'=>wp_json_encode($portal)]);
$stats=summary285();
check260($stats['messages']===7 && $stats['chats']===1 && count($stats['logs'])===1,'public-only batch');
$log=reset($stats['logs']);
check260(!isset($log[0]->trace_data) && !isset($log[1]->clicked) && !isset($log[3]->action_name),'raw traces and click targets discarded');
$plain=ccat_digest_text($stats,$start,$end,$c);
check260(substr_count($plain,'Buttons shown · Customer Portal')===1 && substr_count($plain,'Clicked · Customer Portal')===1,'plain text display separate from click');
check260(str_contains($plain,'Links shown · Terms & Policies') && str_contains($plain,'Suggestions shown · More options?') && str_contains($plain,'Not displayed · Call') && str_contains($plain,'Clicked · Rates & Fees'),'mixed controls and link click matching');
check260(str_contains($plain,'Offered · display unconfirmed · Contact us') && str_contains($plain,'Action recorded · display unconfirmed · Customer Portal'),'older actions and offers distinguished');
check260(ccat285_mail_controls(end($log))==='','never infer activity from reply text');
check260(!str_contains(ccat285_mail_controls((object)['qa_controls'=>['Links shown'=>['<b>See</b> https://sendgrid.net/test?private=1','https://example.net/click']]],true),'https:'),'no tracking or raw URLs in activity rows');
ccat_deliver_transcripts();
check260(count($mail)===1 && $mail[0]['to']===$c['inbox'] && in_array('Cc: '.$c['cc'],$mail[0]['headers'],true),'after-chat mail uses existing recipients');
function verify285($html,$name){
    global $url;
    $flat=html_entity_decode(strip_tags($html),ENT_QUOTES);
    check260(str_contains($flat,'Open your portal below.Buttons shown · Customer Portal') && str_contains($flat,'Use this sign-in button.Clicked · Customer Portal') && str_contains($flat,'Ask support.Buttons shown · Message a human'),$name.' per-reply activity');
    check260(substr_count($flat,'Clicked · Customer Portal')===1 && substr_count($flat,'Clicked · Rates & Fees')===1 && str_contains($html,'Terms &amp; Policies') && str_contains($flat,'Buttons shown · Book now'),$name.' original labels, escaping and deduplication');
    check260(!str_contains($html,'SECRET_') && !str_contains($html,'sendgrid.') && !str_contains($html,hash('sha256',$url)) && !str_contains($html,'href="'.$url),$name.' no private test, tracking link or trace leakage');
}
verify285($mail[0]['message'],'after-chat');
ccat_deliver_transcripts();check260(count($mail)===1,'no resend');
$day=ccat_at($start+50,'Y-m-d');
$form=['start'=>$day,'end'=>$day,'recipient'=>ccat_report_fingerprint($c)];
$result=ccat_manual_send($form+['logs'=>1]);
check260(is_string($result) && count($mail)===2,'manual eligible report');
verify285($mail[1]['message'],'manual');
ccat_manual_send($form);
check260(count($mail)===3 && !str_contains($mail[2]['message'],'Full Conversation Transcript') && !str_contains($mail[2]['message'],'Buttons shown'),'no controls or transcript when logs are off');
$c['delivery']='daily';update_option('ccat_local_config',$c);
$recipient=ccat_recipient_id();
$wpdb->update(ccat_table(),['recipient'=>$recipient,'mailed'=>3],['session'=>$session]);
update_option('ccat_report_from',$start);update_option('ccat_report_due',$end);
ccat_send_digest();
check260(count($mail)===4,'scheduled report');
verify285($mail[3]['message'],'scheduled');
clicked285($one,'customer_portal');
check260(substr_count($mail[0]['message'],'<strong>Clicked</strong> · Customer Portal')===1 && ccat285_mail_controls(summary285()['logs'][$bot.'|'.$session][0])==='Clicked · Customer Portal','late click only affects future reads');

$gap=['gap'=>'knowledge','reason'=>'missing'];
$open=logged285('Any specials?', 'No listing.', [],$gap,wp_generate_uuid4(),2);
$hidden=logged285('ANY specials!', 'No answer.', [],$gap+['review'=>2],wp_generate_uuid4(),2);
$closed=logged285('Earlier completed gap', 'Missing details.', [],$gap+['review'=>1],wp_generate_uuid4(),2);
logged285('Earlier correction', 'No details.', [],$gap+['attention'=>3],wp_generate_uuid4(),2);
logged285('Preview topic', 'Missing.', [],$gap+['preview'=>1],wp_generate_uuid4(),2);
logged285('Flagged unrelated issue','Review this.',[],['attention'=>1],wp_generate_uuid4(),2);
check260(filter285('gaps')===5 && filter285('gaps','','public')===4 && filter285('gaps','','preview')===1 && filter285('gaps','specials')===2,'gap filter, search and preview scope');
check260(filter285('open')===3 && filter285('resolved')===3 && filter285('ignored')===1 && filter285('corrected')===1,'legacy decisions retained, separate flag still open');
check260(open285(summary285())===1 && ccat_stat_labels(summary285())['Information gaps']===4,'existing reviews reflected in report counts');
check260(!is_wp_error(ccat284_review(['op'=>'ignore','turn'=>$open])) && filter285('open')===2 && open285(summary285())===0,'ignore removes open suggestion');
check260(str_contains(ccat_digest_summary(summary285(),$start,$end),'No open gaps.') && filter285('gaps')===5,'ignored items retained in history only');
check260(!is_wp_error(ccat284_review(['op'=>'flag','turn'=>$hidden])) && filter285('open')===3 && open285(summary285())===1,'old hidden gap reopens');
$_GET=['page'=>'ccat-stats','scope'=>'public','from'=>$day,'to'=>$day];
ob_start();ccat_stats_page();$html=ob_get_clean();
check260(str_contains($html,'Most repeated questions') && str_contains($html,'2×') && str_contains($html,'33.3%') && str_contains($html,'4 of 12') && !str_contains($html,'Preview topic'),'recurring questions across decisions and gap rate');
check260(str_contains($html,'attention=gaps') && str_contains($html,'scope=public') && str_contains($html,'from='.$day) && str_contains($html,'#ccat-log') && !str_contains($html,'ccat-gaps'),'Stats links to date and scope filtered log');
$_GET['page']='ccat-inbox';$_GET['attention']='gaps';
ob_start();ccat_inbox_page();$html=ob_get_clean();
check260(str_contains($html,'4 conversations · Page 1 of 1') && str_contains($html,'Information gaps') && !str_contains($html,'ccat-gaps') && !str_contains($html,'Delete all gaps'),'single review experience');
check260(!function_exists('ccat16_gaps') && !has_action('wp_ajax_ccat_review_gap') && ccat250_legacy_page('ccat-gaps')==='ccat-inbox&attention=gaps','old tab and duplicate handler retired, bookmark redirected');
check260(!ccat16_clear('gaps') && filter285('gaps')===5,'retired gap deletion cannot erase history');
echo "QA AND GAP REVIEW PASSED\n";
