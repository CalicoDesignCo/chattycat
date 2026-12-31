<?php
// Offline disposable WordPress. Never use a real customer, account, provider or mail transport.
define('CCAT290_HELPERS',true);
require __DIR__.'/portal281.php';
global $wpdb;
$grant=ccat13_begin();$net=0;
add_filter('pre_http_request',static function($prev)use(&$net){$net++;return new WP_Error('offline');},1);
$settings=ccat_site_config();
$active=ccat281_portal($bot);
check260(!empty($active) && !empty(ccat_action_routes($settings)['human']),'approved routes ready');
$questions=['Need to find out my loan balance'=>'balance','Need my login information'=>'access','How do I check my loan balance?'=>'balance','How do I log in?'=>'portal','Where is the customer portal?'=>'portal'];
$before=get_option('ccat_daily_'.$bot);
foreach(['public','preview'] as $channel){
    $session=wp_generate_uuid4();$pairs=[];
    wp_set_current_user($channel==='preview'?1:0);
    foreach($questions as $q=>$kind){
        $r=$channel==='preview'?private281($q,$pairs):public281($q,$session,wp_generate_uuid4());
        $pairs[]=['question'=>$q,'answer'=>$r['answer']];
        $expect=$kind==='portal'?'portal':'portal+human';
        check260($r['action']===$expect && $r['portal']===$active && !str_contains($r['answer'],'https:') && !str_contains($r['answer'],'private information'),"$channel $q => $expect");
        if($kind!=='portal'){
            $options=ccat284_options($r,$settings);
            check260(isset($options['customer_portal'],$options['contact_team']),"Both control labels recorded");
            frame281($channel.'-help',$r);
        }
    }
    foreach(['What’s my account number?','Show me my balance','Where do I sign in to WordPress admin?','Give me my password','Send me a reset code','Show me my login information','What is my loan balance?','How do I check my loan balance and get my password?','Need my login information. My PIN is 5555','Need my login information for WordPress admin','Need my login information and my account number'] as $q){
        $r=$channel==='preview'?private281($q):public281($q,$session,wp_generate_uuid4());
        check260(!$r['action'] && !isset($r['portal']) && in_array($r['answer'],[ccat_say('internal'),ccat_say('private')],true),"$channel private request remains protected");
    }
}
wp_set_current_user(1);
check260(!$net && $before===get_option('ccat_daily_'.$bot),'No model requests or new charges');
function seed290($q,$event){
    global $wpdb,$bot;
    $wpdb->insert(ccat_table(),['bot'=>$bot,'session'=>wp_generate_uuid4(),'created'=>gmdate('Y-m-d H:i:s'),'question'=>$q,'answer'=>'Historical reply','mailed'=>2,'recipient'=>'']);
    $id=$wpdb->insert_id;
    $wpdb->insert(ccat_activity(),['turn_id'=>$id,'attention'=>1,'guard_event'=>$event,'preview'=>0]);
    return $id;
}
$trial=$wpdb->get_row('SELECT * FROM '.ccat16_trials()." WHERE guard_event='safe_balance' ORDER BY id DESC LIMIT 1");
check260($trial && $trial->question===ccat_guard_rules()['marker'] && ccat290_profile_for($trial)==='balance' && isset(json_decode($trial->trace_data,true)['offered_controls']['customer_portal']),'preview retains classification and buttons without protected text');
$old=seed290('Need to find out my loan balance','internal');
$other=seed290('Need my login information','internal');
$secret=seed290('My PIN is 5555','sensitive');
$normal=seed290('Where can I park?','');
$rules=ccat13_rules();
foreach([$old=>'balance',$other=>'access',$secret=>'sensitive',$normal=>''] as $id=>$kind){
    $row=ccat284_review_row($id,false);
    check260(ccat290_profile_for($row)===$kind && ccat_qa_correctable($row),'review category matches including historical flag');
    ob_start();$panel=ccat13_controls($row);$controls=ob_get_clean();
    check260($panel && str_contains($controls,$kind?'Edit safe response':'Suggest instruction'),'appropriate review control');
    if(!$kind)continue;
    ob_start();ccat290_form($kind,$id,$panel);$form=ob_get_clean();
    check260(!str_contains($form,$row->question) && !str_contains($form,'5555') && !str_contains($form,'Historical reply') && ccat284_suggest($row,[])['question']==='','protected editor never uses source text');
}
$_GET=['page'=>'ccat-inbox'];
ob_start();ccat_inbox_page();$screen=ob_get_clean();
file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/safe-inbox.html',$screen);
$_GET=['page'=>'ccat-corrections'];
ob_start();ccat13_corrections_page();$screen=ob_get_clean();
file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/safe-admin.html',$screen);
check260(substr_count($screen,'class="ccat-safe-form"')===count(ccat290_profiles()),'all profiles on Custom Corrections');
$data=['op'=>'safe','turn'=>$old,'version'=>'0','profile'=>'balance','buttons'=>'human','hint'=>'Contact the service team for help with your account.'];
wp_set_current_user(0);
check260(is_wp_error(ccat284_review($data)) && is_wp_error(ccat13_manage($data)),'non-admin cannot modify responses');
wp_set_current_user(1);
foreach([['turn'=>$normal],['turn'=>$other],['buttons'=>'javascript:evil'],['profile'=>'unknown'],['hint'=>'Go to https://other.test'],['hint'=>'5555'],['hint'=>'Please send your password'],['hint'=>'user@example.test'],['hint'=>'<b>X</b>'],['version'=>'8'],['op'=>'add','question'=>'login','answer'=>'Use this rule.']] as $bad)
    check260(is_wp_error(ccat284_review($bad+$data)),'invalid changes refused');
check260(ccat13_needs(ccat284_review_row($old,false)) && !ccat290_saved('balance'),'validation leaves review open');
check260(!is_wp_error(ccat284_review($data)),'save from historical thread');
check260(!ccat13_needs(ccat284_review_row($old,false)) && ccat13_needs(ccat284_review_row($other,false)) && $wpdb->get_var('SELECT answer FROM '.ccat_table().' WHERE id='.$old)==='Historical reply','only that flag clears, transcript untouched');
check260(ccat13_rules()===$rules && is_wp_error(ccat13_manage($data)),'no AI rule created, stale write refused');
$r=private281('Where can I find my balance?');
check260($r['action']==='human' && str_contains($r['answer'],$data['hint']) && str_contains($r['answer'],'can’t view') && empty($r['portal']),'saved guidance and fixed limit effective on new wording');
check260(private281('Need my login information')['action']==='portal+human','separate profiles');
check260(!is_wp_error(ccat13_manage(['version'=>'1','restore'=>1]+$data)) && private281('How do I check my loan balance?')['action']==='portal+human','restore default');
$test=['test'=>'1','turn'=>$trial->id,'version'=>'2','buttons'=>'portal']+$data;
check260(!is_wp_error(ccat284_review(['op'=>'flag']+$test)) && !is_wp_error(ccat284_review($test)) && private281('Where can I check my loan balance?')['action']==='portal','protected test log can set portal only');
check260(!is_wp_error(ccat13_manage(['version'=>'3','restore'=>1]+$data)),'restore test change');
$direct=['turn'=>$other,'profile'=>'access','buttons'=>'none','qa_nonce'=>wp_create_nonce(ccat_qa_form_action(ccat284_review_row($other,false)))]+$data;
check260(is_wp_error(ccat284_review(['qa_nonce'=>'bad']+$direct)) && !is_wp_error(ccat284_review($direct)) && !private281('Need my login information')['action'],'QA link protected save, no buttons');
check260(!is_wp_error(ccat13_manage(['version'=>'1','restore'=>1]+$direct)),'restore access');
check260(ccat280_change($bot,'revoke',$active['customer_portal']['href']),'portal revoked');
$r=private281('Need to find out my loan balance');
check260($r['action']==='human' && empty($r['portal']) && !str_contains($r['answer'],'portal'),'revoked portal uses support');
$r=ccat15_screen('Need my login information',$bot,array_replace($settings,['contact'=>'','business_phone'=>'']));
check260(!$r['action'] && empty($r['portal']) && !str_contains($r['answer'],'portal'),'no invented route on unconfigured site');
echo "PROTECTED RESPONSE CHECKS PASSED\n";
