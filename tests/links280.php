<?php
define('CCAT261_SCENARIO',true);
require __DIR__.'/post-types260.php';
$fixture=getenv('CCAT_HTML');
$host=$fixture && getenv('CCAT_FIXTURE_HOST')?getenv('CCAT_FIXTURE_HOST'):'business.test';
add_filter('home_url',static fn($url)=>preg_replace('~^https?://[^/]+~','https://'.$host,$url));
add_filter('admin_url',static fn($url)=>preg_replace('~^https?://[^/]+~','https://'.$host,$url));
update_post_meta($bot,'_ccat_origin',ccat_origin());
$apply="https://apply.$host/";
$vendor=$apply.'vendor-inquiry';
$q='How do I apply?';
$faq='https://extra.'.$host.'/faq';
$manual='https://partner.example.org/apply?id=5&step=one#me';
if($step==='setup'){
    $a=post260('equipment-financing','page');$b=post260('about','page');
    update_post_meta($bot,'_ccat_pages',[$a,$b]);
    update_post_meta($bot,'_ccat_page_ids',[$a=>$ids['equipment-financing'],$b=>$ids['about']]);
    update_option('ccat16_sources',[$a=>$ids['equipment-financing'],$b=>$ids['about']]);
    wp_update_post(['ID'=>$bot,'post_content'=>'See '.$faq]);
}else{$a=url260('equipment-financing');$b=url260('about');}
$html=static fn($content)=>'<html><head><title>Equipment Financing</title></head><body><main><p>Our business helps customers find financing options for their equipment.</p>'.$content.'</main></body></html>';
$anchor='<a href="'.$apply.'">Apply for Financing</a>';
$malicious='https://apply.'.$host.'.example.org/';
$source=$fixture?file_get_contents($fixture):$html('<a href="'.$apply.'"><img alt=""></a>'.$anchor.'<a href="'.$vendor.'">Offer Financing</a>');
$bodies=[$a=>$source,$b=>$html('')];$network=[];$answer=[];$revoke=false;
add_filter('pre_http_request',static function($pre,$args,$url)use(&$network,&$answer,&$bodies,&$revoke,$apply,$bot){
    $network[]=$url;
    if($url==='https://api.openai.com/v1/chat/completions'){
        $input=json_decode(json_decode($args['body'],true)['messages'][1]['content'],true);
        if($revoke)ccat280_change($bot,'revoke',$apply);
        $output=is_callable($answer)?$answer($input):$answer;
        return ['headers'=>[],'response'=>['code'=>200,'message'=>'OK'],'body'=>wp_json_encode(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>wp_json_encode($output)]]]])];
    }
    if(isset($bodies[$url]))return ['response'=>['code'=>200,'message'=>'OK'],'headers'=>['content-type'=>'text/html'],'body'=>$bodies[$url]];
    return $pre;
},1,3);
function sync280($id,$url){
    $status=ccat_sync_page($id,$url,10,$ok);
    if(!$ok)throw new Exception('Sync failed '.$url.' '.$status);
}
function save280($op,$url,$label='',$type=null){
    $_POST=['action'=>'ccat280_links','operation'=>$op,'destination'=>$url,'label'=>$label,'_wpnonce'=>wp_create_nonce('ccat280_links')];
    if($type!==null)$_POST['link_type']=$type;
    $_REQUEST=$_POST;
    try{do_action('admin_post_ccat280_links');}catch(Redirect260 $e){check260(str_contains($e->getMessage(),'saved=1'),'admin '.$op.' '.$e->getMessage());return;}
    throw new Exception('Bad admin action');
}
function render280($name,$reply){
    $bot=get_post(ccat_bot_id());
    $reply['titles']=ccat280_titles($bot->ID,$reply['answer']);
    ob_start();require WP_PLUGIN_DIR.'/chattycat/widget.php';
    file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/'.$name.'.html',ob_get_clean());
    file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/'.$name.'.json',wp_json_encode($reply));
}
$c=ccat_site_config();
$c['booking_url']='https://book.example.org/reserve/';
$c['contact']=home_url('/contact/');
$routes=ccat_action_routes($c);
if(defined('CCAT287_SCENARIO'))return;
$prepare=static fn()=>ccat21_prepare($bot,$q,$a,[],'',$c);
$run=static function($out,$before=null)use($prepare,$c,&$answer,$q){
    $answer=$out;
    $reply=ccat21_answer($before??$prepare(),$c,'synthetic');
    if(is_wp_error($reply))throw new Exception($reply->get_error_message());
    return ccat18_check_reply($reply,$q,$c);
};
if($step==='setup'){
    sync280($bot,$a);sync280($bot,$b);
    $snapshot=get_post_meta($bot,ccat_source_key($a),true);
    check260(!str_contains($snapshot['text'],$apply),'application href kept outside indexed page text');
    $rows=ccat280_catalog($bot);
    echo 'Origin '.ccat_origin().' • '.count($rows)." destinations\n";
    foreach($rows as $url=>$row)echo wp_parse_url($url,PHP_URL_HOST).wp_parse_url($url,PHP_URL_PATH).' '.$row['label']."\n";
    check260(($rows[$apply]['label']??'')==='Apply for Financing' && isset($rows[$apply]['refs'][$a]) && $rows[$apply]['status']==='Automatic','label, referring page and default approval');
    check260(isset($rows[$vendor]),'separate vendor URL');
    check260(!isset($rows[$faq]),'FAQ does not approve');
    $p=$prepare();$lid=array_search($apply,$p['outbound'],true);$pid=array_search($a,$p['dest'],true);
    check260($lid && $pid && !in_array($apply,$p['dest'],true) && !ccat230_pages($p,[$lid]),'link is not a readable page');
    check260(!metadata_exists('post',$bot,ccat_source_key($apply)) && !in_array($apply,ccat_pages($bot),true) && !in_array($apply,$network,true),'no request or indexed subdomain');
    $_GET=['view'=>'links'];ob_start();ccat_library_page();$admin=ob_get_clean();
    check260(str_contains($admin,'Apply for Financing') && str_contains($admin,$a) && str_contains($admin,'Approved · Automatic') && str_contains($admin,'Revoke'),'review screen');
    $reply=$run(static function($input)use($q,$apply){
        if($input['visitor']!==$q)throw new Exception('Wrong question');
        foreach($input['approved_links']??[] as $k=>$row)if($row['label']==='Apply for Financing' && $row['url']===$apply)return ['answer'=>'You can apply online.','links'=>[$k]];
        throw new Exception('No option');
    });
    check260($reply['answer']==="You can apply online.\n".$apply,'selected direct application');
    render280('apply',$reply);
    $actions=$run(['answer'=>'See our site.','links'=>[$pid],'action'=>'book']);
    check260(str_contains($actions['answer'],$a) && $actions['action']==='book','ordinary page and booking coexist');
    render280('site',$actions);
    check260($run(static function($input)use($pid,$lid){
        return $input['stage']==='choose_pages'?['read'=>[$pid]]:['answer'=>'Apply here.','links'=>[$lid],'sources'=>['W1']];
    })['answer']==="Apply here.\n".$apply,'link after reading full page');
    check260($run(['answer'=>'Contact us.','action'=>'human'])['action']==='human','contact preserved');
    check260(!str_contains($run(['answer'=>"Check $faq or $malicious or {$apply}other."])['answer'],'https:'),'no approval from model text, lookalikes or path extensions');
    save280('edit',$apply,'Start here');
    check260(ccat280_active($bot)[$apply]==='Start here','override applied');
    save280('revoke',$apply);
    sync280($bot,$a);
    check260(!isset(ccat280_active($bot)[$apply]) && isset(ccat280_active($bot)[$vendor]),'revoke exact destination, resync');
    check260(!str_contains($run(['answer'=>'See details.','links'=>[$lid]],$p)['answer'],$apply),'stale selection denied');
    render280('revoked',$reply);
    check260(!ccat280_change($bot,'add',$malicious,'Imposter') && !ccat280_change($bot,'add',$apply,'Cannot bypass'),'reject deceptive and revoked additions');
    save280('add',$manual,'Trusted Partner');
    check260(ccat280_active($bot)[$manual]==='Trusted Partner','manual link with exact query and fragment');
    echo "LINK SETUP PASSED\n";exit;
}
sync280($bot,$a);
check260(ccat280_catalog($bot)[$apply]['status']==='Revoked' && !isset(ccat280_active($bot)[$apply]),'revoked after fresh WordPress boot and resync');
check260(ccat280_active($bot)[$manual]==='Trusted Partner','manual survives without page source');
save280('restore',$apply);
check260(ccat280_active($bot)[$apply]==='Start here','label survives resync');
save280('portal',$apply,'Customer Portal');
check260((bool)ccat281_portal($bot),'automatic link selectable as portal');
save280('disable','');
check260(!ccat281_portal($bot),'automatic pause disables portal');
check260(!isset(ccat280_active($bot)[$apply]) && isset(ccat280_active($bot)[$manual]),'automatic pause separate from manual');
save280('enable','');
$bodies[$b]=$html($anchor);sync280($bot,$b);
check260(count(ccat280_catalog($bot)[$apply]['refs'])===2,'both referrers retained');
$bodies[$a]=$html('');sync280($bot,$a);
check260(isset(ccat280_active($bot)[$apply]) && !isset(ccat280_active($bot)[$vendor]),'last eligible link required per URL');
update_post_meta($bot,'_ccat_pages',[$a]);
check260(!isset(ccat280_active($bot)[$apply]),'Markdown-only source not approved');
sync280($bot,$b);
update_post_meta($bot,'_ccat_pages',[$a,$b]);
check260(!isset(ccat280_active($bot)[$apply]),'no discovery on Markdown-only sync');
sync280($bot,$b);
check260(isset(ccat280_active($bot)[$apply]),'approved source restored on sync');
$bodies[$b]=$html('No link. '.$apply.' <a href="'.$malicious.'">Imposter</a><a href="'.$manual.'">Partner</a><div hidden>'.$anchor.'</div><div id="comments">'.$anchor.'</div>');
do_action('ccat_sync_source',$bot,$b);
check260(!ccat281_portal($bot),'loss of last referrer disables automatic portal');
save280('portal','');
check260(!isset(ccat280_catalog($bot)[$apply]),'automatic label override drops with final clickable reference on scheduled sync');
check260(!isset(ccat280_catalog($bot)[$malicious]),'lookalike not discovered');
$bodies[$b]=$html($anchor);
sync280($bot,$b);
$revoke=true;
$p=$prepare();
check260(!str_contains($run(['answer'=>'Use the application.','links'=>[array_search($apply,$p['outbound'],true)]],$p)['answer'],$apply),'revocation during provider call wins');
$revoke=false;
save280('restore',$apply);
wp_update_post(['ID'=>$ids['about'],'post_status'=>'private']);
check260(!isset(ccat280_active($bot)[$apply]),'private post loses eligibility immediately');
foreach([$malicious,"https://not$host/", "https://$host/","http://apply.$host/","https://bad.example@apply.$host/",
    "https://apply.$host:8080/",$apply.'?token=private',$apply.'../other',$apply.'%2e%2e/','javascript:void(0)','https://192.0.2.1/'] as $i=>$bad)
    check260(!ccat280_url($bad),'reject ineligible URL '.$i);
check260(ccat280_url("https://first.second.$host/Path/?part=1#here")==="https://first.second.$host/Path/?part=1#here",'exact path, query and fragment');
save280('revoke',$manual);
check260(!isset(ccat280_active($bot)[$manual]),'manual revoke');
check260(!in_array($apply,$network,true) && !in_array($manual,$network,true) && !in_array($vendor,$network,true),'no destination fetch on sync or answer');
check260(ccat_action_routes($c)===$routes,'booking and contact unchanged');
echo "LINK RELOAD PASSED\n";
