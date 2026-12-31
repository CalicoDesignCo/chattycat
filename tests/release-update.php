<?php
// Disposable WordPress Playground ONLY. Mount a package directory at /artifacts.
if (!defined('CCAT_DISPOSABLE_ARTIFACTS')) {
    if (!is_dir('/pilot-tests') || !is_file('/artifacts/chattycat.zip')) exit(1);
    define('CCAT_DISPOSABLE_ARTIFACTS','/artifacts');
    require '/wordpress/wp-load.php';
}
require_once ABSPATH.'wp-admin/includes/plugin.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
set_exception_handler(function($e){echo 'ERROR '.$e->getMessage().' line '.$e->getLine()."\n";exit(1);});
function release_check($value,$message) {
    if (is_wp_error($value)) throw new Exception($message.' '.$value->get_error_message());
    if (!$value) throw new Exception($message);
    echo 'PASS '.$message."\n";
}
echo "WordPress ".$GLOBALS['wp_version']." PHP ".PHP_VERSION."\n";
wp_set_current_user(1);
// Approved pages require HTTPS. Playground's CLI uses a temporary HTTP origin.
add_filter('home_url',static fn($url)=>preg_replace('~^https?://[^/]+~','https://studio.test',$url));
$file='chattycat/chattycat.php';
$path=WP_PLUGIN_DIR.'/'.$file;
$zip=CCAT_DISPOSABLE_ARTIFACTS.'/chattycat.zip';
release_check(!file_exists($path) && get_option('ccat_local_config',null)===null,'disposable clean site');
$older=is_file(CCAT_DISPOSABLE_ARTIFACTS.'/previous.zip');
$install=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
release_check($install->install($older?CCAT_DISPOSABLE_ARTIFACTS.'/previous.zip':$zip),'install exact package');
release_check(activate_plugin($file)===null && is_plugin_active($file),'activate plugin');
do_action('init');
$header=get_plugin_data($path,false,false);
$version='2.9.0';
$baseline=defined('CCAT_DISPOSABLE_PILOT')?'2.5.2.1':(getenv('CCAT_OLD')==='2.7.1'?'2.7.1':(getenv('CCAT_OLD')==='2.8.3'?'2.8.3':'2.8.0'));
if($older && in_array(getenv('CCAT_OLD'),['2.8.4','2.8.5','2.8.6','2.8.7','2.8.8','2.8.9'],true))$baseline=getenv('CCAT_OLD');
release_check($header['Version']===($older?$baseline:$version) && CCAT_PLUGIN_VERSION===$header['Version'] && $header['Name']==='ChattyCat by Calico Design' && $header['UpdateURI']===ChattyCat_GitHub_Updater::REPO,'installed identity and updater metadata');
release_check(has_filter('update_plugins_github.com',['ChattyCat_GitHub_Updater','update'])!==false && has_filter('plugins_api',['ChattyCat_GitHub_Updater','details'])!==false,'updater and plugin details hooks registered');
release_check(ccat_bot_id() && !ccat_live(),'new install defaults to disabled');
release_check(ccat21_ai(ccat_site_config()) && function_exists('ccat251_test_connection') && function_exists('ccat_contact_assets'),'original install uses AI-led mode, connection checks and the contact renderer');
$key='sk-'.str_repeat('EXAMPLE_',5);
release_check(ccat_save_settings(['dashboard'=>1,'imported'=>1,'provider'=>'link','model'=>'gpt-5.4-mini','name'=>'Example Venue','preview'=>1,'api_key'=>$key,'faq'=>'Open at noon.','limit'=>44,'words'=>['human'=>'Contact our team','unknown'=>'Could you give me another clue?']])===true,'save synthetic preview settings');
$before=ccat_site_config();
if($header['Version']==='2.8.8'){
    release_check($before['design']['launch_effect']==='off' && $before['design']['launch_interval']===20,'existing Off and interval saved by 2.8.8');
    update_option('ccat_test_saved_motion',true);
}
release_check(ccat_token()===$key && !str_contains($before['secret'],$key) && strlen(base64_decode($before['secret'],true))===40+strlen($key),'encrypted project key saved on '.$header['Version']);
update_option('ccat_test_key_digest',hash('sha256',$before['secret']));
$bot=ccat_bot_id();
if(in_array($header['Version'],['2.8.5','2.8.6','2.8.7','2.8.8','2.8.9','2.9.0'],true)){
    $signIn='https://access.partner.test/Login#';
    release_check(ccat280_change($bot,'add',$signIn,'Public access') && ccat280_change($bot,'portal',$signIn,'Client access'),'seed portal and separate button label');
    release_check(ccat280_change($bot,'add','https://shop.partner.test/buy','Shop') && ccat280_change($bot,'add','https://old.partner.test/gone','Old') && ccat280_change($bot,'revoke','https://old.partner.test/gone'),'seed manual and revoked links');
    update_option('ccat_test_approved',ccat280_policy($bot));
}
$doc='https://docs.google.com/document/d/Synthetic-Release-123456/edit';
ccat_save_docs($bot,[$doc=>['enabled'=>true,'label'=>'Fixture']],'website');
update_post_meta($bot,ccat_doc_key($doc),['success'=>time(),'text'=>'Synthetic reference.']);
update_post_meta($bot,'_ccat_doc_mode','sections');
global $wpdb;
$session=wp_generate_uuid4();
$thread=ccat_table();
foreach (['First','Second'] as $question) {
    release_check($wpdb->insert($thread,['bot'=>$bot,'session'=>$session,'created'=>gmdate('Y-m-d H:i:s'),'question'=>$question,'answer'=>'Open at noon.','mailed'=>2]),'seed conversation turn '.$question);
}
$approved=ccat_origin().'/approved/';
update_post_meta($bot,'_ccat_pages',[$approved]);
update_post_meta($bot,'_ccat_page_ids',[$approved=>42]);
release_check(ccat_pages($bot)===[$approved],'approved page usable before upgrade');
if($version===$baseline && $older){
    release_check(!str_contains(file_get_contents(dirname($path).'/corrections.php'),'ccat284_profile_form'),'earlier conversation build installed');
    $u=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
    release_check($u->install($zip,['overwrite_package'=>true]),'same version custom ZIP replacement');
    release_check(str_contains(file_get_contents(dirname($path).'/corrections.php'),'ccat284_profile_form'),'new correction controls installed');
}else{
$main=file_get_contents($path);
if (!$older) file_put_contents($path,str_replace('Version: '.$version,'Version: '.$baseline,$main));
wp_clean_plugins_cache(true);
$expected=ChattyCat_GitHub_Updater::REPO.'/releases/download/v'.$version.'/chattycat.zip';
$published=is_file(CCAT_DISPOSABLE_ARTIFACTS.'/latest.json');
$meta=$published?file_get_contents(CCAT_DISPOSABLE_ARTIFACTS.'/latest.json'):wp_json_encode(['id'=>34,'draft'=>false,'prerelease'=>false,'tag_name'=>'v'.$version,'assets'=>[['name'=>'chattycat.zip','size'=>filesize($zip),'state'=>'uploaded','browser_download_url'=>$expected]]]);
echo ($published?'Downloaded release metadata and ZIP':'Local metadata and release ZIP')."\n";
add_filter('pre_http_request',static function($value,$args,$url)use($meta){
    if ($url===ChattyCat_GitHub_Updater::API) $body=$meta;
    elseif (str_contains($url,'api.wordpress.org/plugins/update-check/')) $body='{"plugins":{},"translations":[],"no_update":{}}';
    else return new WP_Error('disabled','External HTTP disabled for this test.');
    return ['response'=>['code'=>200,'message'=>'OK'],'headers'=>[],'body'=>$body,'cookies'=>[]];
},10,3);
delete_site_transient(ChattyCat_GitHub_Updater::CACHE);
wp_update_plugins();
$updates=get_site_transient('update_plugins');
release_check(($updates->response[$file]->new_version??'')===$version,$older?'WordPress offers release to previous version':'WordPress offers release to older header fixture');
release_check($updates->response[$file]->package===$expected,'package is pinned to matching tag');
add_filter('upgrader_pre_download',static function($value,$url)use($zip,$expected){
    if($url!==$expected)return $value;
    $temp=wp_tempnam('chattycat.zip');
    copy($zip,$temp);
    return $temp;
},10,2);
$u=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
$result=$u->bulk_upgrade([$file]);
release_check($result[$file]??false,'standard WordPress bulk upgrade');
}
wp_clean_plugins_cache(true);
release_check(get_plugin_data($path,false,false)['Version']===$version && str_contains(file_get_contents(dirname($path).'/visibility.php'),'ccat_public_output') && is_file(dirname($path).'/summary.php') && is_file(dirname($path).'/summary.js') && is_plugin_active($file),'installed files restored and plugin remains active');
release_check($wpdb->get_col($wpdb->prepare("SELECT question FROM $thread WHERE bot=%d AND session=%s ORDER BY id",$bot,$session))===['First','Second'],'existing conversation retained in order');
release_check(ccat_site_config()===$before && ccat_token()===$key && ccat_preview() && ccat_bot_id()===$bot && get_post($bot)->post_content==='Open at noon.','settings, encrypted credential, FAQ and preview retained');
release_check(get_post_meta($bot,'_ccat_pages',true)===[$approved] && get_post_meta($bot,'_ccat_page_ids',true)===[$approved=>42] && !get_option('ccat_client_report'),'existing approvals retained and no recipients added');
release_check(array_keys(ccat_docs($bot))===[$doc] && get_post_meta($bot,'_ccat_doc_mode',true)==='sections' && get_post_meta($bot,ccat_doc_key($doc),true)['text']==='Synthetic reference.','existing Doc, saved reading preference and synced text retained');
wp_update_plugins();
release_check(empty(get_site_transient('update_plugins')->response[$file]),'no duplicate update offered');
echo "WORDPRESS PACKAGE TEST PASSED\n";
