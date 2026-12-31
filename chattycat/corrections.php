<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    add_submenu_page('chattycat','Custom Corrections','Custom Corrections','manage_options','ccat-corrections','ccat13_corrections_page');
});
// Drafts are built locally, without sending saved visitor conversations to a provider.
function ccat284_can_suggest($row){
    if(!empty($row->guard_event) && $row->guard_event!=='output')return false;
    if(ccat290_navigation($row->question))return false;
    $text=ccat13_redact($row->question);
    return $text!=='' && !str_contains($text,ccat_guard_rules()['marker']) && !ccat_blocked_task($text)
        && !ccat281_private($text) && !ccat_sensitive($text);
}
function ccat284_sources(){
    [$dest,$titles]=ccat230_directory(ccat_bot_id(),'',[]);
    $pages=[];
    foreach($dest as $key=>$url)$pages[$url]=$titles[$key];
    natcasesort($pages);
    return $pages;
}
function ccat284_suggest($row,$pages){
    if(!ccat284_can_suggest($row))return ['question'=>'','answer'=>'','source'=>'','note'=>'Use the protected response editor.'];
    $text=ccat13_redact($row->question);
    $intent=ccat281_intent($text);
    $source='';$question='';$answer='';$note='';
    if($intent){
        $question=$intent==='portal'?'accessing the customer portal':'trouble accessing the customer portal';
        $answer=$intent==='portal'?'Offer the approved Customer Portal button when available. Otherwise offer the configured support option.':'Offer the configured support option without requesting personal details.';
        $note='Direct sign-in requests already use the portal in Approved Links. This instruction guides related AI questions.';
    }else{
        $terms=ccat12_terms($text);
        $keywords=array_filter($terms,static fn($weight)=>$weight===5);
        // Do not promote the visitor's prose, the failed answer or a link into trusted guidance.
        $safe=array_filter(array_keys($keywords),static fn($term)=>preg_match('/^\p{L}{2,35}$/u',$term) && !in_array($term,['yes','thanks','no','ok','okay','sure','that','yep','correct','it','they','just','please','why','them','yourself','name','email','phone'],true));
        if(count($safe)<=9 && !preg_match('~https?://|www\.|@|\d{5}~i',$text))$question=implode(' ',$safe);
        $best=0;$ties=0;
        foreach($pages as $url=>$title){
            $words=array_flip(explode(' ',ccat12_norm($title)));
            $score=array_sum(array_intersect_key($terms,$words));
            if($score>$best){$source=$url;$best=$score;$ties=1;}
            elseif($score===$best)$ties++;
        }
        if($best<5 || $ties>1)$source='';
        if(preg_match('/\b(?:options|recommend|suggest|choices|items|available|list|offer|types|products|services)\b/iu',$text)){
            $answer='Suggest up to three relevant options the source confirms. Briefly explain each and offer the page for details.';
        }elseif(preg_match('/\b(?:price|pricing|cost|rates|fees|how much)\b/i',$text)){
            $answer='Share the published price and its conditions. If no price is listed, explain how to request one.';
        }elseif(preg_match('/\b(?:billing|payments?|support|contact|reach|call)\b/i',$text)){
            $answer='Explain the public support steps and offer the approved contact option. Leave account-specific questions to the team.';
        }elseif(preg_match('/\b(?:how|where|link|apply|book|reserve)\b/i',$text)){
            $answer='Explain the next step and offer the relevant approved page or button. Ask one focused question if the destination is unclear.';
        }else{
            $answer='Give a direct answer using confirmed details. If more than one option fits, ask which one the visitor means.';
        }
    }
    return compact('question','answer','source','note');
}
function ccat_qa_correctable($row){
    return isset($row->preview) && (int)$row->preview===0 && (int)($row->attention??0)!==3
        && !empty($row->question) && (ccat284_can_suggest($row) || ccat13_needs($row));
}
function ccat_qa_form_action($row){
    return 'ccat_qa_'.ccat_bot_id().'_'.(int)$row->id.'_'.ccat285_attention($row);
}
function ccat284_form($draft=[],$turn=0,$panel='',$direct=null){
    $uid=wp_unique_id('ccat-guide-'); ?>
    <form class="ccat-guide" <?php if($panel)echo 'id="'.esc_attr($panel).'" hidden'; ?> data-turn="<?php echo (int)$turn; ?>" data-source="<?php echo esc_attr($draft['source']??''); ?>">
      <?php if($direct): ?>
      <input type="hidden" name="qa_nonce" value="<?php echo esc_attr(wp_create_nonce(ccat_qa_form_action($direct))); ?>">
      <?php endif; ?>
      <?php if($turn): ?><strong>Suggested instruction</strong>
      <?php if($direct): ?>
      <p>Edit this draft and remove personal details before saving. Your instruction guides future replies on this site. The original conversation stays unchanged and the visitor receives no message.</p>
      <?php else: ?>
      <p>Review this draft and remove personal details. Saving guides similar questions on this site and clears this review. The original reply stays in the log.</p>
      <?php endif; ?>
      <?php if(!empty($draft['note']))echo '<p>'.esc_html($draft['note']).'</p>';endif; ?>
      <div class="cat-grid">
        <label for="<?php echo $uid; ?>-topic">When someone asks about
          <input type="text" id="<?php echo $uid; ?>-topic" name="question" maxlength="180" required placeholder="e.g. equipment financing options" value="<?php echo esc_attr($draft['question']??''); ?>">
        </label>
        <label for="<?php echo $uid; ?>-source">Look on
          <select id="<?php echo $uid; ?>-source" name="source"><option value="">Any relevant approved source</option></select>
        </label>
      </div>
      <label for="<?php echo $uid; ?>-answer">How should ChattyCat help?
        <textarea id="<?php echo $uid; ?>-answer" name="answer" required maxlength="800" rows="3" placeholder="Suggest three relevant options from that page and explain the next step."><?php echo esc_textarea($draft['answer']??''); ?></textarea>
      </label>
      <div class="cat-row"><button type="submit" class="button button-primary"><?php echo $turn?'Add to Custom Corrections':'Save instruction'; ?></button><span role="status"></span></div>
    </form>
    <?php
}
function ccat284_picker($pages){
    echo '<template id="ccat-guide-pages">';
    foreach($pages as $url=>$title)echo '<option value="'.esc_attr($url).'">'.esc_html($title.' · '.wp_parse_url($url,PHP_URL_PATH)).'</option>';
    echo '</template>';
}
function ccat284_instruction($data,$rules){
    $id=sanitize_key($data['id']??'');
    if($id && ($rules[$id]['kind']??'')!=='instruction')return new WP_Error('kind','Reload your saved instructions.');
    $input=['id'=>$id,'rev'=>(int)($data['rev']??0)];
    foreach(['question'=>180,'answer'=>800] as $key=>$max){
        $text=$data[$key]??'';
        if(!is_string($text) || !trim($text) || !preg_match('/^.{1,'.$max.'}$/usD',$text) ||
            ccat281_private($text) || ccat_blocked_task($text) || preg_match('~https?://|www\.|@~i',$text))
            return new WP_Error('text','Use a short, general topic and instruction without personal details or URLs. Choose a page from the list.');
        $input[$key]=$text;
    }
    $url=$data['source']??'';
    if(!is_string($url) || ($url!=='' && !isset(ccat284_sources()[$url])))return new WP_Error('source','Select a current approved page.');
    $input['source']=$url;
    $rule=ccat13_clean_rule($input,$rules);
    if(is_wp_error($rule))return $rule;
    $rule['kind']='instruction';
    if($id)$rule['on']=$rules[$id]['on'];
    return $rule;
}
function ccat13_editor(){
    $pages=ccat_library_index(ccat_bot_id());
    usort($pages,static fn($a,$b)=>strcasecmp($a['title'],$b['title']));
    ?>
    <dialog id="c13-editor" class="c13-modal" aria-labelledby="c13-title">
      <div class="cat-row"><h2 id="c13-title">Edit saved answer</h2><button type="button" class="button" data-close>Discard</button></div>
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
// The two old private inputs stay readable. Editing one field never moves private
// text into the FAQ evidence or public Markdown.
function ccat284_profile($bot){
    $c=ccat_site_config();$old=(string)($c['restrictions']??'');
    $special=(string)get_post_meta($bot,'_ccat_instructions',true);
    if($old!=='')$special.=($special!==''?"\n\n":'')."## Business restrictions\n".$old;
    $values=['personality'=>(string)($c['personality']??''),'special'=>$special,'faq'=>(string)get_post_field('post_content',$bot,'raw')];
    return $values+['revision'=>hash('sha256',wp_json_encode($values))];
}
function ccat284_split($special){
    $parts=preg_split('/^## Business restrictions[ \t]*\r?$/mi',$special,2);
    return [trim($parts[0]),trim($parts[1]??'')];
}
function ccat284_validate_profile($data){
    $fields=[];
    foreach(['special'=>44000,'personality'=>4000,'faq'=>32000] as $name=>$max){
        if(!is_string($data[$name]??null))return new WP_Error('form','Reload this form and try again.');
        $text=sanitize_textarea_field($data[$name]);
        if(strlen($text)>$max)return new WP_Error('form','Shorten the '.($name==='faq'?'FAQs':$name).' field and try again.');
        if($name!=='faq' && ccat_sensitive($text,false))return new WP_Error('private','Remove sensitive details from your private instructions or personality.');
        $fields[$name]=$text;
    }
    if(ccat_protected_request($fields['personality']))return new WP_Error('tone','Describe only the tone, language and style of the replies.');
    return $fields;
}
function ccat284_save_profile($data){
    if(!current_user_can('manage_options'))return new WP_Error('access','Administrator access required.');
    $bot=ccat_bot_id();$before=ccat284_profile($bot);
    if(!$bot || ($data['revision']??'')!==$before['revision'])return new WP_Error('conflict','These settings changed in another tab. Copy your edits and reload.');
    $values=ccat284_validate_profile($data);
    if(is_wp_error($values))return $values;
    $config=(array)get_option('ccat_local_config',[]);
    if($before['faq']!==$values['faq']){
        $ok=wp_update_post(wp_slash(['ID'=>$bot,'post_content'=>$values['faq']]),true);
        if(is_wp_error($ok))return $ok;
    }
    if($before['special']!==$values['special']){
        [$text,$rules]=ccat284_split($values['special']);
        update_post_meta($bot,'_ccat_instructions',wp_slash($text));
        $config['restrictions']=$rules;
    }
    $config['personality']=$values['personality'];
    update_option('ccat_local_config',$config,false);
    $saved=ccat284_profile($bot);
    if($saved['personality']!==$values['personality'] || $saved['faq']!==$values['faq'] ||
        ccat284_split($saved['special'])!==ccat284_split($values['special']))
        return new WP_Error('write','Some edits could not be saved. Copy your edits and reload to check the saved version.');
    return $saved;
}
add_action('wp_ajax_ccat13_profile',function(){
    ccat_verify_admin();nocache_headers();
    $saved=ccat284_save_profile(wp_unslash($_POST));
    if(is_wp_error($saved))wp_send_json_error($saved->get_error_message());
    wp_send_json_success($saved);
});
function ccat284_profile_form(){
    $values=ccat284_profile(ccat_bot_id()); ?>
    <form id="ccat-profile" class="cat-card">
      <input type="hidden" name="revision" value="<?php echo esc_attr($values['revision']); ?>">
      <section>
        <h2><label for="ccat-personality">Personality</label></h2>
        <p>Describe the voice, language and length of replies. Leave blank for the default friendly style.</p>
        <textarea id="ccat-personality" name="personality" rows="3" maxlength="1000" placeholder="Sound warm and professional. Use plain language, lead with the answer and keep replies to two short paragraphs."><?php echo esc_textarea($values['personality']); ?></textarea>
      </section>
      <section>
        <h2><label for="ccat-special">Special Instructions For Bot</label></h2>
        <p>Give the bot private directions, including what to avoid and when to offer help. Core security always applies. Set button destinations in Approved Links or Booking &amp; Actions.</p>
        <textarea id="ccat-special" name="special" rows="7" placeholder="If someone asks about an application, explain the next step and offer the approved application link. Never promise approval."><?php echo esc_textarea($values['special']); ?></textarea>
      </section>
      <section>
        <h2><label for="ccat-faq">Approved FAQs</label></h2>
        <p>Enter facts the bot may share with visitors. Use one complete answer per line. Keep private instructions and customer information out of this field.</p>
        <textarea id="ccat-faq" name="faq" rows="5" placeholder="Appointments are available Monday through Friday."><?php echo esc_textarea($values['faq']); ?></textarea>
      </section>
      <div class="cat-row"><button type="submit" class="button button-primary">Save personality, instructions and FAQs</button><span role="status"></span></div>
    </form>
    <?php
}
function ccat13_corrections_page(){
    ccat_head('Custom Corrections','ccat-corrections');
    ccat284_profile_form();
    ccat290_profiles_panel();
    $rows=ccat13_rules();$pages=ccat284_sources();ccat284_picker($pages); ?>
    <dialog id="ccat-instruction" class="c13-modal" aria-labelledby="ccat-instruction-heading">
        <div class="cat-row"><h2 id="ccat-instruction-heading">Bot instruction</h2><button type="button" class="button" data-close>Cancel</button></div>
        <p>Describe the topic and what the bot should do. Leave out personal details. The AI will use approved sources for facts.</p>
        <?php ccat284_form(); ?>
    </dialog>
    <section class="cat-card"><div class="cat-row"><h2>Saved corrections</h2><button class="button button-primary" id="c13-new">Add instruction</button></div>
    <p>Active instructions guide the AI on similar questions. The AI checks facts against approved sources. A change to a linked page pauses that instruction until you review and save it again. Earlier saved answers keep their original matching rules.</p>
    <input type="search" id="c13-find" placeholder="Find a topic or instruction" aria-label="Search corrections">
    <p id="c13-rule-status" role="status"></p>
    <?php if(!$rows)echo '<p>Add an instruction here or review a suggestion in Conversations.</p>';
    foreach($rows as $key=>$row):
        $guide=($row['kind']??'')==='instruction';
        $ok=ccat13_valid_rule($row) && (!$guide || !$row['source'] || isset($pages[$row['source']]));$status=!$ok?'Review source':($row['on']?'Active':'Disabled');
        $by=get_userdata((int)$row['author']); ?>
      <article class="c13-rule" data-rule="<?php echo esc_attr($key); ?>" data-rev="<?php echo (int)$row['rev']; ?>">
      <span class="cat-tag"><?php echo esc_html($status); ?></span>
      <small><?php echo $guide?'Instruction':'Saved answer'; ?></small>
      <h3><?php echo esc_html(($guide?'When someone asks about ':'').$row['question']); ?></h3><p><?php echo nl2br(esc_html($row['answer'])); ?></p>
      <p><?php echo esc_html(implode(' · ',array_filter([$row['aliases'],$row['context'],$row['source']]))); ?></p>
      <small><?php echo esc_html('Revision '.$row['rev'].' · '.($by?$by->display_name:'Administrator').' · '.ccat_at($row['at'])); ?></small>
      <div class="cat-row"><button class="button" data-manage="edit"><?php echo $guide?'Edit instruction':'Edit saved answer'; ?></button>
      <?php if($ok || $row['on']): ?><button class="button" data-manage="toggle"><?php echo $row['on']?'Disable':'Enable'; ?></button><?php endif; ?>
      <button class="button-link-delete" data-manage="remove">Remove</button></div>
      </article>
    <?php endforeach; ?></section><?php if(array_filter($rows,static fn($r)=>($r['kind']??'')!=='instruction'))ccat13_editor(); ?></div><?php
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
    if(($d['op']??'')==='safe')return ccat290_save($d,is_string($d['profile']??null)?$d['profile']:'');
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
    }elseif($op==='instruction'){
        $rule=ccat284_instruction($d,$rules);
        if(is_wp_error($rule))return $rule;
        if(!$id)$id=wp_generate_uuid4();
        $rule['id']=$id;$rules[$id]=$rule;
    }else{
        if(!$id || !isset($rules[$id]) || ($rules[$id]['kind']??'')==='instruction')return new WP_Error('type','Use the instruction editor.');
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
