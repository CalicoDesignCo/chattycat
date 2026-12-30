<?php
// Disposable WordPress only. Reuse the two synced pages and mock provider.
define('CCAT287_SCENARIO',true);
require __DIR__.'/links280.php';
$urls=[
    'google'=>['https://g.page/r/CZcasE_Dash-AB/review','Leave a Google review','reviews'],
    'yelp'=>['https://www.yelp.com/biz/example-cafe-chicago','Find us on Yelp','reviews'],
    'social'=>['https://www.instagram.com/example-cafe/','Instagram','social_media'],
    'reserve'=>['https://tables.partner.test/reserve?venue=123&city=CHI','Book a table','reservations'],
    'gifts'=>['https://store.partner.test/shop/#cards','Get a gift card','gift_cards'],
    'order'=>['https://shop.partner.test/menu/','Order for pickup','online_ordering'],
    'login'=>['https://accounts.partner.test/Login#','Client sign in','portal'],
    'general'=>['https://partner.test/info','More information','general']
];
$google=$urls['google'][0];$login=$urls['login'][0];$yelp=$urls['yelp'][0];
$types=['general'=>'General','portal'=>'Customer Portal','reviews'=>'Reviews','social_media'=>'Social Media','reservations'=>'Reservations','gift_cards'=>'Gift Cards','online_ordering'=>'Online Ordering'];
check260(ccat287_link_types()===$types,'seven link types');
if($step==='setup'){
    sync280($bot,$a);sync280($bot,$b);
    check260(ccat280_catalog($bot)[$apply]['type']==='general','default discovered link');
    save280('edit',$apply,'Event tickets','general');
    save280('edit',$vendor,'Pickup','online_ordering');
    foreach($urls as [$url,$label,$type])save280('add',$url,$label,$type);
    save280('portal',$login,'My portal');
    save280('edit',$login,'Client sign in','portal');
    save280('edit',$google,'Leave a Google review');
    $rules=ccat280_policy($bot);
    check260(!ccat280_change($bot,'edit',$google,'Other','bad') && !ccat280_change($bot,'edit',$yelp,'Other',[]) && ccat280_policy($bot)===$rules,'invalid categories rejected atomically');
    check260(!ccat280_change($bot,'add','https://second.partner.test/','Other','portal') && !ccat280_change($bot,'add',$login,'Other','general') && ccat280_policy($bot)===$rules,'duplicate add or another portal cannot replace sign-in');
    check260(!ccat280_change($bot,'add','https://shop.partner.test/?token=unsafe','Offer','reviews'),'type never bypasses URL checks');
    echo "LINK TYPES SETUP PASSED\n";exit;
}
sync280($bot,$a);
$rows=ccat280_catalog($bot);
foreach($urls as [$url,$label,$type])check260($rows[$url]['type']===$type && $rows[$url]['label']===$label && $rows[$url]['status']==='Manual','saved '.$type.' and label');
check260($rows[$vendor]['type']==='online_ordering' && $rows[$vendor]['status']==='Automatic','automatic approval after category edit and sync');
check260(ccat281_portal($bot)===['customer_portal'=>['href'=>$login,'label'=>'My portal']],'custom portal label retained');
$_GET=['view'=>'links'];ob_start();ccat_library_page();$admin=ob_get_clean();
file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/links-admin.html',$admin);
check260(substr_count($admin,'name="link_type"')===count($rows)+1,'manual form and every destination have type selectors');
$questions=[
    'both'=>['How can I leave a review?','reviews',['google','yelp']],
    'google'=>['Review on Google?','reviews',['google']],
    'yelp'=>['Where are you on Yelp?','reviews',['yelp']],
    'social'=>['What is your Instagram?','social_media',['social']],
    'reserve'=>['Can I reserve a table?','reservations',['reserve']],
    'gifts'=>['Do you have a gift card link?','gift_cards',['gifts']],
    'order'=>['Online pickup link?','online_ordering',['order']],
    'general'=>['More info?','general',['general']]
];
$expected=[];
foreach($questions as $test=>[$q,$type,$names]){
    $p=ccat21_prepare($bot,$q,$a,[],'',$c);
    $targets=array_map(static fn($name)=>$urls[$name][0],$names);
    check260(!str_contains(wp_json_encode($p['input']),$login) && isset($p['input']['available_actions']['portal']),'portal remains an action');
    $answer=static function($input)use($targets,$type,$types){
        $links=[];
        foreach($input['approved_links'] as $id=>$link){
            if(in_array($link['url'],$targets,true) && ($link['type']??'')===$types[$type])$links[]=$id;
        }
        if(count($links)!==count($targets))throw new Exception('Model missing typed link');
        return ['answer'=>'Here you go.','links'=>$links];
    };
    $res=ccat18_check_reply(ccat21_answer($p,$c,'synthetic'),$q,$c);
    check260(explode("\n",$res['answer'])===array_merge(['Here you go.'],$targets),'typed reply '.$test);
    render280($test,$res);
    $expected[$test]=array_map(static fn($name)=>array_slice($urls[$name],0,2),$names);
}
file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/cases.json',wp_json_encode($expected));
save280('revoke',$google);
save280('edit',$google,'Google review','reviews');
sync280($bot,$a);
$rev=ccat21_prepare($bot,'Review links?',$a,[],'',$c);
check260(!in_array($google,$rev['outbound'],true) && in_array($yelp,$rev['outbound'],true),'revoke, type edit and resync without losing other review links');
save280('restore',$google);
check260(ccat280_catalog($bot)[$google]['type']==='reviews' && isset(ccat280_active($bot)[$google]),'restore typed link');
save280('edit',$login,'Client sign in','general');
check260(!ccat281_portal($bot) && ccat280_catalog($bot)[$login]['type']==='general','explicit retype clears portal');
save280('edit',$login,'Client sign in','portal');
check260(ccat281_portal($bot)['customer_portal']['href']===$login,'assign portal by editing');
save280('portal',$vendor,'Partner portal');
check260(ccat280_catalog($bot)[$login]['type']==='general' && ccat280_catalog($bot)[$vendor]['type']==='portal','single portal when switching panel');
save280('disable','');
check260(!isset(ccat280_active($bot)[$vendor]) && !ccat281_portal($bot) && !ccat280_change($bot,'edit',$apply,'New','portal'),'category cannot override disabled automatic approval');
save280('enable','');
$bodies[$a]=$html('No links');sync280($bot,$a);
check260(!isset(ccat280_catalog($bot)[$vendor]) && !ccat281_portal($bot),'no lingering approval after last reference disappears');
check260(ccat_action_routes($c)===$routes,'booking and contact routes preserved');
foreach($urls as [$url])check260(!in_array($url,$network,true) && !in_array($url,ccat_pages($bot),true),'no page fetch or indexing');
echo "LINK TYPES RELOAD PASSED\n";
