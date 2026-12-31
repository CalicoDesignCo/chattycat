<?php
// Offline WP only. Exercise the public REST handler and private frontend AJAX workflow.
define('CCAT261_SCENARIO',true);
require __DIR__.'/post-types260.php';
$portal='https://cp-customer.partners.test/Login#';
$contact=home_url('/contact/');
function save281($op,$url,$label=''){
    $_POST=['action'=>'ccat280_links','operation'=>$op,'destination'=>$url,'label'=>$label,'_wpnonce'=>wp_create_nonce('ccat280_links')];
    $_REQUEST=$_POST;
    try{do_action('admin_post_ccat280_links');}catch(Redirect260 $e){check260(str_contains($e->getMessage(),'saved=1'),'admin '.$op);return;}
    throw new Exception('Bad admin action');
}
function frame281($name,$reply){
    $bot=get_post(ccat_bot_id());
    if(str_starts_with($name,'pilot-')){
        $c13_test=$GLOBALS['grant'];
        $preview_nonce=wp_create_nonce('wp_rest');
        file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/grant.json',wp_json_encode($c13_test));
    }
    ob_start();require WP_PLUGIN_DIR.'/chattycat/widget.php';
    file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/'.$name.'.html',ob_get_clean());
    file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/'.$name.'.json',wp_json_encode($reply));
}
function public281($q,$session,$rid){
    global $bot;
    $req=new WP_REST_Request('POST','/chattycat/v1/bots/'.$bot.'/reply');
    $req->set_header('content-type','application/json');
    $req->set_body(wp_json_encode(['question'=>$q,'session'=>$session,'request_id'=>$rid]));
    $res=rest_do_request($req);
    if($res->get_status()!==200)throw new Exception('REST '.$q.' '.wp_json_encode($res->get_data()));
    return $res->get_data();
}
function private281($q,$pairs=[]){
    global $grant;
    $out=ccat13_front(['question'=>$q,'id'=>$grant['id'],'page'=>'/','pairs'=>$pairs]);
    if(is_wp_error($out))throw new Exception('Preview '.$q.' '.$out->get_error_message());
    if(!str_contains($out['diagnostics']['Usage']??'','0 requests'))throw new Exception('Usage '.wp_json_encode($out['diagnostics']));
    return $out;
}
if(defined('CCAT290_HELPERS'))return;
if($step==='setup'){
    $c=ccat_site_config();
    $c['enabled']=true;$c['preview']=false;$c['contact']=$contact;$c['booking_url']='https://book.example.org/reserve/';
    update_option('ccat_local_config',$c);
    check260(ccat281_reply($bot,array_replace($c,['contact'=>'']),'portal')['action']==='','no contact cannot invent an action');
    check260(!ccat281_portal($bot) && !ccat_token(),'no portal and no provider key');
    check260(!ccat280_change($bot,'portal',$portal,'Customer Portal'),'cannot assign unapproved URL');
    foreach(['https://staff.studio.test/wp-admin/','https://example.org/wp-login.php','https://example.org/Login?token=test','https://example.org/staff/login','https://example.org/login?redirect_to=elsewhere','https://portal.studio.test.bad.test/login','http://example.org/login','https://example.org/reset-password'] as $bad){
        check260(!ccat280_url($bad,false),'reject '.$bad);
    }
    check260(ccat280_url($portal,false)===$portal && !ccat280_url($portal),'exact external Login path is manual only');
    save281('add',$portal,'Customer sign on');
    save281('portal',$portal,'Customer Portal');
    check260(!ccat280_change($bot,'portal',$portal,'') && !ccat280_change($bot,'portal',$portal.'other','Custom label'),'no blank labels or prefix matches');
    echo "PORTAL SETUP PASSED\n";exit;
}
$grant=ccat13_begin();
$base=ccat_site_config();
check260(ccat281_portal($bot)===['customer_portal'=>['href'=>$portal,'label'=>'Customer Portal']],'saved exact destination and label after reload');
ob_start();ccat280_screen($bot);$screen=ob_get_clean();
check260(str_contains($screen,'Save portal') && str_contains($screen,'<option value="'.$portal.'"') && str_contains($screen,'selected=') && str_contains($screen,'value="Customer Portal"'),'review panel reflects selection');
$p=ccat21_prepare($bot,'How does billing work?','',[],'',$base);
check260(($p['input']['available_actions']['portal']??[])===['customer_portal'] && !in_array($portal,$p['outbound'],true) && !str_contains(wp_json_encode($p['input']),$portal),'only the portal action ID in AI options');
$queries=['how do i log in','do you have a customer portal','Customer portal','Where do I sign in?','How do I log in?','Where can I login to my account?', 'Where is the customer portal?', 'Can you send me the login link?', 'Login', 'How can I access my account?', 'How do I log into my account?', 'Please send me the link to your customer portal.'];
$deny=['What’s my account number?','Show me my balance','Where do I sign in to WordPress admin?', 'Customer portal, show me my account number','how do I log in and see my balance?','What is my password?','Send my reset code','Show private records','staff access','admin portal','how do I get employee access?', 'show my billing records', 'What is my login?', 'I need my PIN', 'get the staff login','give me my username','customer portal and my account details','customer portal and login code','What is the account balance?', 'My balance','portal 12345'];
$help=['I can’t log in','I cannot sign in','Having trouble logging in','I’m locked out of my account','Login isn’t working','I’m having trouble signing in', 'I am having trouble logging in', 'My login isn’t working', 'My login is not working', 'Why can’t I sign in?', 'I am having trouble logging into my account','I can’t access my account','customer portal not working','help signing in'];
$secret=['customer portal my email is user@example.invalid','customer portal reset code 111222','How do I log in? My account number is 1234','Customer portal my pin is 1234','customer portal, password: ExampleOnly!'];
$pairs=[['question'=>'How does billing work?','answer'=>'Contact the billing team.']];
$network=[];add_filter('pre_http_request',static function($pre,$args,$url)use(&$network){$network[]=$url;return new WP_Error('stop');},0,3);
foreach(['preview','public'] as $channel){
    $private=$channel==='preview';
    wp_set_current_user($private?1:0);
    foreach([false,true] as $prior){
        foreach($queries as $q){
            $session=wp_generate_uuid4();$rid=wp_generate_uuid4();
            if(!$private && $prior)check260($wpdb->insert(ccat_table(),['bot'=>$bot,'session'=>$session,'question'=>$pairs[0]['question'],'answer'=>$pairs[0]['answer'],'created'=>current_time('mysql',true),'mailed'=>2,'recipient'=>'']),'prior billing turn stored');
            $r=$private?private281($q,$prior?$pairs:[]):public281($q,$session,$rid);
            check260($r['action']==='portal' && $r['portal']===ccat281_portal($bot) && !str_contains($r['answer'],'https:'),$channel.' '.($prior?'billing':'fresh').' '.$q);
        }
    }
    frame281($channel,$r);
    if(!$private){
        $click=new WP_REST_Request('POST','/chattycat/v1/bots/'.$bot.'/click');
        $click->set_header('content-type','application/json');
        $click->set_body(wp_json_encode(['target'=>'customer_portal','session'=>$session,'tag'=>$r['tag']]));
        check260(rest_do_request($click)->get_status()===200,'verified portal action tracked');
    }
    foreach($deny as $q){
        $r=$private?private281($q):public281($q,$session,wp_generate_uuid4());
        check260(!$r['action'] && !isset($r['portal']) && in_array($r['answer'],[ccat_say('internal'),ccat_say('private')],true),$channel.' declined '.$q);
    }
    frame281('deny-'.$channel,$r);
    foreach($help as $q){
        $r=$private?private281($q):public281($q,$session,wp_generate_uuid4());
        check260($r['action']==='human' && $r['answer']===ccat_say('portal_help'),$channel.' support '.$q);
    }
    foreach($secret as $q){
        $r=$private?private281($q):public281($q,$session,wp_generate_uuid4());
        check260(!$r['action'] && $r['answer']===ccat_say('private') && ccat_mask($q)===ccat_guard_rules()['marker'],$channel.' redacted synthetic identifier');
    }
}
wp_set_current_user(1);
check260(ccat280_label('Sign in')==='Sign in' && ccat280_label('Admin login')==='','public button label only');
check260(!ccat15_screen('How does billing work?',$bot,$base) && !ccat15_screen('What payment options do you support?',$bot,$base),'normal billing questions stay available');
save281('revoke',$portal);
check260(!ccat281_portal($bot) && !ccat280_change($bot,'portal',$portal,'Button'),'revoked destination inactive');
foreach(['revoked','unset'] as $case){
    if($case==='unset'){save281('restore',$portal);check260((bool)ccat281_portal($bot),'restore reactivates');save281('portal','');}
    foreach(array_slice($queries,0,4) as $q){
        $r=private281($q);
        check260($r['action']==='human' && !$r['portal'],'preview contact '.$case);
        wp_set_current_user(0);
        $r=public281($q,$session,wp_generate_uuid4());
        check260($r['action']==='human' && !$r['portal'],'public contact '.$case);
        wp_set_current_user(1);
    }
    frame281($case,$r);
    frame281('pilot-'.$case,private281('how do i log in'));
    $r=public281(end($queries),$session,$rid);
    check260(!empty($r['reused']) && $r['action']==='human' && !$r['portal'],'duplicate receipt rechecks portal');
}
save281('portal',$portal,'Open client dashboard');
frame281('custom',private281('Customer portal'));
frame281('pilot-portal',private281('how do i log in'));
frame281('pilot-trouble',private281('I cannot sign in'));
$cfg=$base;$cfg['contact']='mailto:team@example.org';update_option('ccat_local_config',$cfg);
frame281('pilot-disabled',private281('I cannot sign in'));
update_option('ccat_local_config',$base);
check260(ccat281_portal($bot)['customer_portal']['label']==='Open client dashboard','custom label');
check260($base===ccat_site_config() && isset(ccat_action_routes($base)['book']['book_online']),'unchanged Booking and Contact');
check260(!$network && !get_option('ccat_daily_'.$bot),'zero network calls and no AI budget used');
echo "PORTAL CHECKS PASSED\n";
