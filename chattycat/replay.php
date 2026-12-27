<?php
defined('ABSPATH') || exit;
function ccat13_snapshot(){
    $id=ccat_bot_id();$c=ccat_site_config();
    $values=[ccat15_mode_name($c),get_option('ccat_search_options',[]),$c['model'],$c['restrictions']??'',get_post_field('post_content',$id,'raw'),get_post_meta($id,'_ccat_instructions',true),$c['locations']??'',$c['booking_url']??'',ccat13_rules()];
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
function ccat13_needs($row) {
    if((int)($row->attention??0))return (int)$row->attention===1;
    return !empty($row->gap) && empty($row->guard_event) && !in_array($row->reason??'',['protection','scope','clarification'],true);
}
function ccat13_controls($row) {
    $state=ccat13_needs($row)?'Needs review':(((int)($row->attention??0)===2)?'Resolved':'');
    $flag=$state==='Needs review'?'Resolve':($state?'Reopen':'Flag for review');
    echo '<div class="c13-actions" data-turn="'.(int)$row->id.'">';
    if($state)echo '<strong class="'.($state==='Resolved'?'cat-tag':'c13-issue').'">'.esc_html($state).'</strong>';
    echo '<button type="button" data-review="'.($state==='Needs review'?'2':'1').'">'.esc_html($flag).'</button>';
    echo '<button type="button" data-play="fixed">Retry reply</button><button type="button" data-play="through">Replay through here</button><button type="button" data-play="correct">Correct answer</button></div>';
}
function ccat13_replay_panel() {
    ?>
    <dialog id="c13-replay" class="c13-modal" aria-labelledby="c13-replay-title">
        <div class="cat-row"><h2 id="c13-replay-title">Conversation replay</h2><button type="button" class="button" data-close>Close</button></div>
        <p>Review the masked input below. Run only if it is safe to send to the configured model. Each question can use up to four paid requests. This private test uses today's library. Saved replies and the visitor’s session stay unchanged.</p>
        <p role="status"></p>
        <div class="cat-row"><button type="button" class="button button-primary" id="c13-run">Run private replay</button><button type="button" class="button" id="c13-stop" disabled>Stop after this turn</button></div>
        <div id="c13-turns"></div>
    </dialog><?php ccat13_editor();
}
function ccat13_redact($v,$visitor=true) {
    $v=ccat_mask(sanitize_textarea_field($v),$visitor);
    if(ccat_sensitive($v,$visitor) || ccat_protected_request($v))return ccat_guard_rules()['marker'];
    return $v;
}
function ccat13_rows($turn,$op,$test=false) {
    global $wpdb;
    $t=$test?ccat16_trials():ccat_table();$m=ccat_activity();
    $ref=$wpdb->get_row($wpdb->prepare("SELECT bot,session FROM $t WHERE id=%d AND bot=%d",$turn,ccat_bot_id()));
    if(!$ref)return [];
    $upto=$op==='all'?'':$wpdb->prepare(' AND t.id<=%d',$turn);
    $bound=in_array($op,['fixed','correct'],true)?' DESC LIMIT 11':' ASC';
    if($test)$rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $t t WHERE t.bot=%d AND t.session=%s $upto ORDER BY t.id $bound",$ref->bot,$ref->session));
    else $rows=$wpdb->get_results($wpdb->prepare("SELECT t.id,t.question,t.answer,m.gap,m.reason,m.dialogue,m.guard_event,m.trace_data
        FROM $t t LEFT JOIN $m m ON m.turn_id=t.id WHERE t.bot=%d AND t.session=%s $upto ORDER BY t.id $bound",$ref->bot,$ref->session));
    if($bound!==' ASC')$rows=array_reverse($rows);
    $version=ccat13_snapshot();$out=[];
    foreach($rows as $r){
        $d=json_decode($r->trace_data??'',true)?:[];
        $q=ccat13_redact($r->question);$a=ccat13_redact($r->answer,false);
        $resolved=$d['confirmed']??$q;
        if(in_array(ccat12_norm($q),['yes','yes please','yep','correct'],true) && empty($d['confirmed'])){
            $last=end($out);$prefix=ccat_say('mean_prefix').' ';
            $resolved=($last && str_starts_with($last['answer'],$prefix))?rtrim(substr($last['answer'],strlen($prefix)),'? '):'';
        }
        $profile=$d?($d['version'].' · '.$d['model'].' · '.(($d['snapshot']??'')===$version?'Same recorded library and settings':'Library or settings changed').' · '.($d['page']?:'No approved page')):'Earlier exchange · model, evidence and page context not recorded';
        $why=$r->reason?:($r->gap?'missing':'');
        $fix=$r->gap?ccat12_remedy($why,'Review the sources and the saved answer.')[2]:'';
        $safe=empty($r->guard_event) && !str_contains($q,ccat_guard_rules()['marker']) && !ccat_blocked_task($q);
        $out[]=['id'=>(int)$r->id,'question'=>$q,'answer'=>$a,'resolved'=>$safe?$resolved:'','dialogue'=>$r->dialogue,'gap'=>$r->gap,
            'page'=>$d['page']??'','reason'=>$why,'next'=>$fix,'profile'=>$profile,'safe'=>$safe,'trace'=>array_intersect_key($d,array_flip(['mode','search','search_ranks','search_limit','checks','review_path','timings','repair','outcome','selected','failure','correction','retry_limit']))];
    }
    return $out;
}
add_action('wp_ajax_ccat13_replay',function(){
    global $wpdb;
    ccat_verify_admin();nocache_headers();
    $d=wp_unslash($_POST);$turn=absint($d['turn']??0);$op=$d['op']??'';
    if(get_option('ccat13_schema')!=='1')wp_send_json_error('The conversation upgrade has not finished.');
    if(!in_array($op,['flag','fixed','all','through','correct','run'],true))wp_send_json_error('Unknown action.');
    $test=($d['test']??'')==='1';
    if($test && $op==='flag'){
        $ok=$wpdb->update(ccat16_trials(),['attention'=>absint($d['flag']??0)===2?2:1],['id'=>$turn,'bot'=>ccat_bot_id()]);
        if($ok===false)wp_send_json_error('Unable to update test.');
        wp_send_json_success(['saved'=>true]);
    }
    if($op==='flag'){
        $m=ccat_activity();$t=ccat_table();
        if(!$wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE id=%d AND bot=%d",$turn,ccat_bot_id())))wp_send_json_error('Conversation unavailable.');
        if(!$wpdb->get_var($wpdb->prepare("SELECT turn_id FROM $m WHERE turn_id=%d",$turn)))$wpdb->insert($m,['turn_id'=>$turn]);
        if($wpdb->update($m,['attention'=>absint($d['flag']??0)===2?2:1],['turn_id'=>$turn])===false)wp_send_json_error('Review status could not be saved.');
        wp_send_json_success(['saved'=>true]);
    }
    $items=ccat13_rows($turn,$op==='run'?'fixed':$op,$test);
    if(!$items)wp_send_json_error('Turn unavailable or expired.');
    if($op!=='run')wp_send_json_success($items);
    $row=array_pop($items);
    if(!$row['safe'])wp_send_json_error('Protected turn withheld.');
    if(isset($d['prior'])){
        $previous=json_decode($d['prior'],true);
        if(!is_array($previous) || count($previous)>10)wp_send_json_error('Invalid replay history.');
        $items=$previous;
    }
    $out=ccat13_try($row['question'],$row['page'],$items);
    if(is_wp_error($out))wp_send_json_error($out->get_error_message());
    $out['next']=!empty($out['gap'])?'Review the evidence in Testing and add or correct a source.':'';
    wp_send_json_success($out);
});
