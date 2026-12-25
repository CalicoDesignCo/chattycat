<?php
defined('ABSPATH') || exit;

function ccat_history($bot,$session,$preview,$direct=false) {
    global $wpdb;
    $turns=ccat_table(); $metrics=ccat_activity();
    if (get_option('ccat_metric_schema')!=='4') return [];
    $rows=$wpdb->get_results($wpdb->prepare("SELECT t.question,t.answer,m.gap,m.dialogue
        FROM $turns t INNER JOIN $metrics m ON m.turn_id=t.id
        WHERE t.bot=%d AND t.session=%s AND m.preview=%d ORDER BY t.id DESC LIMIT 10",$bot,$session,(int)$preview));
    if($direct)return ccat13_history(array_reverse(array_map(static fn($r)=>(array)$r,$rows)));
    $safe=[];$bytes=0;
    foreach ($rows as $r) {
        if (ccat_sensitive($r->question) || ccat_sensitive($r->answer,false) || ccat_blocked_task($r->question) ||
            ccat_protected_request($r->question) || ccat_protected_request($r->answer)) break;
        $bytes+=strlen($r->question.$r->answer);
        if ($bytes>12000) break;
        $safe[]=$r;
    }
    return $safe;
}
function ccat_dialogue_plan($q,$places,$history,$current) {
    $p=ccat_plan_request($q,$places,$history);
    $last=$history[0]??null;
    $pending=0;
    foreach ($history as $turn) {
        if ($turn->dialogue!=='ask') break;
        $pending++;
    }
    $linked=$last && preg_match('/^(?:and )?(?:(?:how much|what (?:does|would) (?:it|that) cost|how long|what price|what (?:is|are) (?:the )?(?:cost|prices?|rates?)|price|cost|is (?:that|it) available)(?: (?:is (?:it|that)|does (?:that|it) (?:cost|take)|for (?:it|that)|please))?|what about (?:the )?(?:price|cost|that|it)|can you explain that)[?!. ]*$/iu',$q);
    if ($last && !$pending && ccat15_link_request($q)) {
        $linked=true;
        $p['link_request']=true;
    }
    if ($linked && in_array(ccat_request_type($last->question),['fact','hours','location'],true)) {
        $p['question']=$q.' (regarding '.wp_html_excerpt($last->question,200).')';
        $p['topic']='fact'; $p['history']=[$last];
    }
    if ($p['topic']==='which_topic' && !$p['history'] && $last && !$pending && !ccat_local_reply($last->question)) {
        $p['topic']='fact';$p['history']=[$last];
    }
    // Only rephrase a previous verified answer. Keep a direct request for
    // clarification available when there is no fact to explain.
    if ($p['topic']==='clarify' && $last && $last->dialogue==='answered' &&
        preg_match('/\b(?:explain|clarify|what do you mean)\b/iu',$q) &&
        in_array(ccat_request_type($last->question),['hours','fact'],true)) {
        $p['question']=$last->question;
        $p['topic']='fact';$p['history']=[$last];$p['rephrase']=true;
    }
    if ($pending && $last && $p['topic']==='fact' && !$p['history'] &&
        preg_match('/^[\pL\d &’\x27-]{2,45}$/uD',$q) && stripos($last->answer,$q)!==false) {
        $p['history']=[$last];
        $p['question']=$q.' · '.wp_html_excerpt($last->question,180);
    }
    $p['pending']=$pending;
    $p['utterance']=$q;
    $p['recent']=array_reverse(array_map(static fn($r)=>['question'=>$r->question,'answer'=>$r->answer],$history));
    $p['history']=array_map(static fn($r)=>(object)['question'=>$r->question,'answer'=>$r->answer],$p['history']);
    preg_match(ccat_day_pattern(),$p['question'],$day);
    $p['summary']=['topic'=>$p['topic'],'branch'=>$p['places'],'day'=>$day[0]??'','page'=>$current,
        'focused_request'=>$p['question'],'clarifications'=>$pending,'last_unresolved'=>!empty($last->gap)||$pending>0,
        'previous_interest'=>$last?wp_html_excerpt($last->question,180):'','availability_confirmed'=>false];
    ccat_trace('resolved',$p['topic'].' · '.$p['question']);
    ccat_trace('context',count($history).' recent exchanges · '.($current?:'No selected current page').($last?' · Last question: '.wp_html_excerpt($last->question,120):''));
    return $p;
}
function ccat_next_choice($label,$sourceText) {
    if (!is_string($label) || !preg_match('/^[\pL\pN][\pL\pN &’\x27-]{0,42}$/uD',$label)) return false;
    return !ccat_sensitive($label) && !ccat_protected_request($label) && !ccat_blocked_task($label)
        && stripos($sourceText,$label)!==false;
}
function ccat_clarify_reply($text,$choices=[]) {
    return ccat_response($text)+['dialogue'=>'ask','choices'=>array_values(array_unique(array_slice($choices,0,5)))];
}
function ccat_stuck($config) {
    $r=ccat_action_routes($config);
    $reply=ccat_unknown_reply($config);
    if(!$reply['action'])$reply['action']=$r['human']?'human':($r['call']?'call':'');
    return $reply+['dialogue'=>'escalated'];
}
function ccat_finish_dialogue($reply,$plan,$config) {
    if (($reply['dialogue']??'')==='ask' && ($plan['pending']??0)>=2) return ccat_stuck($config);
    if (!empty($reply['gap']) && ($plan['pending']??0)>0 && !$reply['action']) return ccat_stuck($config);
    return $reply;
}
// Never infer an opening time from an appointment rule.
function ccat_partial_hours($plan,$sources,$config) {
    if (($plan['topic']??'')!=='hours' || !empty($config['restrictions']) ||
        !preg_match(ccat_day_pattern(),$plan['question'])) return false;
    $match=ccat_search_terms(preg_replace('/\b(?:the|at|on|do|are|is|open|closed|opening|close|closing|hours?|business|time|this|next|location|branch|please)\b/iu','',preg_replace(ccat_day_pattern(),'',$plan['question'])));
    $match=array_filter($match,static fn($s)=>strlen($s)>2);
    if (!$match) return false;
    $pages=[];
    foreach ($sources as $s) {
        if (empty($s['page'])) continue;
        $path=strtolower(urldecode(wp_parse_url($s['page'],PHP_URL_PATH)?:''));
        foreach ($match as $term) if (!preg_match('/(?<![\pL\d])'.preg_quote($term,'/').'(?![\pL\d])/iu',$path)) continue 2;
        $pages[$s['page']][]=$s['text'];
    }
    if (count($pages)!==1) return false;
    foreach (reset($pages) as $line) if (preg_match('/^by appointment only(?:[.,!\s]|$)/iu',$line) &&
        !preg_match('/\b(?:except|excluding|unless|only on|but|during|from|until|for|weekdays?|weekends?)\b/iu',$line)
        && !preg_match(ccat_day_pattern(),$line)) {
        ccat_trace('outcome','Partial answer · explicit appointment rule');
        ccat_trace('selected',array_key_first($pages));
        return ccat_response(ccat_say('partial_hours')."\n".array_key_first($pages),'','hours');
    }
    return false;
}
