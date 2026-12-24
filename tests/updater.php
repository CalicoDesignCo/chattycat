<?php
// Standalone deterministic checks. No third-party connections.
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',__DIR__);
function plugin_basename($path){return $path;}
function add_filter(...$unused){}
function add_action(...$unused){}
function current_user_can($cap){return $cap==='update_plugins';}
function get_site_transient($key){return $GLOBALS['cached']??false;}
function set_site_transient($key,$data,$ttl){$GLOBALS['cached']=$data; $GLOBALS['ttl']=$ttl;}
function delete_site_transient($key){unset($GLOBALS['cached']);}
function wp_safe_remote_get($url,$args){$GLOBALS['last']=[$url,$args]; $GLOBALS['calls']++;return $GLOBALS['response'];}
function is_wp_error($result){return $result===false;}
function wp_remote_retrieve_response_code($response){return $response[0];}
function wp_remote_retrieve_body($response){return $response[1];}
function esc_url($value){return htmlspecialchars($value,ENT_QUOTES);}
require __DIR__.'/../chattycat/updater.php';
use ChattyCat_GitHub_Updater as Updater;
function verify($ok,$label){if (!$ok) throw new RuntimeException($label);echo "PASS $label\n";}
$file='chattycat/chattycat.php';
Updater::register($file);
$calls=0;
$url=Updater::REPO.'/releases/download/v2.3.4/chattycat.zip';
$asset=['size'=>100,'name'=>'chattycat.zip','state'=>'uploaded','browser_download_url'=>$url];
$good=['tag_name'=>'v2.3.4','id'=>8,'prerelease'=>false,'draft'=>false,'assets'=>[$asset]];
foreach ([['prerelease'=>true],['draft'=>true],['id'=>0],['assets'=>[]],['tag_name'=>'v2.3.4-rc1'],['tag_name'=>[]],['tag_name'=>'v2.3.5']] as $case) {
    verify(Updater::parse($case+$good)===false,'reject invalid release '.json_encode($case));
}
foreach ([['size'=>0],['state'=>'pending'],['name'=>'source.zip'],['browser_download_url'=>'https://example.invalid/chattycat.zip'],['browser_download_url'=>Updater::REPO.'/releases/latest/download/chattycat.zip']] as $case) {
    verify(!Updater::parse(['assets'=>[$case+$asset]]+$good),'reject invalid asset '.json_encode($case));
}
$response=[200,json_encode($good)];
$old=['UpdateURI'=>Updater::REPO,'Version'=>'1.0.0'];
verify(Updater::update('other',$old,'other/main.php',[])==='other' && !$calls,'ignore unrelated plugins');
verify(Updater::update(false,['UpdateURI'=>'invalid']+$old,$file,[])===false && !$calls,'check Update URI');
$offer=Updater::update(false,$old,$file,[]);
verify($offer['version']==='2.3.4' && $offer['package']===$url && $offer['slug']==='chattycat','newer release pinned to exact asset');
verify($offer['requires']==='6.2' && $offer['requires_php']==='8.0','minimum requirements match');
verify($last[0]===Updater::API && $last[1]['sslverify'] && $last[1]['timeout']<=8 && empty($last[1]['headers']['Authorization']),'bounded anonymous HTTPS');
foreach(['2.3.4','2.4.0'] as $installed) verify(!Updater::update(false,['Version'=>$installed]+$old,$file,[]),'ignore equal versions and downgrades');
verify(Updater::details(null,'plugin_information',(object)['slug'=>'chattycat'])->download_link===$url,'details show release package');
verify($calls===1 && $ttl===21600,'cache positive response');
$_GET['force-check']=1;$GLOBALS['pagenow']='update-core.php';
foreach ([false,[403,''],[429,''],[200,'bad json']] as $response) {
    Updater::refresh();
    verify(Updater::release()===false && $ttl===900,'cache failed request after manual recheck');
}
echo "Updater checks passed.\n";
