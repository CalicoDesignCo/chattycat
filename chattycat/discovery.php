<?php
defined('ABSPATH') || exit;

// Keep the two opt-outs independent. Use stable post IDs when permalinks change.
function ccat16_key($url,$id=0) {return $id?'post:'.(int)$id:'url:'.untrailingslashit($url);}
function ccat16_url_ok($url) {
    if(!ccat_valid_source($url,ccat_origin()) || wp_parse_url($url,PHP_URL_QUERY)!==null || ccat_sensitive($url,false))return false;
    $path=rawurldecode(wp_parse_url($url,PHP_URL_PATH)?:'/');
    return !preg_match('~(?:^|/)(?:\.{1,2}|wp-(?:admin|json|content|includes|login\.php)|xmlrpc\.php|admin|account|my-account|login|logout|sign-in|sign-out|checkout|cart|preview|dashboard|members-only|password-reset|reset-password|feed|author|private|customer-portal|orders?|profile|thank-you|llms\.txt)(?:/|$)|[\\\\?#%]~i',$path);
}
function ccat16_post_ok($pid,$url) {
    if(!ccat16_url_ok($url))return false;
    if(!$pid)return true;
    $type=get_post_type_object(get_post_type($pid));
    return $type && $type->public && !ccat_excluded_type($type) && ccat_visible_post($pid,$url)
        && get_post_meta($pid,'_yoast_wpseo_meta-robots-noindex',true)!=='1';
}
function ccat16_policy() {
    return (array)get_option('ccat16_policy',[])+['bot'=>[],'excluded_types'=>[],'branches'=>[],'md'=>[],'auto'=>false,
        'extras'=>[],'urls_off'=>false,'archives_on'=>false,'quarantine'=>[]];
}
// Only unlinked URLs reach this check. A real post wins over a matching
// taxonomy URL. Never guess from a path prefix.
function ccat262_archives($urls) {
    if(!$urls)return [];
    $feeds=array_fill_keys(array_map('untrailingslashit',get_option('ccat_discovery',[])['archives']??[]),true);
    $archives=$lookup=$slugs=[];
    foreach($urls as $url){
        $key=untrailingslashit($url);
        if(isset($feeds[$key])){$archives[$url]=true;continue;}
        // Flat sitemaps and pre-upgrade snapshots have no feed information.
        $slug=sanitize_title(rawurldecode(basename((string)wp_parse_url($key,PHP_URL_PATH))));
        if($slug!==''){$slugs[$slug]=true;$lookup[$key][]=$url;}
    }
    $taxonomies=array_values(get_taxonomies(['public'=>true]));
    if(!$taxonomies)return $archives;
    foreach(array_chunk(array_keys($slugs),200) as $batch){
        $terms=get_terms(['taxonomy'=>$taxonomies,'hide_empty'=>false,'slug'=>$batch,'update_term_meta_cache'=>false]);
        if(is_wp_error($terms))continue;
        foreach($terms as $term){
            $link=get_term_link($term);
            if(!is_wp_error($link))foreach($lookup[untrailingslashit($link)]??[] as $url)$archives[$url]=true;
        }
    }
    return $archives;
}
function ccat262_urls_off($policy){
    return $policy['urls_off'] || isset($policy['quarantine']['@urls']);
}
// Prune only previously selected chat URLs on upgrade. Do not run a full
// discovery, issue HTTP requests or expand a manual installation's selection.
function ccat262_upgrade(){
    $id=ccat_bot_id();
    if(!$id || get_post_meta($id,'_ccat262_checked',true) || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return;
    $pages=(array)get_post_meta($id,'_ccat_pages',true);
    $linked=(array)get_post_meta($id,'_ccat_page_ids',true);
    $extra=array_filter(array_diff(array_filter($pages),array_keys($linked)),static fn($url)=>!url_to_postid($url));
    $drop=ccat16_policy()['archives_on']?[]:ccat262_archives($extra);
    if($drop && !update_post_meta($id,'_ccat_pages',wp_slash(array_values(array_diff($pages,array_keys($drop))))))return;
    update_post_meta($id,'_ccat262_checked',1);
}
add_action('wp_loaded','ccat262_upgrade',30);
// A type is a reversible chat-only override. Never fold it into the individual
// post rules or the public eligibility checks shared with Markdown.
function ccat16_type_excluded($pid,$policy) {
    if(!$pid || (!$policy['excluded_types'] && !$policy['quarantine']))return false;
    $type=get_post_type($pid);
    return isset($policy['excluded_types'][$type]) || isset($policy['quarantine'][$type]);
}
// Follow WordPress relationships, even when a parent is missing from the public
// catalog. A permalink prefix alone is never evidence of a parent relationship.
function ccat261_branch($pid,$policy) {
    if(!$pid || empty($policy['branches']))return 0;
    if(isset($policy['branches'][$pid]))return (int)$pid;
    foreach(get_post_ancestors($pid) as $ancestor)
        if(isset($policy['branches'][$ancestor]))return (int)$ancestor;
    return 0;
}
function ccat261_paused($pid,$policy) {
    return ccat16_type_excluded($pid,$policy) || ccat261_branch($pid,$policy);
}
function ccat16_marked($url,$pid,$policy=null) {
    $policy??=ccat16_policy();
    $key=ccat16_key($url,$pid);
    if(isset($policy['md'][$key]))return (bool)$policy['md'][$key];
    return $policy['auto'] || ($pid && in_array((int)$pid,get_option('ccat_visibility',[])['approved']??[],true));
}
function ccat16_all($id) {
    return array_unique(array_merge(ccat_pages($id),array_keys((array)get_option('ccat16_sources',[]))));
}
function ccat16_wanted($id,$url) {
    return $id===ccat_bot_id() && get_post_meta($id,'_ccat_origin',true)===ccat_origin()
        && (isset(get_option('ccat16_sources',[])[$url]) || in_array($url,ccat_pages($id),true));
}
function ccat16_boot() {
    $id=ccat_bot_id();
    if(!$id || get_option('ccat16_policy',false)!==false || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return;
    $o=get_option('ccat_visibility',[]);
    $policy=ccat16_policy();
    // Never widen an existing publication without an administrator opting in.
    $policy['auto']=empty($o['pages']) && empty($o['index']) && empty($o['approved']);
    $old=ccat_pages($id);
    $linked=(array)get_post_meta($id,'_ccat_page_ids',true);
    if(metadata_exists('post',$id,'_ccat_page_ids') || $old){
        foreach(ccat_public_catalog() as $g)foreach($g['items'] as $pid=>$row){
            if(!in_array($row['url'],$old,true) && !in_array($pid,$linked))$policy['bot'][ccat16_key($row['url'],$pid)]=true;
        }
    }
    $policy['extras']=array_values(array_diff($old,array_keys($linked)));
    foreach((array)get_post_meta($id,'_ccat_removed_extras',true) as $url)if($url)$policy['bot'][ccat16_key($url)]=true;
    add_option('ccat16_policy',$policy,'',false);
    if(ccat_site_config()['sync']!=='manual' && !wp_next_scheduled('ccat16_scan'))wp_schedule_single_event(time()+30,'ccat16_scan');
}
add_action('init','ccat16_boot',25);
function ccat16_forget($id,$url,$keepMenu=false) {
    if(!$keepMenu)delete_post_meta($id,ccat20_image_key($url));
    delete_post_meta($id,ccat_source_key($url));
    wp_clear_scheduled_hook('ccat_sync_source',[$id,$url]);
    wp_clear_scheduled_hook('ccat181_retry',[$id,$url]);
}
function ccat16_schedule($id,$urls) {
    $when=time();
    foreach($urls as $url){
        if(!wp_next_scheduled('ccat_sync_source',[$id,$url]))wp_schedule_single_event($when,'ccat_sync_source',[$id,$url]);
        $when+=3;
    }
}
function ccat16_scan($full=true,$schedule=true){
    $id=ccat_bot_id();
    if(!$id || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return [];
    ccat16_boot();
    ccat18_sweep();
    if($full)ccat_visibility_scan(get_option('ccat_visibility',[]));
    $policy=ccat16_policy();
    $prior=(array)get_option('ccat16_sources',[]);
    $old=$prior+(array)get_post_meta($id,'_ccat_page_ids',true)+array_fill_keys(ccat_pages($id),0);
    $known=[];$blocked=[];$seen=[];$permalinks=[];
    $catalog=ccat_public_catalog();
    foreach(ccat18_managed() as $type)ccat18_prime(array_keys($catalog[$type]['items']??[]));
    foreach($catalog as $g)foreach($g['items'] as $pid=>$item){
        $url=$item['url'];$seen[untrailingslashit($url)]=true;$permalinks[$pid]=$url;
        if(ccat18_reason($pid))continue;
        if(ccat16_post_ok($pid,$url))$known[$url]=(int)$pid;
        else $blocked[$url]='Restricted page, address or indexing setting';
    }
    // Renaming or moving a parent changes descendant URLs without a save_post
    // on each child. Do not later re-import those URLs as unlinked sitemap pages.
    $moved=[];
    foreach($old as $url=>$pid){
        if($pid && isset($permalinks[$pid]) && $permalinks[$pid]!==$url && !isset($seen[untrailingslashit($url)]))
            $moved[$url]=true;
    }
    if($moved){
        $policy=ccat16_policy();
        $policy['retired']=$moved+($policy['retired']??[]);
        update_option('ccat16_policy',$policy,false);
    }
    $discovery=get_option('ccat_discovery',[]);
    $extras=array_merge($policy['extras'],$discovery['urls']??[]);
    if(!empty($discovery['partial']) || empty($discovery['sitemap']))$extras=array_merge($extras,array_keys(array_filter($prior,static fn($v)=>!$v)));
    foreach(array_unique($extras) as $url){
        if(!is_string($url) || isset($seen[untrailingslashit($url)]) || !ccat16_url_ok($url))continue;
        // A sitemap may be stale or include an old slug. It cannot revive a removed post.
        if(!empty($old[$url]) || isset($policy['retired'][$url]))continue;
        $pid=url_to_postid($url);
        if($pid && !ccat16_post_ok($pid,$url)){$blocked[$url]='Unavailable WordPress page';continue;}
        $known[$url]=(int)$pid;$seen[untrailingslashit($url)]=true;
    }
    $archives=$policy['archives_on']?[]:ccat262_archives(array_keys(array_filter($known,static fn($pid)=>!$pid)));
    $chat=[];$all=[];$fresh=[];$changed=[];$steady=[];$excluded=0;$paused=[];
    foreach($known as $url=>$pid){
        $selected=!isset($policy['bot'][ccat16_key($url,$pid)]);
        $disabled=$pid?ccat261_paused($pid,$policy):(ccat262_urls_off($policy) || isset($archives[$url]));
        if($selected && !$disabled)$chat[$url]=$pid;
        else{
            $excluded++;
            if($selected)$paused[$url]=true;
            else delete_post_meta($id,ccat20_image_key($url));
            if(!ccat16_marked($url,$pid,$policy))continue;
        }
        $all[$url]=$pid;
        $s=get_post_meta($id,ccat_source_key($url),true);
        if(!isset($old[$url]) || empty($s['success']))$fresh[]=$url;
        elseif(!empty($s['error']) || (!isset($s['calendar']) && ccat18_overview($url,$s['title']??'')) || !isset($s['v16']) || ($pid && ($s['revision']??'')!==get_post_field('post_modified_gmt',$pid)))$changed[]=$url;
        else $steady[]=$url;
    }
    $removed=array_diff_key($old,$all);
    update_option('ccat16_sources',$all,false);
    $held=ccat181_held($id);
    if($held){
        $left=array_diff($held,array_keys($all));
        if($held!==$left)update_post_meta($id,'_ccat181_held',wp_slash($left));
    }
    update_option('ccat16_blocked',$blocked,false);
    update_post_meta($id,'_ccat_page_ids',array_filter($all));
    update_post_meta($id,'_ccat_pages',wp_slash(array_keys($chat)));
    foreach($removed as $url=>$pid)ccat16_forget($id,$url,isset($paused[$url]));
    $run=array_merge($fresh,$changed,$full?$steady:[]);
    unset($GLOBALS['ccat18_mentions']);
    $summary=['at'=>time(),'new'=>count($fresh),'updated'=>count($changed),'removed'=>count($removed),'excluded'=>$excluded+count($blocked),'queued'=>count($run)];
    update_option('ccat16_refresh',$summary,false);
    if($schedule)ccat16_schedule($id,$run);
    return $run;
}
add_action('ccat16_scan',function(){
    if(ccat_site_config()['sync']!=='manual')ccat16_scan(false);
});
function ccat16_changed($pid,$post,$deleted=false) {
    if(!$post || $post->post_type==='ccat_local_bot' || wp_is_post_revision($pid) || wp_is_post_autosave($pid))return;
    $type=get_post_type_object($post->post_type);
    if(!$type || !$type->public || ccat_excluded_type($type))return;
    $id=ccat_bot_id();if(!$id || !get_option('ccat16_policy'))return;
    unset($GLOBALS['ccat18_mentions']);
    $policy=ccat16_policy();$url=get_permalink($post);
    // A new post can take over a previously unlinked sitemap URL. Withdraw
    // chat access even in manual mode, before the next discovery pass.
    if(!$deleted && $url && $post->post_status==='publish' && ccat261_paused($pid,$policy)){
        $pages=(array)get_post_meta($id,'_ccat_pages',true);
        $path=untrailingslashit($url);
        $remaining=array_filter($pages,static fn($page)=>untrailingslashit($page)!==$path);
        if($pages!==$remaining)update_post_meta($id,'_ccat_pages',wp_slash(array_values($remaining)));
    }
    $held=ccat181_held($id);
    if(isset($held[$pid]) && ($deleted || !ccat181_keep($pid,$held[$pid])))ccat181_release_hold($id,$pid,true);
    if(!$deleted && $post->post_status==='publish' && !$post->post_password && ccat18_reason($pid)){
        // Defer removal until plugins have finished writing all date fields.
        if(ccat_site_config()['sync']!=='manual' && !wp_next_scheduled('ccat16_scan'))wp_schedule_single_event(time()+15,'ccat16_scan');
        return;
    }
    $prior=(array)get_post_meta($id,'_ccat_page_ids',true);
    $eligible=!$deleted && $url && ccat16_post_ok($pid,$url);
    foreach($prior as $old=>$linked)if((int)$linked===$pid){
        if(!$eligible || $old!==$url){
            $policy['retired'][$old]=true;
            ccat16_forget($id,$old);
            $all=get_option('ccat16_sources',[]);unset($all[$old]);update_option('ccat16_sources',$all,false);
            unset($prior[$old]);update_post_meta($id,'_ccat_page_ids',$prior);
            update_post_meta($id,'_ccat_pages',wp_slash(array_values(array_diff(ccat_pages($id),[$old]))));
        }else{
            // Even two edits in the same second must trigger a refresh.
            $s=get_post_meta($id,ccat_source_key($url),true);
            if(is_array($s)){$s['revision']='';update_post_meta($id,ccat_source_key($url),wp_slash($s));}
            if(ccat_site_config()['sync']!=='manual' && ccat16_wanted($id,$url) && !wp_next_scheduled('ccat_sync_source',[$id,$url]))
                wp_schedule_single_event(time()+5,'ccat_sync_source',[$id,$url]);
        }
    }
    if(!$eligible && $url)$policy['retired'][$url]=true;
    if($eligible)unset($policy['retired'][$url]);
    update_option('ccat16_policy',$policy,false);
    if($eligible && ccat_site_config()['sync']!=='manual' && !wp_next_scheduled('ccat16_scan'))wp_schedule_single_event(time()+10,'ccat16_scan');
}
add_action('save_post','ccat16_changed',99,2);
add_action('before_delete_post',static function($pid,$post){ccat16_changed($pid,$post,true);},10,2);
add_action('deleted_post',static function($pid){
    $policy=ccat16_policy();
    if(!isset($policy['branches'][$pid]))return;
    unset($policy['branches'][$pid]);
    update_option('ccat16_policy',$policy,false);
});
add_action('updated_post_meta',static function($meta,$pid,$key){
    if(in_array($key,['_yoast_wpseo_meta-robots-noindex','_elementor_data'],true))ccat16_changed($pid,get_post($pid));
},10,3);
register_deactivation_hook(__DIR__.'/chattycat.php',static function(){wp_clear_scheduled_hook('ccat16_scan');});
add_action('wp_ajax_ccat16_discover',function(){
    ccat_verify_admin();
    wp_send_json_success(ccat16_scan(true,false));
});
