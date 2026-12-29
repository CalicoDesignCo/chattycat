<?php
defined('ABSPATH') || exit;
function ccat16_count($action){
    global $wpdb;
    $table=$action==='tests'?ccat16_trials():ccat_table();
    return (int)$wpdb->get_var("SELECT COUNT(*) FROM (SELECT bot,session FROM $table GROUP BY bot,session) AS sessions");
}
function ccat16_warning($action){
    $count=ccat16_count($action);
    $labels=[
        'reset'=>['Reset ChattyCat','Erase the saved API key, settings, knowledge, conversations, private tests, gaps, corrections, reporting data and scheduled work for this site. WordPress content and external documents stay intact. Chat and publishing will be off.'],
        'chats'=>['Delete all conversations',"Delete all $count conversations on this site across all pages and filters, including admin previews, related gaps, activity and pending transcript delivery. Private tests, corrections and settings stay intact."],
        'tests'=>['Delete all private tests',"Delete all $count test conversations across all filters. Visitor conversations and corrections stay intact."],
    ];
    [$label,$warning]=$labels[$action];
    if(!$count && $action!=='reset')return;
    ?>
    <details class="cat-card cc16-danger"><summary><?php echo esc_html($label); ?></summary>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat16_'.$action.'_'.$count); ?>
    <input type="hidden" name="action" value="ccat16_manage"><input type="hidden" name="operation" value="<?php echo esc_attr($action); ?>">
    <input type="hidden" name="count" value="<?php echo $count; ?>">
    <p><?php echo esc_html($warning); ?></p>
    <label class="cat-toggle"><input type="checkbox" name="confirm" value="1" required> I understand this cannot be undone.</label>
    <button type="submit" class="button"><?php echo esc_html($label); ?></button>
    <button type="button" class="button" data-cancel>Cancel</button></form></details>
    <?php
}
function ccat16_sql($sql){
    global $wpdb;
    if($wpdb->query($sql)===false)throw new RuntimeException('Database change failed.');
}
function ccat16_clear($action){
    global $wpdb;
    if(!current_user_can('manage_options'))return false;
    $tables=match($action){
        'chats'=>[ccat_clicks(),ccat_activity(),ccat_receipts(),ccat_table()],
        'tests'=>[ccat16_trials()],
        'reset'=>[ccat_clicks(),ccat_activity(),ccat_receipts(),ccat_table(),ccat16_trials()],
        default=>[]
    };
    if(!$tables)return false;
    foreach($tables as $table)ccat16_sql("DELETE FROM $table");
    if($action==='tests')return true;
    // Clear legacy recovery entries through WordPress to invalidate object caches.
    foreach(['ccat_reply_','ccat13_','ccat_pull_'] as $prefix){
        $keys=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like('_transient_'.$prefix).'%'));
        foreach($keys as $key)delete_transient(substr($key,11));
    }
    update_option('ccat16_epoch',wp_generate_uuid4(),false);
    if($action!=='reset')return true;
    wp_unschedule_hook('ccat181_retry');
    wp_unschedule_hook('ccat20_read_image');
    delete_option('ccat181_recovered');
    delete_option('ccat191_nav_ready');
    $id=ccat_bot_id();
    foreach(['ccat_sync_source','ccat_sync_doc','ccat18_sweep','ccat16_scan','ccat_schedule_sources','ccat_maintenance','ccat_key_expiry','ccat_purge_batch','ccat_local_mail'] as $hook)wp_unschedule_hook($hook);
    if($id && !wp_delete_post($id,true))return false;
    // Other plugins can share a short prefix. Clear only this installation's own keys.
    $names=[
        'ccat_metric_schema','ccat_reason_schema','ccat13_schema','ccat_client_report',
        'ccat_local_config','ccat16_fresh','ccat_local_id','ccat_discovery','ccat16_blocked','ccat_connection_test',
        'ccat_search_options','ccat_available_models','ccat_report_due','ccat_report_error',
        'ccat_report_from','ccat18_maps','ccat18_ready','ccat18_cleanup','ccat16_policy','ccat_visibility','ccat16_sources','ccat16_refresh',
        'ccat_plan_zone','ccat_receipt_schema','ccat_site_config','ccat_md_requests','ccat_index_requests',
        'ccat16_reviews','ccat16_test_schema','ccat16_epoch','ccat_digest_lock','ccat_client_mail_lock',
        'ccat_local_mail_lock','ccat13_rules_'.$id,'ccat_daily_'.$id,'ccat_limit_notice_'.$id
    ];
    foreach($names as $name)delete_option($name);
    delete_metadata('user',0,$wpdb->get_blog_prefix().'ccat_guard_seen','',true);
    ccat_install();
    return true;
}
add_action('admin_post_ccat16_manage',function(){
    if(!current_user_can('manage_options'))wp_die('Administrator access required.');
    $op=sanitize_key($_POST['operation']??'');$count=absint($_POST['count']??0);
    $pages=['reset'=>'chattycat','chats'=>'ccat-inbox','tests'=>'ccat-inbox&view=test'];
    if(!isset($pages[$op]) || ($_POST['confirm']??'')!=='1')wp_die('Confirmation required.');
    check_admin_referer('ccat16_'.$op.'_'.$count);
    if(ccat16_count($op)!==$count)wp_die('The records changed. Reload and confirm the new count.');
    try{$ok=ccat16_clear($op);}catch(Throwable $e){$ok=false;}
    if(!$ok)wp_die('The operation could not be completed. Check database access.');
    wp_safe_redirect(admin_url('admin.php?page='.$pages[$op].'&cleared=1'));exit;
});
function ccat16_pager($url,$p,$total,$limit=20,$param='paged'){
    $pages=max(1,(int)ceil($total/$limit));
    echo '<nav class="cc16-pages" aria-label="'.($param==='review_page'?'Review pages':'Conversation pages').'"><strong>'.(int)$total.($total===1?' conversation':' conversations').' · Page '.$p.' of '.$pages.'</strong>';
    $link=static function($i,$title)use($url,$param){echo '<a class="button" href="'.esc_url(add_query_arg($param,$i,$url)).'">'.esc_html($title).'</a>';};
    if($p>1)$link($p-1,'Previous');
    $last=0;
    for($i=1;$i<=$pages;$i++){
        if($i!==1 && $i!==$pages && abs($p-$i)>2)continue;
        if($i>$last+1)echo ' … ';
        if($i===$p)echo '<span aria-current="page">'.$i.'</span>';else $link($i,$i);
        $last=$i;
    }
    if($p<$pages)$link($p+1,'Next');
    echo '</nav>';
}
