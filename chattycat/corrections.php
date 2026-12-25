<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    add_submenu_page('chattycat','Custom Corrections','Custom Corrections','manage_options','ccat-corrections','ccat13_corrections_page');
});
function ccat13_editor(){
    $pages=ccat_library_index(ccat_bot_id());
    usort($pages,static fn($a,$b)=>strcasecmp($a['title'],$b['title']));
    ?>
    <dialog id="c13-editor" class="c13-modal" aria-labelledby="c13-title">
      <div class="cat-row"><h2 id="c13-title">Correct answer</h2><button type="button" class="button" data-close>Discard</button></div>
      <p>Write a reusable question and answer for this site. Leave out visitor details. Test with approved evidence before saving. Both drafts count toward the daily allowance.</p>
      <form id="c13-draft">
        <input type="hidden" name="id"><input type="hidden" name="rev">
        <label>Resolved question<input name="question" required maxlength="300" placeholder="Use the full topic, even if the visitor just said Yes"></label>
        <div class="cat-grid"><label>Other exact phrases, one per line<textarea rows="2" maxlength="900" name="aliases"></textarea></label>
        <label>Prior question, if required<input name="context" maxlength="250" placeholder="Leave blank for all contexts"></label></div>
        <label>Preferred answer<textarea name="answer" required maxlength="1500" rows="4" placeholder="Use verified facts. Select the link separately."></textarea></label>
        <label>Approved source<select name="source"><option value="">Verify against the matching knowledge base evidence</option>
        <?php foreach($pages as $row)echo '<option value="'.esc_attr($row['url']).'">'.esc_html($row['title'].' · '.wp_parse_url($row['url'],PHP_URL_PATH)).'</option>'; ?></select></label>
        <div class="cat-row"><button type="submit" class="button">Test correction</button><button type="button" class="button button-primary" id="c13-approve" disabled>Approve correction</button></div>
        <p role="status"></p><div class="c13-results"></div>
      </form>
    </dialog><?php
}
function ccat13_corrections_page(){
    ccat_head('Custom Corrections','ccat-corrections');
    $rows=ccat13_rules(); ?>
    <section class="cat-card"><div class="cat-row"><h2>Answers for this site</h2><button class="button button-primary" id="c13-new">Add correction</button></div>
    <p>Only active, approved corrections can be used. Each correction must pass evidence review before approval. Standard checks also review the answer when it is used. A source change pauses dependent answers until you test and approve them again.</p>
    <input type="search" id="c13-find" placeholder="Find a question or answer" aria-label="Search corrections">
    <p id="c13-rule-status" role="status"></p>
    <?php if(!$rows)echo '<p>No saved corrections yet. Open a conversation and choose Correct answer, or add a correction here.</p>';
    foreach($rows as $key=>$row):
        $ok=ccat13_valid_rule($row);$status=!$ok?'Review source':($row['on']?'Active':'Disabled');
        $by=get_userdata((int)$row['author']); ?>
      <article class="c13-rule" data-rule="<?php echo esc_attr($key); ?>" data-rev="<?php echo (int)$row['rev']; ?>">
      <span class="cat-tag"><?php echo esc_html($status); ?></span>
      <h3><?php echo esc_html($row['question']); ?></h3><p><?php echo nl2br(esc_html($row['answer'])); ?></p>
      <p><?php echo esc_html(implode(' · ',array_filter([$row['aliases'],$row['context'],$row['source']]))); ?></p>
      <small><?php echo esc_html('Revision '.$row['rev'].' · '.($by?$by->display_name:'Administrator').' · '.ccat_at($row['at'])); ?></small>
      <div class="cat-row"><button class="button" data-manage="edit">Edit and test</button>
      <?php if($ok || $row['on']): ?><button class="button" data-manage="toggle"><?php echo $row['on']?'Disable':'Enable'; ?></button><?php endif; ?>
      <button class="button-link-delete" data-manage="remove">Remove</button></div>
      </article>
    <?php endforeach; ?></section><?php ccat13_editor(); ?></div><?php
}
function ccat13_clean_rule($d,$rules){
    $r=['id'=>sanitize_key($d['id']??''),'rev'=>1,'at'=>time(),'author'=>get_current_user_id(),'on'=>true];
    foreach(['question'=>300,'context'=>250,'aliases'=>900,'answer'=>1500] as $k=>$len){
        $v=$d[$k]??'';
        if(!is_string($v))return new WP_Error('form','Invalid field.');
        $v=trim(sanitize_textarea_field($v));
        if(strlen($v)>$len*4 || ccat_sensitive($v) || ccat_protected_request($v) || str_contains($v,ccat_guard_rules()['marker']))
            return new WP_Error('form','Remove private information or protected text.');
        $r[$k]=$v;
    }
    if($r['id']!==''){
        if(!isset($rules[$r['id']]) || $rules[$r['id']]['rev']!==(int)($d['rev']??0))return new WP_Error('conflict','This answer changed. Reload it before editing.');
        $r['rev']=$rules[$r['id']]['rev']+1;
    }
    if(!$r['question'] || !$r['answer'] || preg_match('~https?://|www\.~i',$r['answer']))return new WP_Error('form','Enter a question and answer. Use the source picker for links.');
    $r['source']=esc_url_raw($d['source']??'',['https']);
    $r['signature']=ccat13_signature($r['source']);
    if(!empty($d['source']) && !$r['signature'])return new WP_Error('source','Select a currently approved, synced page.');
    $keys=ccat13_keys($r);
    if(!$keys || array_intersect($keys,['yes','no','ok','okay','sure','correct','nope','yep','that','it']))return new WP_Error('topic','Use the resolved question instead of a generic confirmation.');
    foreach($rules as $key=>$existing){
        if($key===$r['id'] || !$existing['on'])continue;
        if($existing['context'] && $r['context'] && ccat12_norm($existing['context'])!==ccat12_norm($r['context']))continue;
        if(array_intersect($keys,ccat13_keys($existing)))return new WP_Error('overlap','Overlaps an active correction. Edit that answer or narrow the context.');
    }
    return $r;
}
function ccat13_proof($rule,$until) {
    unset($rule['at']);
    return hash_hmac('sha256',wp_json_encode([$rule,$until,ccat13_session_key(),ccat13_snapshot()]),wp_salt('nonce'));
}
function ccat13_manage($d){
    if(!current_user_can('manage_options'))return new WP_Error('access','Administrator access required.');
    $bot=ccat_bot_id();$name='ccat13_rules_'.$bot;$rules=ccat13_rules();
    $id=sanitize_key($d['id']??'');$op=$d['op']??'';
    if(in_array($op,['edit','toggle','remove'],true)){
        if(!isset($rules[$id]) || $rules[$id]['rev']!==(int)($d['rev']??0))return new WP_Error('changed','Reload the correction first.');
        if($op==='edit')return $rules[$id];
        if($op==='remove')unset($rules[$id]);
        else{
            if(!$rules[$id]['on']){
                if(!ccat13_valid_rule($rules[$id]))return new WP_Error('stale','Review the changed source.');
                $validated=ccat13_clean_rule($rules[$id],$rules);
                if(is_wp_error($validated))return $validated;
            }
            $rules[$id]['on']=!$rules[$id]['on'];$rules[$id]['rev']++;
            $rules[$id]['author']=get_current_user_id();$rules[$id]['at']=time();
        }
    }else{
        $r=ccat13_clean_rule($d,$rules);if(is_wp_error($r))return $r;
        if($op==='test'){
            $history=$r['context']?[['question'=>$r['context'],'answer'=>'Previous topic.']]:[];
            $before=ccat13_try($r['question'],'',$history,null,$r['source']);
            if(is_wp_error($before))return $before;
            $after=ccat13_try($r['question'],'',$history,$r,$r['source']);
            if(is_wp_error($after))return $after;
            $pass=($after['diagnostics']['Outcome']??'')==='Verified Custom Correction';
            $expires=time()+600;
            return ['before'=>$before['answer'],'after'=>$after['answer'],'result'=>$after['diagnostics']['Checks'],'pass'=>$pass,'proof'=>$pass?ccat13_proof($r,$expires):'','until'=>$expires];
        }
        $expires=(int)($d['until']??0);
        if($op!=='approve' || $expires<=time() || $expires>time()+600 || !hash_equals(ccat13_proof($r,$expires),(string)($d['proof']??'')))return new WP_Error('test','Test this exact revision on the current library first.');
        if(!$id)$id=wp_generate_uuid4();
        $r['id']=$id;$rules[$id]=$r;
    }
    if(!update_option($name,$rules,false))return new WP_Error('write','Could not save. Reload before retrying.');
    return ['saved'=>true];
}
add_action('wp_ajax_ccat13_manage',function(){
    ccat_verify_admin();nocache_headers();
    $response=ccat13_manage(wp_unslash($_POST));
    if(is_wp_error($response))wp_send_json_error($response->get_error_message());
    wp_send_json_success($response);
});
