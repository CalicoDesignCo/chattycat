<?php
// Only run against the disposable WordPress site created by release-update.php.
if (!defined('CCAT_DISPOSABLE_ARTIFACTS')) {
    if(!is_dir('/pilot-tests') || !is_file('/artifacts/chattycat.zip'))exit(1);
    require '/wordpress/wp-load.php';
}
require_once ABSPATH.'wp-admin/includes/plugin.php';
wp_set_current_user(1);
add_filter('home_url',static fn($url)=>preg_replace('~^https?://[^/]+~','https://studio.test',$url));
function verify_reload($ok,$name){
    if(!$ok){echo 'FAIL '.$name."\n";exit(1);}
    echo 'PASS '.$name."\n";
}
verify_reload(is_plugin_active('chattycat/chattycat.php') && CCAT_PLUGIN_VERSION==='2.9.0' && function_exists('ccat_contact_assets'),'2.9.0 active on next request');
verify_reload(ccat_site_config()['display_mode']==='all' && ccat_site_config()['display_pages']===[] && ccat_site_config()['show_credit']===1,'all pages and visible credit by default');
verify_reload(!ccat16_policy()['branches'],'no automatic parent rules');
verify_reload(ccat16_policy()['excluded_types']===[],'no post type excluded on upgrade');
$config=ccat_site_config();
$design=ccat_design($config);
$previousMotion=get_option('ccat_test_saved_motion');
verify_reload($design['launch_icon_desktop']===58 && $design['launch_icon_mobile']===58 && $design['launch_text_desktop']===50 && $design['launch_text_mobile']===50 && $design['launch_effect']===($previousMotion?'off':'bounce') && $design['launch_interval']===($previousMotion?20:5),'existing launcher sizing, saved choices and new Bounce defaults');
verify_reload(ccat_say('unknown')==='Could you give me another clue?' && ccat_say('human')==='Contact our team' && ccat_say('internal')===ccat_copy_defaults()['internal'] && !preg_match('/api key|password/i',ccat_say('internal')),'custom translations survive alongside new Internal default');
$id=ccat_bot_id();
if($before=get_option('ccat_test_approved')){
    $catalog=ccat280_catalog($id);
    $signIn='https://access.partner.test/Login#';
    verify_reload(ccat280_policy($id)===$before,'unchanged previous approved link data');
    verify_reload($catalog[$signIn]['type']==='portal' && ccat281_portal($id)===['customer_portal'=>['href'=>$signIn,'label'=>'Client access']],'saved single portal and separate label');
    verify_reload($catalog['https://shop.partner.test/buy']['type']==='general' && $catalog['https://shop.partner.test/buy']['active'] && !$catalog['https://old.partner.test/gone']['active'],'existing manual links default to General and revocations stay revoked');
}
verify_reload($id && ccat21_ai($config) && $config['conversation_mode']==='ai','AI-led after upgrade');
verify_reload($config['preview'] && !$config['enabled'] && $config['limit']===44 && ccat_preview(),'visibility and budget');
verify_reload(ccat_token()==='sk-'.str_repeat('EXAMPLE_',5),'credential remains readable');
verify_reload(hash('sha256',$config['secret'])===get_option('ccat_test_key_digest'),'original encrypted bytes unchanged');
verify_reload(get_post($id)->post_content==='Open at noon.','saved FAQ');
verify_reload(count(ccat_docs($id))===1,'saved Google Doc');
verify_reload(ccat_pages($id)===['https://studio.test/approved/'],'approved page usable after upgrade');
global $wpdb;
verify_reload($wpdb->get_col('SELECT question FROM '.ccat_table().' ORDER BY id')===['First','Second'],'thread order on next request');
verify_reload(function_exists('ccat250_summary_editor') && ccat250_approved_summary()==='' && !ccat_owns_index(get_option('ccat_visibility',[])),'business editor available with publishing still off');
$requests=0;
add_filter('pre_http_request',static function($pre,$args,$url)use(&$requests,$config){
    if ($url!=='https://api.openai.com/v1/chat/completions') return new WP_Error('offline','Unexpected request');
    $requests++;
    $body=json_decode($args['body'],true);
    if ($args['headers']['Authorization']!=='Bearer sk-'.str_repeat('EXAMPLE_',5) || $body['model']!==$config['model']) {
        return ['response'=>['code'=>401],'body'=>'{}','headers'=>[]];
    }
    return ['response'=>['code'=>200],'body'=>wp_json_encode(['choices'=>[['message'=>['content'=>'{"ok":true}']]]]),'headers'=>[]];
},10,3);
$connection=ccat251_test_connection();
verify_reload($requests===1 && !is_wp_error($connection) && $connection['state']==='connected' && get_option('ccat_connection_test')['ok']===true,'Test Connection passes with original key and model against simulated OpenAI');
echo "RELOAD PASSED\n";
