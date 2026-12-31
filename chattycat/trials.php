<?php
defined('ABSPATH') || exit;

// Separate storage prevents test turns from entering visitor reports, gaps or delivery.
function ccat16_trials(){global $wpdb;return $wpdb->prefix.'ccat_private_tests';}
function ccat16_install_trials(){
    if(get_option('ccat16_test_schema')==='1')return;
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $table=ccat16_trials();$charset=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        bot bigint unsigned NOT NULL,
        session char(36) NOT NULL,
        created datetime NOT NULL,
        question text NOT NULL,
        answer text NOT NULL,
        mailed tinyint NOT NULL DEFAULT 2,
        attention tinyint NOT NULL DEFAULT 0,
        gap varchar(20) NOT NULL DEFAULT '',
        reason varchar(24) NOT NULL DEFAULT '',
        guard_event varchar(20) NOT NULL DEFAULT '',
        dialogue varchar(16) NOT NULL DEFAULT '',
        trace_data text,
        preview tinyint NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY thread (bot,session,id)
    ) $charset;");
    if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===$table)update_option('ccat16_test_schema','1',false);
}
add_action('init','ccat16_install_trials');
function ccat284_test_group($session,$origin){
    return substr(hash('sha256',get_current_user_id().'|'.$session.'|'.$origin),0,36);
}
function ccat16_log_test($origin,$session,$q,$page,$out,$mode=''){
    if(!current_user_can('manage_options') || !is_string($session) || !wp_is_uuid($session) || !ccat_bot_id())return;
    global $wpdb;
    $t=$GLOBALS['ccat_trace110']??[];
    $error=is_wp_error($out);
    $diag=$error?[]:($out['diagnostics']??$out);
    if(!isset($t['calls']) && preg_match('/· (\d+) requests? ·/u',$diag['Usage']??'',$matched))$t['calls']=(int)$matched[1];
    $answer=$error?'Test stopped · '.sanitize_key($out->get_error_code()):($out['answer']??$out['Standard response']??'No answer');
    $blocked=ccat15_screen($q);
    $unsafe=($blocked || ccat_sensitive($q) || ccat_protected_request($q)) && !ccat281_intent($q);
    $base=ccat_guard_rules()['marker'];
    $mode=$mode?:($diag['Conversation mode']??ccat15_mode_name(ccat_site_config()));
    $trace=['version'=>CCAT_PLUGIN_VERSION,'model'=>ccat_site_config()['model'],'snapshot'=>ccat13_snapshot(),
        'page'=>in_array($page,ccat_pages(ccat_bot_id()),true) && !ccat_sensitive($page,false)?$page:'',
        'origin'=>$origin,'mode'=>$mode,'requests'=>(int)($t['calls']??0)];
    foreach(['timings'=>'Model timing','selected'=>'Sources selected','offered'=>'Passages offered','checks'=>'Checks','outcome'=>'Outcome','review_path'=>'Answer checks'] as $key=>$field){
        $v=$diag[$field]??($t[$key]??'');
        if(is_array($v))$v=implode(' · ',$v);
        if($v && !$unsafe)$trace[$key]=wp_html_excerpt(ccat13_redact($v,false),650,'…');
    }
    if(!$unsafe && str_starts_with($diag['Checks']??'','Reply withheld · ')){
        $trace['output_reason']=ccat283_reason(substr($diag['Checks'],strlen('Reply withheld · ')));
        $trace['checks']='Reply withheld · '.$trace['output_reason'];
    }
    if(!$unsafe && !empty($diag['Comparison']))$trace['comparison']=ccat13_redact($diag['Comparison'],false);
    if($error || !empty($t['failure']))$trace['failure']=$error?sanitize_key($out->get_error_code()):sanitize_key($t['failure']);
    if($unsafe)$trace['failure']=$blocked['event']??'Protected request';
    $group=ccat284_test_group($session,$origin);
    $profile=ccat290_navigation($q);
    if($unsafe && !$profile)$profile=ccat290_profile_for((object)['question'=>$q,'guard_event'=>$blocked['event']??'']);
    if((!$unsafe || $profile) && !$error && $origin==='Website preview' && ($controls=ccat284_options($out,ccat_site_config())))$trace['offered_controls']=$controls;
    $saved=$wpdb->insert(ccat16_trials(),['bot'=>ccat_bot_id(),'session'=>$group,'created'=>gmdate('Y-m-d H:i:s'),
        'question'=>$unsafe?$base:ccat13_redact($q),'answer'=>$unsafe?$base:ccat13_redact($answer,false),
        'trace_data'=>wp_json_encode($trace),'guard_event'=>$unsafe?($profile?'safe_'.$profile:'protected'):(isset($trace['output_reason'])?'output':''),'reason'=>$error?'provider':sanitize_key($t['failure']??''),
        'attention'=>($error || !empty($t['failure']))?1:0,'dialogue'=>$error?'':($out['dialogue']??''),'gap'=>$error?'':($out['gap']??'')]);
    if($saved && !empty($trace['offered_controls']))return (int)$wpdb->insert_id;
}
function ccat16_test_details($row){
    $d=json_decode($row->trace_data,true)?:[];
    echo '<details><summary>'.esc_html(($d['origin']??'Test').' · '.($d['mode']??'').' · '.($d['requests']??0).' model requests').'</summary>';
    foreach(['model','timings','offered','selected','checks','failure','outcome','review_path','comparison'] as $k)
        if(!empty($d[$k]))echo '<p><b>'.esc_html(ucfirst(str_replace('_',' ',$k))).'</b> '.esc_html($d[$k]).'</p>';
    echo '</details>';
}
function ccat16_purge_tests(){
    global $wpdb;
    $c=ccat_site_config();$table=ccat16_trials();$months=(int)$c['keep_months'];$max=(int)$c['keep_count'];
    if(!$months && !$max)return;
    $limit=$months?gmdate('Y-m-d H:i:s',ccat_shift_months(time(),-$months)):'';
    $rows=$wpdb->get_results("SELECT session,MAX(id) AS last_id,MAX(created) AS last_at FROM $table GROUP BY session ORDER BY last_id DESC");
    foreach($rows as $n=>$row)if(($max && $n>=$max) || ($limit && $row->last_at<$limit))
        $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE session=%s AND id<=%d",$row->session,$row->last_id));
}
add_action('ccat_maintenance','ccat16_purge_tests');
