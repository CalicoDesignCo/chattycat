<?php
defined('ABSPATH') || exit;
function ccat13_snapshot(){
    $id=ccat_bot_id();$c=ccat_site_config();
    $values=[ccat15_mode_name($c),get_option('ccat_search_options',[]),$c['model'],$c['personality']??'',$c['restrictions']??'',get_post_field('post_content',$id,'raw'),get_post_meta($id,'_ccat_instructions',true),$c['locations']??'',$c['booking_url']??'',ccat13_rules()];
    foreach(array_keys(ccat290_profiles()) as $kind)if($entry=ccat290_saved($kind))$values['safe'][$kind]=$entry;
    if(ccat211_effort($c)!=='default')$values['reasoning_effort']=ccat211_effort($c);
    if(ccat_docs($id))$values['documents']=[ccat220_mode($id),get_post_meta($id,'_ccat_doc_priority',true)];
    foreach(ccat_pages($id) as $u){
        $s=get_post_meta($id,ccat_source_key($u),true);
        $s=ccat20_snapshot($id,$u,$s);
        $values[$u]=hash('sha256',($s['text']??'').'|'.($s['error']??''));
    }
    foreach(ccat_docs($id) as $url=>$v){
        $s=get_post_meta($id,ccat_doc_key($url),true);
        $values[$url]=hash('sha256',($s['text']??'').'|'.($s['error']??''));
    }
    return hash('sha256',wp_json_encode($values));
}
function ccat13_trace_record($page,$plan,$trace,$event) {
    if($event==='output')return wp_json_encode(['output_reason'=>ccat283_reason($trace['output_reason']??'')]);
    if($event)return '';
    $data=['version'=>CCAT_PLUGIN_VERSION,'model'=>ccat_site_config()['model'],'snapshot'=>ccat13_snapshot(),'page'=>ccat_sensitive($page,false)?'':$page];
    if(isset($plan['confirmed']))$data['confirmed']=sanitize_text_field($plan['confirmed']);
    if(isset($trace['effort']))$data['effort']=$trace['effort'];
    if(!empty($trace['documents']))$data['documents']=wp_html_excerpt($trace['documents'],420);
    foreach(['mode','search','search_ranks','search_limit','checks','review_path','timings','repair','outcome','selected','failure','correction','retry_limit'] as $k) {
        if(empty($trace[$k]))continue;
        $v=wp_html_excerpt($k==='timings'?implode(' · ',$trace[$k]):(string)$trace[$k],420);
        if($k==='search')$v=preg_replace('/ ms · .*/u',' ms',$v);
        if(!ccat_sensitive($v,false) && !ccat_protected_request($v))$data[$k]=$v;
    }
    return wp_json_encode($data);
}
function ccat285_attention($row) {
    $state=(int)($row->attention??0);
    if($state || empty($row->gap) || empty($row->review))return $state;
    return ((int)$row->review & 2)?4:2;
}
function ccat13_needs($row) {
    if($state=ccat285_attention($row))return $state===1;
    if(($row->guard_event??'')==='output')return true;
    return !empty($row->gap) && empty($row->guard_event) && !in_array($row->reason??'',['protection','scope','clarification'],true);
}
function ccat13_redact($v,$visitor=true) {
    $v=ccat_mask(sanitize_textarea_field($v),$visitor);
    if(!$visitor && in_array($v,[ccat_say('portal_intro'),ccat_say('portal_help')],true) && !ccat_sensitive($v,false))return $v;
    if(ccat_sensitive($v,$visitor) || ($visitor && ccat281_private($v)) || ($visitor?(ccat_protected_request($v) && !ccat281_intent($v)):ccat283_private_output($v)))return ccat_guard_rules()['marker'];
    return $v;
}

// Review state belongs to a single exchange. All transcripts remain in the log.
function ccat13_controls($row){
    $open=ccat13_needs($row);
    $state=$open?'Needs review':([2=>'Reviewed',3=>'Correction added',4=>'Ignored'][(int)($row->attention??0)]??'');
    echo '<div class="c13-actions" data-turn="'.(int)$row->id.'">';
    if($state)echo '<strong class="'.($open?'c13-issue':'cat-tag').'">'.esc_html($state).'</strong>';
    echo '<button type="button" data-review="'.($open?'ignore':'flag').'">'.esc_html($open?'Ignore':($state?'Reopen':'Flag for review')).'</button>';
    $id='';
    if($open){
        $label=ccat290_profile_for($row)?'Edit safe response':'Suggest instruction';
        $id=wp_unique_id('ccat-suggestion-');
        echo '<button type="button" data-suggest aria-expanded="false" aria-controls="'.esc_attr($id).'">'.esc_html($label).'</button>';
    }
    echo '<span role="status"></span></div>';
    return $id;
}
function ccat284_review_row($turn,$test){
    global $wpdb;
    if(get_option('ccat13_schema')!=='1' || !$turn)return null;
    $table=$test?ccat16_trials():ccat_table();
    $sql=$test?"SELECT * FROM $table WHERE id=%d AND bot=%d":
        "SELECT t.id,t.question,m.guard_event,m.gap,m.reason,m.attention,m.review,m.preview FROM $table t LEFT JOIN ".ccat_activity()." m ON m.turn_id=t.id WHERE t.id=%d AND t.bot=%d";
    return $wpdb->get_row($wpdb->prepare($sql,$turn,ccat_bot_id()));
}
function ccat284_mark($id,$test,$state){
    global $wpdb;
    if($test){
        $ok=$wpdb->update(ccat16_trials(),['attention'=>$state],['id'=>$id,'bot'=>ccat_bot_id()]);
    }else{
        $table=ccat_activity();
        if(!$wpdb->get_var($wpdb->prepare("SELECT turn_id FROM $table WHERE turn_id=%d",$id))){
            $ok=$wpdb->insert($table,['turn_id'=>$id,'attention'=>$state]);
        }else $ok=$wpdb->update($table,['attention'=>$state],['turn_id'=>$id]);
    }
    return $ok!==false;
}
function ccat284_review($data){
    if(!current_user_can('manage_options'))return new WP_Error('access','Administrator access required.');
    $id=absint($data['turn']??0);$test=($data['test']??'')==='1';
    $row=ccat284_review_row($id,$test);
    if(!$row)return new WP_Error('missing','This message is no longer available.');
    $op=$data['op']??'';
    if(!in_array($op,['ignore','flag','add','safe'],true))return new WP_Error('op','Unknown review action.');
    // Direct review can start from an unflagged turn. Check the current status
    // again at submit time, including changes made by another reviewer.
    if(in_array($op,['add','safe'],true) && isset($data['qa_nonce'])){
        if($test || !ccat_qa_correctable($row) || !is_string($data['qa_nonce']) || !wp_verify_nonce($data['qa_nonce'],ccat_qa_form_action($row)))
            return new WP_Error('state','This reply is unavailable or its review changed. Reload before saving.');
    }elseif(($op==='flag')===ccat13_needs($row))return new WP_Error('state','Review status changed. Reload this page.');
    if($op==='safe'){
        $result=ccat290_save($data,ccat290_profile_for($row));
        if(is_wp_error($result))return $result;
    }
    if($op==='add'){
        if(!ccat284_can_suggest($row))return new WP_Error('protected','Protected questions cannot create instructions.');
        $result=ccat13_manage(['op'=>'instruction','question'=>$data['question']??'','answer'=>$data['answer']??'','source'=>$data['source']??'']);
        if(is_wp_error($result))return $result;
    }
    $ok=ccat284_mark($id,$test,['flag'=>1,'add'=>3,'safe'=>3,'ignore'=>4][$op]);
    if(!$ok)return new WP_Error('write',in_array($op,['add','safe'],true)?'Correction saved. Check the review status in Conversations before trying again.':'Could not update the review. Please reload.');
    return ['saved'=>true];
}
add_action('wp_ajax_ccat13_review',function(){
    ccat_verify_admin();nocache_headers();
    $result=ccat284_review(wp_unslash($_POST));
    if(is_wp_error($result))wp_send_json_error($result->get_error_message());
    wp_send_json_success($result);
});
