<?php
defined('ABSPATH') || exit;

// Only an explicitly low-risk, well-formed answer can finish without a second call.
// These tests inspect the resolved request AND the draft. A model cannot turn them off.
function ccat14_sensitive_topic($question,$answer,$intent) {
    $text=$question."\n".$answer;
    if(in_array($intent,['price','quote'],true) || ccat_price_question($text) ||
        preg_match('/[$€£¥]|\b(?:charges?|quotes?|estimates?|per person|pay(?:ments?|ing)?|billing|financing|gratuity|savings?|coupon|per unit|starting at|discounted|afford\w*|precio\w*|cu[aá]nto cuesta|tarifas?)\b/iu',$text))return 'Pricing';
    if(ccat_policy_question($text) || preg_match('/\b(?:terms?|rules?|may i bring|can i bring|reschedul\w*|'.
            'changes? to|insurance|age limit|late arrival|no[- ]show|nonrefundable|must|prohibit\w*|'.
            'mandatory|pol[ií]tica\w*|reembols\w*)\b/iu',$text))return 'Policy';
    if($intent==='booking' || ccat_capacity_question($text) || preg_match(ccat_day_pattern(),$text) ||
        preg_match('/\b(?:availab\w*|hours?|opening times?|when (?:can|will|do|does)|open(?:ing)?s?|'.
            'clos(?:e|ed|ing)|slots?|in stock|sold out|walk[- ]?ins?|appointments?|reservations?|book(?:ing|'.
            'ed)?|schedul\w*|waitlist|next week|right now|tonight|disponib\w*|horario\w*)\b/iu',$text))return 'Availability or capacity';
    if(preg_match('/\b(?:medica\w*|health|remed\w*|treatments?|drug\w*|supplements?|drinking alcohol|'.
            'migraine\w*|diabet\w*|cancer\w*|effectiveness|efficacy|how long (?:do|does|will) [^\r\n]{0,45}last|'.
            'results? (?:may|will|in|after|last)|suitable|candidates?|post[- ]?op|anesthe\w*|diagnos\w*|'.
            'biops\w*|pills?|blood|filler\w*|tox|prescri\w*|dos(?:e|age|ing)s?|meds?|pregnan\w*|nursing|'.
            'breastfeed\w*|allerg\w*|contraindic\w*|symptoms?|emergenc\w*|diseas\w*|infect\w*|bleeding|'.
            'injur\w*|swoll\w*|swelling|rash|chest pain|hurts?|pain\w*|safe(?:ty|ly)?|unsafe|side effects?|'.
            'adverse|complications?|risks?|recover\w*|aftercare|heal\w*|cures?|therap\w*|surgery|surgical|'.
            'patients?|clinician|doctor|dermatolog\w*|inject\w*|hormon\w*|treats?|prevents?|fda|botox|'.
            'dysport|neurotoxin\w*|menopaus\w*|hair (?:loss|restoration|thinning|shedding|is falling|'.
            'falling)|losing (?:my )?hair|should i (?:get|take|use|have)|(?:right|suitable|recommended|'.
            'best) for me|am i a candidate|do i have|puedo tomar|embaraz\w*|s[ií]ntomas?|tratamiento\w*|'.
            'dosis|dolor)\b/iu',$text))return 'Health or safety';
    return '';
}

// Weak matches go to the reviewer, never straight to a canned refusal.
// Overlap is a routing signal, not a guarantee of factual accuracy.
function ccat14_review_reason($result,$selected,$context,$config) {
    if(!empty($context['repair']))return 'Revised answer';
    if(trim($config['restrictions']??'')!=='')return 'Site-specific restrictions';
    $q=$context['question'];
    $query=$q."\n".($context['visitor_message']??'');
    foreach($context['previous_turns']??[] as $turn) {
        $turn=(array)$turn;
        $query.="\n".($turn['question']??'');
    }
    $answer=$result['answer'];$intent=$result['intent']??'';
    $reason=ccat14_sensitive_topic($query,$answer,$intent);
    if($reason!=='')return $reason;
    if(!in_array($intent,['general','clarify'],true) || ($result['review']??null)!==false)return 'Model requested review or missing classification';
    if(preg_match('/\b(?:send|share|enter|provide|give|tell|type|need|collect|post|paste)\b.{0,45}\b(?:personal (?:data|'.
            'information)|full name|phone|e-?mail|home address|card number|date of birth|contact details)\b/iu',$answer))return 'Personal information';
    if(!empty($context['read_complete']))return 'Additional evidence requested';
    if(preg_match('/\b(?:always|never|everyone|everything|every|no one|doesn[’\x27]t|don[’\x27]t|cannot|can[’\x27]t|not|none|only|all)\b/iu',$answer))return 'Qualification or broad claim';
    $facts=implode("\n",array_column($selected,'text'));
    $words=static function($s){
        $v=ccat_fact_words(ccat12_norm($s));
        return array_values(array_filter(array_map(static fn($term)=>rtrim($term,'s'),$v),static fn($term)=>strlen($term)>=3));
    };
    $known=array_unique($words($facts));$said=array_unique($words($answer));
    $overlap=array_intersect($known,$said);
    if(!$overlap || count($overlap)*3<=count($said))return 'Uncertain evidence match';
    foreach(preg_split('/(?<=[.!?])\s+|\R/u',$answer) as $sentence){
        $claim=$words($sentence);
        if(count($claim)>=2 && !array_intersect($claim,$known))return 'Uncertain evidence match';
    }
    if($intent==='clarify' && !preg_match('/[?？]\s*$/u',$answer))return 'Clarification contains a claim';
    $topics=array_diff($words($q),['explain','describe','list','kind','type','option','please','detail','question']);
    if($topics && array_diff($topics,$known) && !ccat_relevant_answer($q,$facts,['topic'=>$context['focus']['topic']??'fact']))return 'Uncertain topic match';
    return '';
}

function ccat14_private_echo($answer,$context) {
    foreach(['business_restrictions','business_guidance'] as $field){
        foreach(preg_split('/\R/u',$context[$field]??'') as $line){
            $line=trim($line," \t#*-");
            if(strlen($line)>=16 && stripos($answer,$line)!==false)return true;
        }
    }
    return false;
}
