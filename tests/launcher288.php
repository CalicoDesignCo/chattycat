<?php
// Only disposable WordPress sites. No page fetches, provider calls or outgoing messages.
define('CCAT261_SCENARIO',true);
require __DIR__.'/post-types260.php';
$fields=['dashboard'=>1,'preview'=>1,'model'=>'gpt-4o-mini','provider'=>'link'];
$sizes=['launch_icon_desktop'=>72,'launch_icon_mobile'=>44,'launch_text_desktop'=>64,'launch_text_mobile'=>46];
if($step==='setup'){
    $d=ccat_design(ccat_site_config());
    foreach(['launch_icon_desktop'=>58,'launch_icon_mobile'=>58,'launch_text_desktop'=>50,'launch_text_mobile'=>50,'launch_effect'=>'bounce','launch_interval'=>5] as $k=>$v)
        check260($d[$k]===$v,'default '.$k);
    foreach(['launch_effect'=>['fake',['wiggle']],'launch_interval'=>['0','4','301','none',[]],'launch_icon_desktop'=>['0','43','97','4.5',[]],'launch_text_mobile'=>['30',121]] as $name=>$bad){
        foreach($bad as $v)check260(is_wp_error(ccat_save_settings(['design'=>[$name=>$v]]+$fields)),'reject invalid '.$name);
    }
    foreach(ccat_launcher_effects() as $fx=>$name){
        $t=$sizes+['launch_effect'=>$fx,'launch_interval'=>5];
        check260(ccat_save_settings(['design'=>$t]+$fields)===true && ccat_design(ccat_site_config())['launch_effect']===$fx,'save '.$fx);
    }
    check260(ccat_save_settings(['design'=>['position'=>'top-left']]+$fields)===true,'partial update');
    echo "LAUNCHER SETUP PASSED\n";exit;
}
$c=ccat_site_config();$d=ccat_design($c);
foreach($sizes+['launch_effect'=>'shine','launch_interval'=>5,'position'=>'top-left'] as $k=>$v)check260($d[$k]===$v,'persist '.$k);
check260(str_contains(ccat_skin($c),'--cc-launch-icon-mobile:44px;') && str_contains(ccat_skin($c),'--cc-launch-text-desktop:64px;'),'CSS properties');
ob_start();ccat_settings_page();$admin=ob_get_clean();
file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/settings.html',$admin);
foreach(array_keys($sizes+['launch_effect'=>1,'launch_interval'=>1]) as $k)check260(substr_count($admin,'name="design['.$k.']"')===1,'one input for '.$k);
function fixture288($name,$cfg){
    $config=$cfg;$avatar=$link='';$native=false;$url='https://studio.test/?chattycat=123';
    ob_start();require WP_PLUGIN_DIR.'/chattycat/launcher.php';$markup=ob_get_clean();
    check260(str_contains($markup,'data-action="toggle"') && str_contains($markup,'aria-controls="ccat-panel"'),'launcher '.$name);
    file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/'.$name.'.html',$markup);
}
$c['greeting']='';
$c['design']['position']='bottom-right';
fixture288('icon',$c);
$text=$c;$text['text_launcher']=1;$text['words']['launch']='Chat now';
fixture288('text',$text);
$old=$c;$old['design']=[];
fixture288('default',$old);
$old['text_launcher']=1;
fixture288('default-text',$old);
$c['design']['icon_radius']=7;$c['design']['launch_icon_mobile']=96;
fixture288('custom',$c);
$text['words']['launch']='This is a longer translated button for testing the floating chat';
fixture288('long',$text);
echo "LAUNCHER RELOAD PASSED\n";
