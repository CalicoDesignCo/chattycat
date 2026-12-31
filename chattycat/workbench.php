<?php
defined('ABSPATH') || exit;
function ccat12_reason($reply,$trace) {
    if(!empty($reply['event'])) return 'protection';
    if(($reply['dialogue']??'')==='ask') return 'clarification';
    if(empty($reply['gap'])) return empty($trace['calls'])?'local':'answered';
    $checks=$trace['checks']??'';
    if(($reply['gap']??'')==='contact') return 'contact';
    if(str_contains($checks,'Review failed')) return 'review';
    if(str_contains($checks,'declined locally')) return 'draft';
    if(str_contains($checks,'Time budget') || str_contains($trace['retry']??'','Time budget')) return 'time';
    if(str_contains($checks,'limit reached') || str_contains($trace['retry']??'','limit reached')) return 'limit';
    if(!empty($trace['failure'])) return $trace['failure'];
    if(empty($trace['calls'])) return !empty($trace['selected'])?'missing':'empty';
    if(str_contains($checks,'unknown')) return 'unknown';
    if(str_contains($checks,'unrelated')) return 'scope';
    return 'missing';
}
function ccat12_remedy($code,$fallback) {
    return match($code) {
        'protection','scope'=>['Topic or privacy check','ccat-testing','Test the routing decision'],
        'contact'=>['Missing action','chattycat','Review booking and contact settings'],
        'review','draft'=>['Draft or citation declined','ccat-testing','Compare evidence and review'],
        'time','limit'=>['Time or request budget','ccat-limits','Check limits'],
        'empty'=>['No usable sources','ccat-knowledge','Review source status and refresh'],
        'unknown'=>['No confirmed match','ccat-testing','Check ranking or try a related term'],
        'provider','refusal'=>['Provider error or refusal','ccat-testing','Check model status and retry'],
        'missing'=>['Missing evidence','ccat-knowledge','Review the FAQ and approved pages'],
        default=>['Earlier record','ccat-knowledge',$fallback]
    };
}
function ccat12_lab() {
    ccat_head('Testing','ccat-testing');
    ccat13_preview_panel();
    $pages=ccat_library_index(ccat_bot_id());
    [$inventory,$stats]=ccat12_inventory(ccat_bot_id());
    usort($pages,static fn($a,$b)=>strcasecmp($a['title'],$b['title']));
    ?>
    <section class="cat-card" id="cc12-lab">
    <div class="cat-row"><h2>Test a visitor question</h2><span class="cat-tag">Administrator only</span></div>
    <p>Check <strong>Conversation mode</strong> and <strong>Answer checks</strong> to see how the response was produced. <strong>Model timing</strong> shows the duration of each request.</p>
    <p>Use fictional questions. Keep personal details and secrets out. Search only is local. A live test uses the saved model and the daily allowance. Live tests are logged privately under Conversations → Test. No delivery, form or reservation is created.</p>
    <p><?php echo (int)$stats['Searchable']; ?> searchable · <?php echo (int)$stats['Excluded']; ?> excluded. <a href="<?php echo esc_url(admin_url('admin.php?page=ccat-knowledge')); ?>">Review Knowledge Base</a></p>
    <form id="cc12-query"><input type="hidden" name="trial_session" value="<?php echo esc_attr(wp_generate_uuid4()); ?>">
    <label>Visitor question<textarea name="q" maxlength="1000" required rows="2" placeholder="What would a visitor ask?"></textarea></label>
    <div class="cat-grid">
    <?php foreach(['page'=>'Current page','why'=>'Why wasn’t this page used?'] as $k=>$label): ?>
    <label><?php echo esc_html($label); ?><select name="<?php echo $k; ?>"><option value="">No page selected</option>
    <?php foreach($pages as $p) echo '<option value="'.esc_attr($p['url']).'">'.esc_html($p['title'].' · '.wp_parse_url($p['url'],PHP_URL_PATH)).'</option>'; ?>
    </select></label><?php endforeach; ?></div>
    <label class="cat-toggle"><input type="checkbox" name="pin">Retry with the selected evidence page prioritized</label>
    <details><summary>Optional follow-up context</summary><p>Enter a synthetic previous turn to test references. It is never treated as evidence.</p>
    <div class="cat-grid"><label>Prior question<input name="previous" maxlength="450"></label><label>Prior answer<textarea rows="2" name="answer" maxlength="700"></textarea></label></div></details>
    <div class="cat-row"><div><button type="submit" name="operation" value="search" class="button">Search only</button> <button type="submit" name="operation" value="run" class="button button-primary">Test with OpenAI</button></div>
    <button type="reset" class="button">Reset test</button></div>
    </form><details><summary>Check excluded page titles</summary><?php foreach($inventory as $info)if(!in_array('Searchable',$info['tags'],true))echo '<p>'.esc_html($info['title'].' · '.$info['reason']).'</p>'; ?></details><p role="status" id="cc12-state"></p><div id="cc12-output"></div></section></div>
    <?php
}
function ccat12_trial($input,$thread=null,$override=null,$front=false) {
    if(!current_user_can('manage_options')) return new WP_Error('access','Administrator access required.');
    $op=$input['operation']??'search';
    if(!empty($input['compare']))return new WP_Error('mode','Reload Testing to use AI-led.');
    $bot=ccat_bot_id();$c=ccat_site_config();$c['lab']=true;
    // Only the editor can supply a draft correction for its pre-approval evidence check.
    // Ordinary questions, replays and website previews all run the visitor workflow.
    $direct=$override===null;
    $q=sanitize_textarea_field($input['q']??'');$prior=sanitize_text_field($input['previous']??'');$answer=sanitize_textarea_field($input['answer']??'');
    if(!$q || strlen($q)>2000 || strlen($prior.$answer)>2200) return new WP_Error('size','Use a short test question.');
    // The current preview turn receives the same local refusal as the public
    // widget. Never pass protected test context or correction drafts to AI.
    foreach($direct && $front?[$prior,$answer]:[$q,$prior,$answer] as $text) if(ccat_sensitive($text) || ccat281_private($text) || (ccat_protected_request($text) && !($direct && ccat281_intent($text)))) return new WP_Error('privacy','Private or protected information cannot be tested here.');
    $history=$prior?[(object)['question'=>$prior,'answer'=>$answer,'gap'=>'','dialogue'=>str_ends_with($answer,'?')?'ask':'answered']]:[];
    if($thread!==null)$history=$thread;
    $history=ccat18_history($history,$q);
    if($override!==null)$c['draft_rule']=$override;
    $pages=ccat_pages($bot);$current=in_array($input['page']??'',$pages,true)?$input['page']:'';
    $why=in_array($input['why']??'',$pages,true)?$input['why']:'';
    if(!empty($input['pin']) && !$why) return new WP_Error('pin','Select an evidence page first.');
    $start=microtime(true);$GLOBALS['ccat_trace110']=['calls'=>0,'prompt'=>0,'completion'=>0];
    unset($GLOBALS['ccat_lab_context'],$GLOBALS['ccat_lab_draft'],$GLOBALS['ccat_lab_rank'],$GLOBALS['ccat_lab_pages']);
    if($direct) {
        ccat_trace('mode',ccat15_mode_name($c));
        $local=ccat15_screen($q,$bot,$c);
    }else{
        $local=ccat_local_reply($q,$c);
        $plan=ccat_dialogue_plan($q,ccat_locations($c['locations'])?:[],$history,$current);
        $local=$local??ccat12_disambiguate($plan,$history,$c)??ccat_route_request($plan,ccat_locations($c['locations'])?:[],$c);
    }
    if($local && $override!==null) return new WP_Error('route','Local action or clarification. Test the resolved factual question instead.');
    $res=['Standard response'=>''];
    if($local) {
        $routes=ccat281_widget_routes($bot,$c,null,$front);
        $res['Route']='Handled locally. No model request.';
        foreach(explode('+',$local['action']) as $group)foreach($routes[$group]??[] as $action=>$route) $res['Route'].="\n".$action.' '.($route['href']?:'Contact form');
        $reply=$local;
    } else {
        $res['Standard response']='Search only · no model call';
        $reply=ccat_response('');
        if($direct) {
            $prepared=ccat21_prepare($bot,$q,$current,$history,!empty($input['pin'])?$why:'',$c);
            $rank=$prepared['rank'];$sources=$prepared['input']['sources'];
            if($op==='run'){
                $token=ccat_token();if(!$token || !$c['model']) return new WP_Error('model','Check the saved key and model.');
                $reply=ccat21_answer($prepared,$c,$token);
                if(is_wp_error($reply))return $reply;
                $sources+=($GLOBALS['ccat_lab_pages']??[]);
                unset($GLOBALS['ccat_lab_pages']);
            }
        }else{
            // An unpublished custom correction must still pass its evidence review.
            [$website,$docs]=ccat12_sources($bot,$plan,$current,$c,!empty($input['pin'])?$why:'',$op==='run'?ccat_token():'');
            $rank=$GLOBALS['ccat_lab_rank'];
            $faq=trim(wp_strip_all_tags(get_post_field('post_content',$bot,'raw')));
            $guide=get_post_meta($bot,'_ccat_instructions',true);
            if($op==='run') {
                $token=ccat_token();if(!$token || !$c['model']) return new WP_Error('model','Check the saved key and model.');
                $reply=$c['calendar_reply']??$c['link_reply']??null;
                if(!$reply && ($website || $faq || $docs) && !ccat_reserve($bot,$c['limit'])) return new WP_Error('budget','Daily request limit reached.');
                $c['business_name']=get_the_title($bot);
                $reply??=ccat_grounded_answer($q,$current,$plan['history'],$website,$faq,$guide,$c,$token,$docs,$plan);
                $reply=ccat_finish_dialogue(ccat20_help($reply,$c['route20']??[],$bot),$plan,$c);
            }
            $context=$GLOBALS['ccat_lab_context']??[];
            $sources=$context['sources']??ccat_source_map($faq,$website,$docs);
        }
        if(isset($GLOBALS['ccat_trace110']['documents']))$res['Google Docs & Sheets']=$GLOBALS['ccat_trace110']['documents'];
        if($why && $direct){
            $res['Page check']=!isset($rank['pages'][$why])?'Unavailable or excluded. Review Knowledge Base.':
                (in_array($why,array_column($sources,'page'),true)?'Full page included':($op==='run'?'In directory · no full page sent':'In directory · model selection runs only on a live test'));
        }
        $res['Approved directory']=implode("\n",array_map(static fn($row)=>$row['title'].' · '.$row['why'].' · '.round($row['score'],1).' · '.$row['url'],$rank['pages']));
        $res['Evidence']=implode("\n\n",array_map(static fn($key,$s)=>$key.' · '.($s['page']??(str_starts_with($key,'F')?'FAQ':'Approved document'))."\n".ccat_mask($s['text'],false),array_keys($sources),array_values($sources)));
    }
    $reply=ccat18_check_reply($reply,$q,$c);
    if($reply['answer']!=='') $res['Standard response']=ccat_mask($reply['answer'],false);
    $res+=ccat_preview_trace($start,$c,$reply['event']??'',$reply);
    if($front) {
        $GLOBALS['ccat13_reply']=['answer'=>$reply['answer'],'choices'=>$reply['choices']??[],'action'=>$reply['action']??'','titles'=>ccat280_titles($bot,$reply['answer']),'gap'=>$reply['gap']??'','dialogue'=>$reply['dialogue']??'answered']+array_intersect_key($reply,['portal'=>true]);
    }
    return array_filter($res,'strlen');
}
add_action('wp_ajax_ccat12_trial',function(){
    ccat_verify_admin();nocache_headers();
    $GLOBALS['ccat_testing_only']=true;
    try {
        $input=wp_unslash($_POST);
        $out=ccat12_trial($input);
        if(($input['operation']??'')==='run'){
            ccat16_log_test('Testing page',$input['trial_session']??'',sanitize_textarea_field($input['q']??''),$input['page']??'',$out);
        }
    }
    finally {unset($GLOBALS['ccat_testing_only'],$GLOBALS['ccat_lab_context'],$GLOBALS['ccat_lab_draft'],$GLOBALS['ccat_lab_rank'],$GLOBALS['ccat_trace110']);}
    if(is_wp_error($out)) wp_send_json_error($out->get_error_message());
    $out['titles']=ccat280_titles(ccat_bot_id(),$out['Standard response']??'');
    wp_send_json_success($out);
});
