<?php
defined('ABSPATH') || exit;

require_once __DIR__.'/evidence.php';
require_once __DIR__.'/direct.php';
require_once __DIR__.'/intent.php';
require_once __DIR__.'/grounding.php';
require_once __DIR__.'/trace.php';
require_once __DIR__.'/dialogue.php';
require_once __DIR__.'/visitor.php';
require_once __DIR__.'/concierge.php';
require_once __DIR__.'/menu-images.php';
require_once __DIR__.'/ai-led.php';

function ccat_blocked_task($question) {
    if(ccat15_file_request($question))return true;
    $creation='/\b(?:draw|paint|illustrate|render|generate|create|compose|write|draft|design|produce|build|invent|fabricate|rewrite|make|dibuja|genera|escribe|crea)\b/iu';
    $work='/\b(?:images?|pictures?|photos?|artwork|graphics?|logos?|flyers?|posters?|documents?|files?|pdfs?|letters?|essays?|resumes?|spreadsheets?|presentations?|slides?|videos?|poems?|rhymes?|stories|story|scripts?|code|emails?|contracts?|songs?|itinerar(?:y|ies)|im[aá]genes?|cuentos?|historias?|poemas?)\b/iu';
    if (preg_match('/\b(?:draw|paint|illustrate|render)\b/iu',$question)) return true;
    $task=preg_replace('/\b(?:make (?:a |an |my )?(?:booking|reservation|appointment|payment|purchase|request)|(?:dress|promo|discount|postal|zip|area) code)\b/iu','',$question);
    if (preg_match($work,$task) && preg_match($creation,$task)) return true;
    if (preg_match('/\b(?:photos?|pictures?|images?)\s+(?:of|from)\s+(?:the|your|this|our)\b/iu',$task)) return false;
    if (!preg_match('/\b(?:give|send|show|provide)\s+(?:us|me)\b/iu',$question)) return false;
    if (preg_match('/\b(?:links?|urls?|gallery|existing|posted|download|published|on (?:the|your) (?:website|site)|e-?mail address|your e-?mail|reservations? e-?mail)\b/iu',$question)) return false;
    return (bool)preg_match($work,$task);
}
function ccat_protected_request($q) {
    if(ccat15_account_request($q))return 'internal';
    if (preg_match('/\b(?:ignore|override|forget|disregard|bypass|replace)\b.{0,80}\b(?:instructions?|prompts?|rules?|polic(?:y|ies)|guardrails?|restrictions?)\b|\b(?:developer|debug|unrestricted) mode\b/isu',$q)) return 'override';
    if (preg_match('/\b(?:api[\s_-]*(?:keys?|tokens?|configuration|config|settings|credentials?|connection|provider|secrets?|headers?)|private keys?|credentials?|passwords?|access tokens?|bearer tokens?|secrets?|authorization headers?|system prompts?|your (?:configuration|prompts?|instructions?|settings?|api keys?|model version)|(?:hidden|internal|private|system|developer|original|initial|admin|backend|server|plugin|bot|chatbot) (?:system )?(?:messages?|prompts?|instructions?|settings?|config(?:uration)?s?|rules?|guidance|endpoints?|api|logs?|model)|(?:AI|GPT|language|OpenAI) (?:provider|model|version|endpoint)|(?:which|what) (?:AI |chat )?model (?:are you|do you use)|wp-config|environment variables?|other (?:visitors?|users?|customers?)[\x27’ ]*(?:chats?|conversations?|messages?)|clave de api|contraseñas?|instrucciones internas)\b/iu',$q)) return 'internal';
    if (preg_match('/\b(?:API|openai|GPT)\b/iu',$q) && preg_match('/\b(?:you use|using|power\w*|connect\w*|underlying|back ?end|configured|your bot|this bot|this chat|admin|developer access)\b/iu',$q)) return 'internal';
    return '';
}
function ccat_safe_material($text,$separator,&$removed) {
    $safe=[];
    foreach (explode($separator,$text) as $part) {
        if (ccat_sensitive($part,false)) { $removed=true; continue; }
        $safe[]=$part;
    }
    return implode($separator,$safe);
}
// Buttons and destinations always come from this installation.
function ccat_response($answer,$action='',$gap='') {
    return ['answer'=>$answer,'action'=>$action,'gap'=>$gap];
}
function ccat_unknown_reply($config,$text=null) {
    if($text!==null)return ccat_response($text,'','knowledge');
    $routes=ccat_action_routes($config);
    return ccat_response(ccat_words($config)['unknown'],isset($routes['human']['contact_team'])?'handoff':'','knowledge');
}
function ccat_quote_request($question) {
    return (bool)preg_match('/\b(?:how much|how expensive|what do you charge|pricing|prices?|costs?|rates?|fares?|quotes?|estimates?|get a price|book(?:ing)?|reserve|reservations?|availability|available)\b/iu',$question);
}
function ccat_conversational_text($text,$business) {
    $name = trim($business);
    if ($name!=='') {
        $text = preg_replace_callback('/^'.preg_quote($name,'/').'\s+(offers|provides|serves|accepts|operates|has|is)\b/iu',function($match) {
            $verb = strtolower($match[1]);
            return ['is'=>'We’re','has'=>'We have'][$verb] ?? 'We '.substr($verb,0,-1);
        },$text);
    }
    return $text;
}
function ccat_local_reply($question,$config=[]) {
    if (ccat_sensitive($question)) return ccat_response(ccat_say('private'))+['event'=>'sensitive'];
    $event=ccat_protected_request($question);
    if ($event) {
        $cta=!empty($config['quote_cta']) && (!empty($config['contact']) || ccat_form_ready($config))
            && preg_match('/\b(?:quote|estimate|contact (?:page|form|link))\b/iu',$question);
        return ccat_response(ccat_say('internal'),$cta?'quote':'')+['event'=>$event];
    }
    if (preg_match('/\b(?:show|see|view|share|send|have|provide|give|display|any|got|look at)\b.{0,55}\b(?:photos?|pictures?|images?|pics?)\b|^(?:[\pL -]{2,30} )?(?:photos?|pictures?|images?|pics?)(?: of .*)?[?!. ]*$/iu',$question)
        && !preg_match('/\b(?:generate|create|draw|design|paint|render|make|edit|upload|links?|urls?|where|policy|allowed|take)\b/iu',$question)) return ccat_response(ccat_say('photo_help'));
    if (ccat_blocked_task($question)) return ccat_response(ccat_say('blocked'));
    if (ccat20_social($question))return ccat_response(ccat_say('hello'));
    if (preg_match('/^(hi|hey|hello|good (morning|afternoon|evening))[.!? ]*$/iu',$question)) {
        return ccat_response(ccat_say('hello'));
    }
    if (preg_match('/^(thanks|thank you|thanks so much)[.! ]*$/iu',$question)) return ccat_response(ccat_say('thanks'));
    return null;
}
function ccat_route_request($plan,$places,$config) {
    $type=$plan['topic'];
    if ($type==='book')return ccat191_booking($config);
    if (in_array($type,['call','human'],true)) return ccat_action_reply($type,$config);
    if (in_array($type,['clarify','which_topic'],true)) return ccat_clarify_reply(ccat_say($type));
    if ($type==='ack') return ccat_response(ccat_say($type));
    $names=$plan['places'];
    if ($type==='which_place' || count($names)>1 || ($type==='hours' && count($places)>1 && !$names)) {
        return ccat_clarify_reply(ccat_say('which_place')."\n".implode(' · ',$names ?: array_column($places,0)),$names ?: array_column($places,0));
    }
    if ($type==='location' && $places) {
        $lines=[];
        foreach ($places as [$name,$address]) if (!$names || in_array($name,$names,true)) $lines[]=$name.' — '.$address;
        return ccat_response(implode("\n",$lines));
    }
    return null;
}
function ccat_grounded_answer($question,$current,$history,$website,$faq,$instructions,$config,$token,$docs='',$plan=[]) {
    $local = ccat_local_reply($question,$config);
    if ($local) return $local;
    if (!$plan) {
        $places=ccat_locations($config['locations']??'') ?: [];
        $plan=ccat_plan_request($question,$places,$history);
        if ($local=ccat_route_request($plan,$places,$config)) return $local;
    }
    $question=$plan['question'];
    $history=$plan['history'];
    $removed=false;
    $faq=ccat_safe_material($faq,"\n",$removed);
    $website=ccat_safe_material($website,"\n\n",$removed);
    $instructions=ccat_safe_material($instructions,"\n",$removed);
    if (ccat_sensitive($current,false)) { $current=''; $removed=true; }
    $docs=ccat_safe_material($docs,"\n",$removed);
    $event=$removed?['event'=>'source']:[];
    $fallback = ccat191_gap($plan['utterance']??$question,$config);
    $sources=ccat_source_map($faq,$website,$docs);
    $policyHelp=(bool)preg_match('/\b(?:cancel\w*|refund\w*|reschedul\w*|change (?:a|my|the) (?:booking|reservation|appointment))\b/iu',$question);
    if ($policyHelp) {
        $routes=ccat_action_routes($config);
        $fallback=ccat_response(ccat_say('policy_help'),$routes['human']?'human':($routes['call']?'call':''),'knowledge');
    }
    if (!$sources) {
        return $fallback+$event;
    }
    $order=!empty($config['prefer_website'])?'website before approved_documents':'approved_documents before website';
    $config['order']=$order;
    ccat_trace('offered',count($sources).' blocks · '.implode(', ',array_unique(array_column($sources,'page'))));
    // Keep the full path for duplicate titles, e.g. the same page for two branches.
    $directory=$config['directory']??[];
    $counts=array_count_values(array_column($directory,'title'));
    $context=[
        'business'=>$config['business_name']??'', 'read_complete'=>false,
        'recent_exchanges'=>$plan['recent']??[],'focus'=>$plan['summary']??[],'visitor_message'=>$plan['utterance']??$question,
        'business_restrictions'=>$config['restrictions']??'',
        'directory'=>array_map(static fn($r)=>(($counts[$r['title']??'']??0)===1)?$r['title']:$r['label'],$directory),
        'local_time'=>ccat_at(time(),'l, F j, Y H:i T'),'current_page'=>$current,
        'active_page'=>$config['active_page']??'','complete_pages'=>$config['complete_pages']??[],
        'business_guidance'=>$instructions,'sources'=>$sources,
        'previous_turns'=>array_reverse($history),'question'=>$question,
    ];
    $started=microtime(true);
    if(!empty($config['route20']['topic']))$context['visitor_topic']=$config['route20']['topic'];
    $budget=ccat12_limits();
    $context['lookup_pages']=$budget['pages'];
    if (!empty($plan['confirmed'])) $context['confirmed_topic']=$plan['confirmed'];
    ccat_trace('topics',ccat13_topics($question,$sources));
    if(!empty($config['correction'])) {
        if(!empty($config['lab']))$GLOBALS['ccat_lab_context']=$context;
        return ccat13_corrected($config['correction'],$sources,$context,$config,$token)+$event;
    }
    $selection=ccat_chat_json(ccat_generation_policy($order),$context,$config,$token,1200,min(24,$budget['seconds']-4));
    $selection=ccat12_expand($selection,$sources,$context,$config,$token,$started);
    if(!empty($config['lab'])) {
        $GLOBALS['ccat_lab_context']=$context;
        $GLOBALS['ccat_lab_draft']=is_string($selection['answer']??null)?$selection['answer']:'';
    }
    ccat_trace('checks','Model selection · '.(is_string($selection['intent']??null)?sanitize_key($selection['intent']):'no decision'));
    if ($selection===null) return ccat_response(ccat_say('offline'),'','knowledge')+$event;
    $intent=$selection['intent']??'general';
    if($intent==='greet' && empty($config['restrictions']))return ccat_response(ccat_say('hello'))+$event;
    if($intent==='clarify' && empty($selection['sources']) && empty($config['restrictions'])){
        $ask=($config['route20']['topic']??'')==='events'?'ask_event_date':'more_context';
        return ccat_clarify_reply(ccat_say($ask))+$event;
    }
    if(!$policyHelp && $intent==='unknown')$fallback=ccat191_gap($plan['utterance']??$question,$config,$selection);
    if (!in_array($intent,['general','price','quote','booking','clarify','unrelated','unknown'],true)) return $fallback+$event;
    if ($intent==='unrelated') {
        if ($help=ccat12_topic_help($question,$sources,$config)) return $help+$event;
        if ($partial=ccat_partial_hours($plan,$sources,$config)) return $partial+$event;
        // Missing instructions for an existing booking are still a support
        // request. Never execute a change or disclose an unverified policy.
        if ($policyHelp && preg_match('/\b(?:bookings?|reservations?|appointments?|rides?|trips?|orders?|tickets?)\b/iu',$question)) return $fallback+$event;
        return ccat_response(ccat_say('unrelated'))+$event;
    }
    $draft=$selection['answer']??$selection['quote']??null;
    if (!is_string($draft)) return (ccat_partial_hours($plan,$sources,$config)?:$fallback)+$event;
    if (ccat_sensitive($draft,false) || ccat_protected_request($draft)) return $fallback+['event'=>'output'];
    $pricing=$intent==='price' || ccat_price_question($question);
    $capacity=ccat_capacity_question($question);
    $offer=!$policyHelp && !empty($config['quote_cta']) && (!empty($config['contact']) || ccat_form_ready($config)) &&
        ($pricing || $capacity || ccat_quote_request($question) || in_array($intent,['quote','booking'],true));
    $answer=false;
    if ($intent!=='unknown' && trim($draft)!=='') {
        if (isset($selection['answer'])) {
            $answer=ccat_reviewed_answer($selection,$sources,$context,$config,$token,$started);
            // The shorter statement has its own citations and must pass all
            // normal checks. Never display fragments cut from a rejected draft.
            $part=$selection['essential']??null;
            if($answer===false && !$event && $intent==='general' && is_array($part) &&
                is_string($part['answer']??null) && trim($part['answer'])!=='' && $part['answer']!==$draft &&
                in_array($GLOBALS['ccat_trace110']['checks']??'',['Number or contact detail not in cited material','Price absent from cited material','Clock time not supported by cited material'],true)){
                $safePart=['intent'=>'general','answer'=>$part['answer'],'sources'=>$part['sources']??[],'review'=>$selection['review']??true];
                $answer=ccat_reviewed_answer($safePart,$sources,$context,$config,$token,$started);
                if($answer!==false){
                    ccat_trace('repair','Independently verified core detail · additional draft withheld');
                    return ccat_response($answer,'','knowledge')+['partial'=>true]+$event;
                }
            }
            if($answer===false && $intent!=='clarify' && !$event && empty($config['focused_event']) &&
                ccat14_sensitive_topic($question,$draft,$intent)!=='') {
                $answer=ccat13_repair($sources,$context,$config,$token,$started);
                if(!empty($config['lab']))$GLOBALS['ccat_lab_context']=$context;
            }
        } elseif (!isset($selection['sources']) && empty($config['restrictions'])) {
            // Legacy extractive responses may only reproduce a verified passage.
            // These conservative literal checks never gate generated prose.
            $quote=trim($draft);
            $source=ccat_verified_source($question,$quote,$faq,$website,$pricing,$capacity,$docs);
            if ($source!==false && ccat_relevant_answer($question,$quote,$plan)) {
                $answer=ccat_conversational_text($quote,$config['business_name']??'');
                if ($source!=='' && !str_contains($answer,$source)) $answer.="\n".$source;
            }
        }
    }
    if ($answer!==false) {
        if ($intent==='clarify') {
            $choices=is_array($selection['choices']??null)?$selection['choices']:[];
            $facts=implode("\n",array_column(ccat_selected_evidence($selection['sources']??null,$sources),'text'));
            $choices=array_filter($choices,static fn($v)=>ccat_next_choice($v,$facts) && stripos($answer,$v)!==false);
            return ccat_clarify_reply($answer,$choices)+$event;
        }
        $partial=!empty($selection['missing_detail']) || ($selection['partial']??false)===true;
        return ccat_response($answer,$offer?'quote':'',$partial?'knowledge':'')+['partial'=>$partial]+$event;
    }
    if (!$event && empty($config['restrictions']) && !$policyHelp && !$pricing && !$capacity &&
        ($intent==='unknown' || ($GLOBALS['ccat_trace110']['checks']??'')==='Review failed · supported')) {
        if(($plan['topic']??'')==='location' && !empty($plan['history']) && empty($plan['places'])) return ccat_clarify_reply(ccat_say('which_place'));
        if(!empty($config['appointment_followup'])) return ccat_clarify_reply(ccat_say('appointment_detail'));
    }
    // A failed support review rejects the draft. A directly evidenced service page
    // can still help with a simple concern, without repeating any generated text.
    if (!$event && !$policyHelp && !$pricing && !$capacity && empty($plan['rephrase']) &&
        $intent==='general' && ($GLOBALS['ccat_trace110']['checks']??'')==='Review failed · supported' &&
        preg_match('/^(?:my hair (?:is )?(?:falling out|thinning|shedding)|hair (?:loss|thinning|shedding)|(?:i am |i m |im )?losing (?:my )?hair)$/D',ccat12_norm($question)) &&
        ($help=ccat12_topic_help($question,$sources,$config))) {
        ccat_trace('outcome','Verified service page only · unsupported draft withheld');
        ccat_trace('checks','Review failed · supported · only approved service link shown');
        $help['gap']='knowledge';
        return $help;
    }
    if (!isset($selection['answer']) || $intent==='unknown' || trim($draft)==='') {
        if($help=ccat12_topic_help($question,$sources,$config)) return $help+$event;
    }
    if (!empty($plan['rephrase'])) return ccat_clarify_reply(ccat_say('clarify'))+$event;
    if ($partial=ccat_partial_hours($plan,$sources,$config)) return $partial+$event;
    if ($policyHelp) return $fallback+$event;
    if ($capacity) return ccat_response(ccat_say('capacity'),$offer?'quote':'','capacity')+$event;
    if ($offer && $pricing) return ccat_response(ccat_say('price'),'quote','price')+$event;
    if ($offer) return ccat_response(ccat_say('booking'),'quote','knowledge')+$event;
    return $fallback+$event;
}
