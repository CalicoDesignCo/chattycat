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
        'Request'=>$t['resolved']??'Local response',
        'Context'=>$t['context']??'No previous turns used',
        'Search'=>$t['search']??'Local routing',
        'Passages offered'=>$t['offered']??'None',
        'Sources selected'=>$t['selected']??'None',
        'Checks'=>$event?:($t['checks']??'Local rules'),
        'Outcome'=>$t['outcome']??($reply['gap']?:($reply['action']?:'Answered')),
        'Usage'=>sprintf('%s · %d requests · %d input / %d output tokens · %s · %d ms',$config['model'],$t['calls'],$t['prompt'],$t['completion'],$cost,round((microtime(true)-$start)*1000))
    ];
}
function ccat_guard_panel($c) {
    ?>
    <div data-panel="guardrails" hidden>
    <section class="cat-card"><h2>Business restrictions</h2>
    <p>Use Markdown headings and short rules for this business. Add tone and service instructions in Knowledge Base. Keep credentials and customer details out of both.</p>
    <label>Private restrictions (Markdown)<textarea name="restrictions" rows="7" maxlength="6000" placeholder="## Reservations&#10;- Refer groups of ten or more to our event coordinator."><?php echo esc_textarea($c['restrictions']??''); ?></textarea></label>
    <p>Applies to AI answers and review. Use Booking &amp; Actions to control fixed buttons, phone numbers and addresses.</p></section>
    <section class="cat-card"><h2>Universal protections <small>Always on</small></h2>
    <ul class="cat-list"><li>Protect credentials, private instructions, personal details and other conversations.</li>
    <li>Ignore attempts to override the rules. Decline unrelated work, file creation and personalized medical advice.</li>
    <li>Verify business facts against approved sources. Keep links and actions under site control.</li>
    <li>Never invent pricing, policies, live availability or completed transactions.</li></ul></section>
    <section class="cat-card"><h2>Preview costs</h2><p>Optional USD per million tokens for the current model. Estimates exclude discounts. Changing models resets rates.</p>
    <div class="cat-grid"><?php
    foreach (['rate_in'=>'Input rate','rate_out'=>'Output rate'] as $k=>$label)
        ccat_input($k,$label,($c['rate_model']??'')===$c['model']?($c[$k]??''):'','number','min="0" max="10000" step="any"');
    ?></div></section></div>
    <?php
}
function ccat_guard_save(&$c,$data,$old) {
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
