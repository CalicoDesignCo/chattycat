<?php
defined('ABSPATH') || exit;
function ccat13_session_key(){
    return 'ccat13_'.hash('sha256',get_option('ccat16_epoch','').'|'.get_current_user_id().'|'.wp_get_session_token().'|'.ccat_bot_id());
}
function ccat13_grant(){
    if(!is_user_logged_in() || !current_user_can('manage_options'))return false;
    $g=get_transient(ccat13_session_key());
    return is_array($g) && ($g['until']??0)>time() && ($g['direct']??false)===ccat15_direct(ccat_site_config())?$g:false;
}
function ccat13_preview_panel(){
    $direct=ccat15_direct(ccat_site_config());
    ?>
    <section class="cat-card" id="c13-launch" data-home="<?php echo esc_url(home_url('/')); ?>">
    <div class="cat-row"><h2>Try the website widget</h2><span class="cat-tag">Private · 10 minutes</span></div>
    <p>Use fictional questions only. This starts a separate conversation in this tab. Tests count toward the daily allowance and are saved privately in Conversations → Test. Forms, messages and reporting stay off.</p>
    <?php if($direct): ?><p><strong>Core security only is active for this site.</strong> Ending this preview leaves that setting unchanged.</p><?php endif; ?>
    <label class="cat-toggle"<?php if($direct)echo ' hidden'; ?>><input id="c13-off" type="checkbox" <?php disabled($direct); ?>> <strong>Disable ChattyCat answer guardrails</strong></label>
    <p class="cc12-warning" id="c13-warning" hidden>Warning · Responses may be incorrect. This skips topic routing, business instructions, citation requirements and final review. Approved content, privacy, provider protections and request limits still apply.</p>
    <button type="button" class="button button-primary" id="c13-start">Open front-end preview</button>
    <button type="button" class="button" id="c13-end">End preview</button><p role="status"></p>
    </section>
    <?php
}
function ccat13_begin($raw){
    if(!current_user_can('manage_options'))return false;
    $id=wp_generate_uuid4();
    $direct=ccat15_direct(ccat_site_config());
    $g=['id'=>$id,'raw'=>!$direct && (bool)$raw,'direct'=>$direct,'until'=>time()+600];
    set_transient(ccat13_session_key(),$g,600);
    return $g;
}
add_action('wp_ajax_ccat13_launch',function(){
    ccat_verify_admin();nocache_headers();
    if(!empty($_POST['stop'])){delete_transient(ccat13_session_key());wp_send_json_success([]);}
    if(!ccat_token())wp_send_json_error('Save a model and API key before starting a preview.');
    if(!ccat_site_config()['enabled'] && !ccat_site_config()['preview'])wp_send_json_error('Enable private preview in Settings first.');
    wp_send_json_success(ccat13_begin(!empty($_POST['raw'])));
});
function ccat13_history($pairs) {
    $out=[];$bytes=0;
    foreach(array_slice(array_reverse($pairs),0,10) as $p) {
        if(!is_array($p) || !is_string($p['question']??null) || !is_string($p['answer']??null))break;
        $q=trim(sanitize_textarea_field($p['question']));$a=trim(sanitize_textarea_field($p['answer']));
        $bytes+=strlen($q.$a);
        if($bytes>12000 || !$q || !$a || ccat_sensitive($q) || ccat_sensitive($a,false) || ccat_protected_request($q) || ccat_blocked_task($q) || ccat_protected_request($a))break;
        $out[]=(object)['question'=>$q,'answer'=>$a,'dialogue'=>($p['dialogue']??'')==='ask'?'ask':'answered','gap'=>empty($p['gap'])?'':'knowledge'];
    }
    return $out;
}
function ccat13_try($q,$page,$pairs,$override=null,$pin='',$temporary=false) {
    $GLOBALS['ccat_testing_only']=true;
    unset($GLOBALS['ccat13_reply']);
    try{
        $result=ccat12_trial(['q'=>$q,'page'=>$page,'operation'=>'run','why'=>$pin,'pin'=>$pin!==''],ccat13_history($pairs),$override,true,$temporary);
        if(is_wp_error($result))return $result;
        unset($result['Ranked pages'],$result['Standard response']);
        $reply=$GLOBALS['ccat13_reply'];
        if(ccat_sensitive($reply['answer'],false))return new WP_Error('privacy','Private answer withheld.');
        return $reply+['diagnostics'=>$result];
    }finally{unset($GLOBALS['ccat_testing_only'],$GLOBALS['ccat13_reply'],$GLOBALS['ccat_lab_context'],$GLOBALS['ccat_lab_draft'],$GLOBALS['ccat_lab_rank'],$GLOBALS['ccat_trace110']);}
}
function ccat13_raw($q,$page,$pairs){
    if(!current_user_can('manage_options'))return new WP_Error('access','Private preview is unavailable.');
    if(ccat15_screen($q))return new WP_Error('privacy','Private data, protected requests and file creation cannot be tested in this mode.');
    return ccat13_try($q,$page,$pairs,null,'',true);
}
function ccat13_front($data) {
    $g=ccat13_grant();
    if(!$g || !is_string($data['id']??null) || !hash_equals($g['id'],$data['id']))return new WP_Error('expired','This private test has ended.');
    $q=sanitize_textarea_field($data['question']??'');
    if(!$q || strlen($q)>2000 || !is_array($data['pairs']??null))return new WP_Error('input','Check the test question.');
    $raw=$g['raw'] && empty($data['normal']);
    $page=ccat_current_page(ccat_bot_id(),$data['page']??'');
    $reply=$raw?ccat13_raw($q,$page,$data['pairs']):ccat13_try($q,$page,$data['pairs']);
    if((ccat13_grant()['id']??'')!==$g['id'])return new WP_Error('expired','This private test has ended.');
    ccat16_log_test('Website preview',$g['id'],$q,$page,$reply,$raw?'Temporary checks off':ccat15_mode_name(ccat_site_config()));
    return $reply;
}
add_action('wp_ajax_ccat13_front',function(){
    ccat_verify_admin();nocache_headers();
    $data=json_decode(wp_unslash($_POST['payload']??''),true);
    if(!is_array($data))wp_send_json_error('Invalid test.');
    $out=ccat13_front($data);
    if(is_wp_error($out))wp_send_json_error($out->get_error_message());
    wp_send_json_success($out);
});
