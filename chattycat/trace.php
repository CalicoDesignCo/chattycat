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
        'Google Docs & Sheets'=>$t['documents']??'No documents used',
        'Page refresh'=>$t['freshness']??'No background request this turn',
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
        'Answer reasoning'=>isset($t['effort'])?(ccat211_efforts()[$t['effort']]??'Model default'):'No answer generation',
        'Usage'=>sprintf('%s · %d request%s · %d input / %d output tokens · %s · %d ms',$config['model'],$t['calls'],(int)$t['calls']===1?'':'s',$t['prompt'],$t['completion'],$cost,round((microtime(true)-$start)*1000))
    ];
}
function ccat_guard_panel($c) {
    ?>
    <div data-panel="guardrails" hidden>
    <section class="cat-card" id="ccat-mode">
    <h2>Conversation mode <small>AI-led</small></h2>
    <p><strong>AI-led</strong> sends complete eligible Google Docs, selected sheet tabs and the full approved directory after core security checks. The model can reply directly or choose pages to read in full for a second request. Both requests count toward the daily limit. There is no independent answer review.</p>
    <p class="cc12-warning">AI can make mistakes about prices, hours, policies and availability. Test important answers in the private preview before launch.</p>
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
    <section class="cat-card"><h2>Business restrictions</h2>
    <p>Use Markdown headings and short rules for this business. Add tone and service instructions in Knowledge Base. Keep credentials and customer details out of both.</p>
    <label>Private restrictions (Markdown)<textarea name="restrictions" rows="7" maxlength="6000" placeholder="## Reservations&#10;- Refer groups of ten or more to our event coordinator."><?php echo esc_textarea($c['restrictions']??''); ?></textarea></label>
    <p>AI-led includes these rules in its private guidance. Use Booking &amp; Actions for approved destinations, phone numbers and addresses.</p></section>
    <section class="cat-card"><h2>Preview costs</h2><p>Optional USD per million tokens for the current model. Estimates exclude discounts. Changing models resets rates.</p>
    <div class="cat-grid"><?php
    foreach (['rate_in'=>'Input rate','rate_out'=>'Output rate'] as $k=>$label)
        ccat_input($k,$label,($c['rate_model']??'')===$c['model']?($c[$k]??''):'','number','min="0" max="10000" step="any"');
    ?></div></section></div>
    <?php
}
function ccat_guard_save(&$c,$data,$old) {
    // Ignore mode fields from stale forms or templates.
    $c['conversation_mode']='ai';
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
