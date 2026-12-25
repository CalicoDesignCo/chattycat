<?php
defined('ABSPATH') || exit;
function ccat_trace($key,$value) {
    if (isset($GLOBALS['ccat_trace110'])) $GLOBALS['ccat_trace110'][$key]=$value;
}
function ccat_call_usage($json) {
    if (!isset($GLOBALS['ccat_trace110'])) return;
    $t=&$GLOBALS['ccat_trace110'];
    $t['calls']++;
    if (!isset($json['usage']['prompt_tokens'],$json['usage']['completion_tokens'])) $t['incomplete']=true;
    foreach (['prompt','completion'] as $k) $t[$k]+=(int)($json['usage'][$k.'_tokens']??0);
}
// Preview only. No private guidance, raw completions or model reasoning.
function ccat_preview_trace($start,$config,$event,$reply) {
    $t=$GLOBALS['ccat_trace110'];
    $cost='Set token rates in Guardrails';
    if (!$t['calls']) $cost='$0.00';
    elseif (!empty($t['incomplete'])) $cost='Usage unavailable';
    elseif (($config['rate_model']??'')===$config['model'] && ($config['rate_in']??'')!=='' && ($config['rate_out']??'')!=='') {
        $cost='~$'.number_format(($t['prompt']*(float)$config['rate_in']+$t['completion']*(float)$config['rate_out'])/1000000,6,'.','');
    }
    return [
        'Conversation mode'=>$t['mode']??ccat15_mode_name($config),
        'Request'=>$t['resolved']??'Local response',
        'Context'=>$t['context']??'No previous turns used',
        'Search'=>$t['search']??'Local routing',
        'Related evidence'=>$t['topics']??'—',
        'Correction'=>$t['correction']??'None',
        'Recovery'=>$t['repair']??'Not needed',
        'Top matches'=>$t['search_ranks']??'—',
        'Limits'=>$t['search_limit']??'No search window used',
        'Expanded search'=>$t['retry']??'Not requested',
        'Extra matches'=>$t['retry_ranks']??'—',
        'Extra limits'=>$t['retry_limit']??'—',
        'Passages offered'=>$t['offered']??'None',
        'Sources selected'=>$t['selected']??'None',
        'Page links'=>$t['page_link']??(str_contains($reply['answer']??'',"\nhttps://")?'Approved page supplied':'None'),
        'Checks'=>$event?:($t['checks']??'Local rules'),
        'Outcome'=>$t['outcome']??($reply['gap']?:($reply['action']?:'Answered')),
        'Answer checks'=>$t['review_path']??($t['calls']?'No independent review':'Local response'),
        'Model timing'=>implode(' · ',$t['timings']??[])?:'No timed calls',
        'Usage'=>sprintf('%s · %d request%s · %d input / %d output tokens · %s · %d ms',$config['model'],$t['calls'],(int)$t['calls']===1?'':'s',$t['prompt'],$t['completion'],$cost,round((microtime(true)-$start)*1000))
    ];
}
function ccat_guard_panel($c) {
    ?>
    <div data-panel="guardrails" hidden>
    <section class="cat-card" id="ccat-mode">
    <h2>Conversation mode</h2>
    <?php ccat_select('conversation_mode','How ChattyCat answers',ccat15_direct($c)?'security':'reviewed',[
        'reviewed'=>'Standard checks','security'=>'Core security only'
    ]); ?>
    <p>Core security only lets AI answer in one request after security checks and approved corrections. Page links require a requested destination or evidence for the answer. ChattyCat logs the exchange. Standard checks also use your instructions, business restrictions, automatic actions and extra review.</p>
    <div class="cc12-warning" id="ccat-mode-warning" role="alert"<?php if(!ccat15_direct($c))echo ' hidden'; ?>>
        <strong>Warning · Independent answer checks are off in this mode.</strong>
        <p>AI can answer even when the knowledge base has no matching information. Prices, hours, availability, policies and health information may be incorrect. Automatic booking, call and contact replies are off. The visitor can still choose the human contact option when configured. Your private instructions and restrictions stay saved but are omitted. This setting affects normal chats on this site, including public visitors when chat is enabled. It stays active until you switch back. Changing modes does not publish the widget.</p>
        <?php if(!ccat15_direct($c)): ?>
        <label class="cat-toggle"><input type="checkbox" name="confirm_security_only" value="1"> I understand the risk and want to keep optional answer checks off until I restore them.</label>
        <?php else: ?>
        <button type="button" class="button" id="ccat-restore-mode">Choose standard checks</button> <small>Save settings to apply the change.</small>
        <?php endif; ?>
    </div>
    <p>New visitor messages and normal administrator previews appear in <a href="<?php echo esc_url(admin_url('admin.php?page=ccat-inbox')); ?>">Conversations</a>. Use Replay to test an actual question privately. Sessions launched from Testing are stored separately under Conversations → Test.</p>
    </section>
    <section class="cat-card"><h2>Core security <small>Always on</small></h2>
    <ul class="cat-list">
        <li>Keep site logins, keys, private instructions, account records and other chats out of replies.</li>
        <li>Screen for sensitive visitor data and attempts to override the bot’s instructions.</li>
        <li>Use approved public sources and the current conversation only. WordPress controls links and contact actions.</li>
        <li>Text only. No generated files, images, documents, code execution or autonomous bookings.</li>
        <li>Keep administrator permissions, key expiry and request limits. Model provider protections still apply.</li>
    </ul>
    <p>Automated screening can miss sensitive details. Use a secure form for private information.</p></section>
    <section class="cat-card"><h2>Business restrictions <small>Standard checks only</small></h2>
    <p>Use Markdown headings and short rules for this business. Add tone and service instructions in Knowledge Base. Keep credentials and customer details out of both.</p>
    <label>Private restrictions (Markdown)<textarea name="restrictions" rows="7" maxlength="6000" placeholder="## Reservations&#10;- Refer groups of ten or more to our event coordinator."><?php echo esc_textarea($c['restrictions']??''); ?></textarea></label>
    <p>With Standard checks, adding private restrictions keeps independent review on for generated answers. Use Booking &amp; Actions to control fixed buttons, phone numbers and addresses.</p></section>
    <section class="cat-card"><h2>Preview costs</h2><p>Optional USD per million tokens for the current model. Estimates exclude discounts. Changing models resets rates.</p>
    <div class="cat-grid"><?php
    foreach (['rate_in'=>'Input rate','rate_out'=>'Output rate'] as $k=>$label)
        ccat_input($k,$label,($c['rate_model']??'')===$c['model']?($c[$k]??''):'','number','min="0" max="10000" step="any"');
    ?></div></section></div>
    <?php
}
function ccat_guard_save(&$c,$data,$old) {
    if(array_key_exists('conversation_mode',$data)){
        if(!current_user_can('manage_options'))return new WP_Error('mode_access','Administrator access required.');
        $mode=$data['conversation_mode'];
        if(!in_array($mode,['security','reviewed'],true))return new WP_Error('mode_value','Choose an available conversation mode.');
        if($mode==='security' && !ccat15_direct($old) && ($data['confirm_security_only']??'')!=='1'){
            return new WP_Error('mode_consent','Read the warning and confirm Core security only under Settings → Guardrails before saving.');
        }
        $c['conversation_mode']=$mode;
    }
    if (isset($data['restrictions'])) {
        $rules=sanitize_textarea_field($data['restrictions']);
        if (strlen($rules)>12000 || ccat_sensitive($rules,false)) return new WP_Error('rules','Shorten restrictions or remove sensitive details.');
        $c['restrictions']=$rules;
    }
    if (isset($data['rate_in'],$data['rate_out'])) {
        foreach (['rate_in','rate_out'] as $k) {
            $v=trim($data[$k]);
            if ($v!=='' && (!is_numeric($v) || $v<0 || $v>10000)) return new WP_Error('rates','Check your preview rates.');
            $c[$k]=$c['model']===$old['model']?$v:'';
        }
        $c['rate_model']=$c['model'];
    }
    return true;
}
