<?php
defined('ABSPATH') || exit;

// Recompute topic links from the current, approved source snapshots on each request.
function ccat13_bias($q,$type,$path,$title,$terms,$titleScore) {
    $article=preg_match('~/(?:news-and-blog|blog|resources?|articles?)/~i',$path) || in_array($type,['post','news-and-blog'],true);
    $service=preg_match('~/(?:services?|treatments?|programs?|peptides|products?)/~i',$path) || in_array($type,['service','services','product'],true);
    $educational=preg_match('/\b(?:do i have|symptoms?|signs|what happens|side effects?|research|risks?|blog|article|read about|learn more|difference between|science)\b/i',$q);
    $name=ccat12_norm($title);
    if(!$titleScore || !$terms) return [0,'Passage match'];
    $termMatch=false;
    foreach($terms as $word=>$weight) if(strlen((string)$word)>=3 && str_contains(' '.ccat12_norm($name.' '.$path).' ',' '.$word.' ')) {$termMatch=true;break;}
    if(!$termMatch) return [0,'Partial title'];
    if($educational && $article) return [preg_match('/^(?:what happens|what is|signs|understanding|guide)/',$name)?17:9,'Educational article'];
    if(!$educational && $service) return [13,'Service page'];
    if($article) return [0,'Supporting article'];
    return [0,'Title or path'];
}
function ccat13_topics($q,$sources) {
    $terms=ccat12_terms($q);$groups=[];
    foreach($sources as $key=>$source) {
        $text=' '.ccat12_norm($source['text'].' '.($source['page']??'')).' ';
        foreach($terms as $term=>$weight) if(strlen((string)$term)>=3 && str_contains($text,' '.$term.' ')) $groups[$term][]=$key;
    }
    $rows=[];
    foreach(array_slice($groups,0,12,true) as $term=>$keys) $rows[]=$term.' · '.implode(', ',array_slice($keys,0,16));
    return implode("\n",$rows)?:'No direct topic matches';
}
function ccat13_rules() {
    return get_option('ccat13_rules_'.ccat_bot_id(),[]);
}
function ccat13_signature($url) {
    if(!$url) return '';
    $bot=ccat_bot_id();
    if(!in_array($url,ccat_pages($bot),true))return '';
    $links=get_post_meta($bot,'_ccat_page_ids',true);$pid=$links[$url]??0;
    if(($pid && !ccat_visible_post($pid,$url)) || ccat_sensitive($url,false)) return '';
    $snap=get_post_meta($bot,ccat_source_key($url),true);
    if(empty($snap['success']) || empty($snap['text']) || !empty($snap['error']) || !ccat12_index_for($snap)['lines'])return '';
    if($pid && !empty($snap['revision']) && get_post_field('post_modified_gmt',$pid)!==$snap['revision'])return '';
    return hash('sha256',$url."\n".$snap['text']);
}
function ccat13_valid_rule($rule) {
    return !$rule['source'] || ($rule['signature']!=='' && hash_equals($rule['signature'],ccat13_signature($rule['source'])));
}
function ccat13_keys($rule) {
    return array_unique(array_filter(array_map('ccat12_norm',array_merge([$rule['question']],explode("\n",$rule['aliases'])))));
}
function ccat13_match($plan) {
    if(($plan['topic']??'')!=='fact')return [];
    $ask=ccat12_norm($plan['question']);
    if(!$ask || in_array($ask,['yes','no','ok','okay','sure','correct','nope','yep','that','it'],true))return [];
    $prev=ccat12_norm($plan['summary']['previous_interest']??'');
    $matches=[];
    foreach(ccat13_rules() as $key=>$rule) {
        if(empty($rule['on']) || !in_array($ask,ccat13_keys($rule),true))continue;
        if($rule['context']!=='' && ccat12_norm($rule['context'])!==$prev) continue;
        if(!ccat13_valid_rule($rule)) {ccat_trace('correction','Source changed or excluded · review required');continue;}
        $matches[$key]=$rule;
    }
    if(count($matches)>1) return ['ambiguous'=>true];
    return $matches?reset($matches):[];
}
// A correction is a reviewed answer candidate. The approved client copy is never treated as its own evidence.
function ccat13_corrected($rule,$sources,$context,$config,$token) {
    if(!empty($rule['ambiguous']))return ccat_clarify_reply(ccat_say('which_topic'));
    $pool=[];$scores=[];
    $terms=ccat12_terms($rule['answer'].' '.$rule['question']);
    foreach($sources as $k=>$row) {
        if($rule['source']!=='' && ($row['page']??'')!==$rule['source'])continue;
        $scores[$k]=ccat12_grade(ccat12_norm($row['text']),$terms);
    }
    arsort($scores);
    foreach(array_slice(array_keys($scores),0,8) as $key)$pool[$key]=$sources[$key];
    $name='Custom Correction · '.$rule['question'].' · revision '.$rule['rev'];
    ccat_trace('correction',$name);
    if(!$pool || !ccat_draft_safe($rule['answer'],$pool) || ccat14_private_echo($rule['answer'],$context)) {
        ccat_trace('review_path','Withheld before review');
        ccat_trace('checks','Correction or sources declined locally');
        return ccat_response(ccat_say('unknown'),'','knowledge');
    }
    ccat_trace('selected',implode(', ',array_keys($pool)).' '.$rule['source']);
    ccat_trace('review_path','Independent review · Custom Correction');
    if(!ccat_verify_draft($rule['answer'],$pool,$context,$config,$token,'general',min(12,ccat12_limits()['seconds']),true))
        return ccat_response(ccat_say('unknown'),'','knowledge');
    ccat_trace('outcome','Verified Custom Correction');
    return ccat_response($rule['source']?$rule['answer']."\n".$rule['source']:ccat15_linked($rule['answer'],$sources,[],$rule['question'],$config));
}
function ccat13_repair(&$sources,&$context,$config,$token,$start) {
    $trace=$GLOBALS['ccat_trace110']??[];$limits=ccat12_limits();
    if(($trace['checks']??'')!=='Review failed · supported' || !empty($trace['failure']))return false;
    if(!$limits['retry'] || !empty($context['read_complete']) || !empty($trace['retry']) || ($trace['calls']??0)>2) {
        ccat_trace('repair','No retry · second search disabled or already used');return false;
    }
    $left=static fn()=>(int)floor($limits['seconds']-(microtime(true)-$start));
    if($left()<6) {ccat_trace('repair','No retry · time budget');return false;}
    $q=$context['question'].' '.($trace['missing']??'');
    $skip=[];
    foreach($sources as $row)if(!empty($row['page']))$skip[$row['page']."\n".$row['text']]=1;
    $rank=ccat12_find(ccat_bot_id(),$q,$context['current_page'],'fact',true,'',$skip);
    $n=0;
    foreach(ccat_source_map('',$rank['text'],'') as $k=>$row) {
        if(($rank['pages'][$row['page']]['score']??0)<=0) continue;
        $sources['X'.$k]=$row;$n++;
    }
    if($left()<5){ccat_trace('repair','No retry · time budget');return false;}
    if(!ccat_reserve(ccat_bot_id(),$config['limit'])){ccat_trace('repair','No retry · daily limit');return false;}
    $context['sources']=$sources;$context['read_complete']=true;$context['directory']=[];
    $context['repair']='The first draft contained unsupported details. Use only supported facts. Omit unsupported claims, explicitly identify what cannot be confirmed and offer a focused follow-up. Use unknown if nothing relevant is supported.';
    ccat_trace('repair','First draft unsupported · '.$n.' additional passages · new review required');
    ccat_trace('offered',count($sources).' blocks · '.implode(', ',array_unique(array_column($sources,'page'))));
    $r=ccat_chat_json(ccat_generation_policy($config['order']),$context,$config,$token,1200,min(16,max(2,$left()-3)));
    if(!is_string($r['answer']??null) || !in_array($r['intent']??'',['general','price','booking','quote'],true))return false;
    $reply=ccat_reviewed_answer($r,$sources,$context,$config,$token,$start);
    if($reply!==false)ccat_trace('outcome','Verified revised answer');
    return $reply;
}
