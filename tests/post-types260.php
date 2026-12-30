<?php
// Offline only. Run seed against 2.5.3 and the remaining steps against 2.6.0
// on the same disposable SQLite site. Every step boots a fresh WP request.
require __DIR__.'/disposable-wp.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
set_exception_handler(static function($e){echo 'FAIL '.$e->getMessage().' at '.$e->getFile().':'.$e->getLine()."\n";exit(1);});
function check260($ok,$what){if(!$ok)throw new Exception($what);echo "PASS $what\n";}
function register260(){
    register_post_type('press_news',['public'=>true,'label'=>'News','rewrite'=>['slug'=>'stories']]);
    register_post_type('empty_group',['public'=>true,'label'=>'Bulletins']);
    register_post_type('events',['public'=>true,'label'=>'Events']);
}
global $wp_rewrite;
$wp_rewrite->set_permalink_structure('/%postname%/');
register260();
flush_rewrite_rules(false);
if(in_array($step,['seed','setup','legacy','prior'],true)){
    check260(activate_plugin('chattycat/chattycat.php')===null,'original plugin activated');
    do_action('init');
    update_option('blog_public',1);
    update_option('ccat_local_config',['sync'=>'daily','preview'=>true,'enabled'=>false]);
    update_option('ccat_visibility',['pages'=>true,'index'=>false]);
}
$bot=ccat_bot_id();
check260($bot && CCAT_PLUGIN_VERSION===match($step){'seed'=>'2.5.3','legacy'=>'2.6.0','prior'=>'2.6.1',default=>'2.8.9'},'plugin version '.CCAT_PLUGIN_VERSION.' on WordPress '.$GLOBALS['wp_version']);
$ids=get_option('fixture260',[]);
function post260($slug,$type='press_news',$days=null,$parent=0){
    global $ids;
    $title=ucwords(str_replace('-',' ',$slug));
    $content=$title.' welcomes the neighborhood to enjoy a free garden tour. Please meet the guides in the central courtyard near the fountain.';
    $pid=wp_insert_post(['post_type'=>$type,'post_name'=>$slug,'post_title'=>$title,'post_status'=>'publish','post_content'=>$content,'post_parent'=>$parent,
        'meta_input'=>$days===null?[]:['event_date'=>gmdate('Ymd',time()+DAY_IN_SECONDS*$days)]],true);
    if(is_wp_error($pid))throw new Exception($pid->get_error_message());
    $ids[$slug]=$pid;update_option('fixture260',$ids);
    return get_permalink($pid);
}
function url260($slug){global $ids;return get_permalink($ids[$slug]);}
// Build the sitemap and HTML from the actual published posts in this database.
$http=[];
add_filter('pre_http_request',static function($pre,$args,$url)use(&$http,&$ids){
    if($pre!==false)return $pre;
    $http[]=$url;
    $headers=['content-type'=>'text/html'];$body='';$code=200;
    if($url===home_url('/robots.txt'))$body='Sitemap: '.home_url('/sitemap.xml');
    elseif($url===home_url('/sitemap.xml')){
        $body='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach($ids as $pid)if(get_post_status($pid)==='publish')$body.='<url><loc>'.esc_xml(get_permalink($pid)).'</loc></url>';
        $body.='<url><loc>'.home_url('/external-listing/').'</loc></url>';
        if(!isset($ids['special-edition']))$body.='<url><loc>'.home_url('/stories/special-edition/').'</loc></url>';
        $body.='</urlset>';
    }elseif(str_contains($url,'llms.txt'))$code=404;
    elseif(!str_starts_with($url,home_url('/')))throw new Exception('Unexpected external HTTP request');
    else{
        $pid=url_to_postid($url);
        $title=$pid?get_the_title($pid):'Other public destination';
        $text=$pid?get_post_field('post_content',$pid,'raw'):'This independent website listing provides more information about our neighborhood programs.';
        $body='<html><head><title>'.esc_html($title).'</title></head><body><main><h1>'.esc_html($title).'</h1><p>'.esc_html($text).'</p></main></body></html>';
    }
    return ['response'=>['code'=>$code,'message'=>'fixture'],'headers'=>$headers,'cookies'=>[],'body'=>$body];
},10,3);
class Redirect260 extends Exception{}
add_filter('wp_redirect',static function($url){throw new Redirect260($url);});
function save260($changes=[],$all=false,$clear=null,$omit=null,$branches=[]){
    global $bot;
    $policy=ccat16_policy();$selected=[];$md=[];
    foreach(ccat_public_catalog() as $type=>$g)foreach($g['items'] as $pid=>$row){
        $u=$row['url'];if($u===$omit)continue;
        $md[$u]=ccat16_marked($u,$pid,$policy);
        if($type!==$clear && ($all || !isset($policy['bot'][ccat16_key($u,$pid)])))$selected[]=$u;
    }
    $extras=array_keys(array_filter(get_option('ccat16_sources',[]),static fn($id)=>!$id));
    $_POST=$_REQUEST=wp_slash(['_wpnonce'=>wp_create_nonce('ccat_library'),'selection'=>wp_json_encode($selected),
        'extra_choices'=>wp_json_encode($extras),'md_selection'=>wp_json_encode($md),'type_changes'=>wp_json_encode($changes),
        'sync'=>'daily','sync_time'=>'03:22','faq'=>'','branch_changes'=>wp_json_encode($branches)]);
    try{do_action('admin_post_ccat_library');}
    catch(Redirect260 $e){if(str_contains($e->getMessage(),'ccat-knowledge&saved=1'))return;throw $e;}
    throw new Exception('Missing library save');
}
class Ajax260 extends Exception{}
function ajax260($action,$data=[]){
    $_POST=$_REQUEST=wp_slash($data+['nonce'=>wp_create_nonce('ccat_panel')]);
    $handler=static fn()=>static function(){throw new Ajax260;};
    add_filter('wp_doing_ajax','__return_true');add_filter('wp_die_ajax_handler',$handler);
    ob_start();
    try{do_action('wp_ajax_'.$action);}
    catch(Ajax260 $e){$result=json_decode(ob_get_clean(),true);}
    finally{remove_filter('wp_doing_ajax','__return_true');remove_filter('wp_die_ajax_handler',$handler);}
    if(empty($result['success']))throw new Exception('AJAX failed '.$action);
    return $result['data'];
}
function manual260(){
    $urls=ajax260('ccat16_discover');
    foreach($urls as $url){
        $out=ajax260('ccat_sync_page',['url'=>$url,'detail'=>1]);
        if(empty($out['ok']))throw new Exception('Sync failed '.$url.' '.$out['message']);
    }
    return $urls;
}
function drain260(){
    global $bot;
    $called=[];
    foreach(_get_cron_array() as $ts=>$hooks)foreach($hooks['ccat_sync_source']??[] as $job){
        $args=$job['args'];
        wp_unschedule_event($ts,'ccat_sync_source',$args);
        do_action('ccat_sync_source',...$args);
        $called[]=$args[1];
    }
    return $called;
}
function render260($state){
    ob_start();ccat_library_page();$html=ob_get_clean();
    file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/'.$state.'.html',$html);
    check260(str_contains($html,'data-exclude-type value="press_news"') && str_contains($html,'data-exclude-type value="empty_group"'),'News and empty Bulletins have controls');
}
function sources260($expected,$where){
    global $bot,$ids;
    $pages=ccat_pages($bot);$raw=get_post_meta($bot,'_ccat_pages',true);
    $search=array_column(ccat_library_index($bot,'garden tour'),'url');
    $directory=ccat230_directory($bot,'garden tour',[])[0];
    $matches=ccat12_find($bot,'garden tour','')['pages'];
    [$states]=ccat12_inventory($bot);
    $export=ccat_private_export($bot);
    foreach($ids as $slug=>$pid){
        $u=get_permalink($pid);$on=in_array($slug,$expected,true);
        $path=wp_parse_url($u,PHP_URL_PATH);
        if(!$on && isset($matches[$u]))throw new Exception("$where · $slug appeared in ranked search");
        foreach(['chat list'=>$pages,'stored list'=>$raw,'search'=>$search,'AI directory'=>$directory,'current page'=>[ccat_current_page($bot,$path)]] as $which=>$urls)
            if(in_array($u,$urls,true)!==$on)throw new Exception("$where · $slug · $which");
        if(in_array('Searchable',$states[$u]['tags'],true)!==$on || ccat19_current_source($bot,$u)!==$on || str_contains($export,$u)!==$on)
            throw new Exception("$where · $slug · searchable status, follow-up or export");
    }
    check260(true,$where.' · search, saved list, AI directory, current page, follow-up, export and coverage agree');
}
if(defined('CCAT261_SCENARIO'))return;
if($step==='seed'){
    post260('spring-edition');post260('daily-edition');post260('editorial-note');
    post260('garden-guide','page');post260('spring-market','events',10);post260('past-market','events',-12);
    unset($GLOBALS['ccat18_events']);
    check260(url_to_postid(url260('spring-edition'))===$ids['spring-edition'],'News permalink resolves to the custom post ID');
    $p=ccat16_policy();$p['auto']=true;
    $p['bot']['post:'.$ids['editorial-note']]=true;
    $p['md']['post:'.$ids['daily-edition']]=false;
    update_option('ccat16_policy',$p,false);
    manual260();
    sources260(['spring-edition','daily-edition','garden-guide','spring-market'],'2.5.3 baseline');
    check260(!isset(ccat16_policy()['excluded_types']),'old policy has no type settings');
    update_option('initial260',['policy'=>ccat16_policy(),'visibility'=>get_option('ccat_visibility'),'content'=>array_map(static fn($id)=>get_post($id)->post_content,$ids)]);
}elseif($step==='exclude'){
    check260(ccat16_policy()['excluded_types']===[],'upgrade defaults off');
    sources260(['spring-edition','daily-edition','garden-guide','spring-market'],'upgraded with existing posts');
    render260('before');
    save260(['press_news'=>true,'empty_group'=>true,'events'=>true]);
    sources260(['garden-guide'],'immediate after save, before sync');
    check260(!get_post_meta($bot,ccat_source_key(url260('daily-edition')),true),'no shared copy when Markdown is off');
    check260(isset(ccat_public_pages([],true)[$ids['spring-edition']]),'Markdown-only copy remains available');
    render260('excluded');
}elseif($step==='publish'){
    check260(!empty(ccat16_policy()['excluded_types']['press_news']) && !empty(ccat16_policy()['excluded_types']['empty_group']),'slug preferences persist after request boundary');
    wp_clear_scheduled_hook('ccat16_scan');
    $priorUrl=home_url('/stories/special-edition/');
    check260(ccat19_current_source($bot,$priorUrl) && get_option('ccat16_sources')[$priorUrl]===0,'sitemap-only address indexed before a post exists');
    $config=get_option('ccat_local_config');
    update_option('ccat_local_config',['sync'=>'manual']+$config);
    $new=post260('special-edition');
    check260($new===$priorUrl && !in_array($new,get_post_meta($bot,'_ccat_pages',true),true) && !ccat19_current_source($bot,$new),'publish hook removes pre-existing sitemap chat access even in manual mode');
    update_option('ccat_local_config',$config);
    $first=post260('first-bulletin','empty_group');
    check260(wp_next_scheduled('ccat16_scan') && !ccat19_current_source($bot,$new),'publish triggers discovery without adding chat access');
    do_action('ccat16_scan');drain260();
    sources260(['garden-guide'],'publish and queued sync including first Bulletin');
    $run=manual260();
    check260(in_array($new,get_option('ccat_discovery')['urls'],true) && in_array($new,$run,true),'Sync Now discovered the new News URL in the sitemap and synced it for Markdown');
    check260(!in_array(url260('daily-edition'),$run,true) && isset(ccat_public_pages([],true)[$ids['special-edition']]),'Markdown toggle independent of chat');
    sources260(['garden-guide'],'Sync Now AJAX');
    do_action('ccat_schedule_sources');$jobs=drain260();
    check260(in_array($new,$jobs,true) && in_array($first,$jobs,true),'daily sync scheduled and completed Markdown jobs');
    sources260(['garden-guide'],'scheduled sync');
    save260([],true);
    sources260(['garden-guide'],'server-side Select all attempt');
    save260([],false,'press_news');
    sources260(['garden-guide'],'server-side Clear all attempt on paused group');
    check260(in_array(home_url('/external-listing/'),ccat_pages($bot),true),'unrelated sitemap-only page stays available');
    $initial=get_option('initial260');
    check260(ccat16_policy()['bot']===$initial['policy']['bot'] && ccat16_policy()['md']===$initial['policy']['md'] && get_option('ccat_visibility')===$initial['visibility'],'individual choices and Markdown settings unchanged');
    foreach($initial['content'] as $slug=>$text)if(get_post($ids[$slug])->post_content!==$text || get_post_status($ids[$slug])!=='publish')throw new Exception('Changed WordPress content');
    check260(true,'WordPress content and publication statuses preserved');
    render260('after-publish');
}elseif($step==='restore'){
    save260(['press_news'=>false,'events'=>false],false,null,url260('special-edition'));
    check260(wp_next_scheduled('ccat_sync_source',[$bot,url260('daily-edition')]),'restoring a chat-only source queues it without another manual sync');
    drain260();
    $returned=['spring-edition','daily-edition','special-edition','garden-guide','spring-market'];
    sources260($returned,'News and Events enabled from stale form, individually excluded post and expired event stay out');
    check260(ccat16_policy()['excluded_types']===['empty_group'=>true],'only the toggled types re-enabled');
    render260('restored');
    save260([],false,'press_news');
    check260(!isset(ccat16_policy()['excluded_types']['press_news']),'Clear all does not create a type exclusion');
    $late=post260('late-edition');do_action('ccat16_scan');drain260();
    sources260(['late-edition','garden-guide','spring-market'],'Clear all only excludes existing posts');
}else throw new Exception('Unknown test step');
echo "POST TYPE $step PASSED\n";
