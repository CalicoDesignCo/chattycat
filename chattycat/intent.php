<?php
defined('ABSPATH') || exit;

function ccat_request_type($q) {
    $text=trim(preg_replace('/\s+/u',' ',strtolower($q))," \t\n\r.!?");
    if(ccat191_ticket_request($text) && !preg_match('/\b(?:human|team|agent|someone|call|contact|speak)\b/',$text))return 'fact';
    if(preg_match('/\b(?:reservations?|tables?|bookings?|dinner|brunch|lunch)\b/',$text)
        && preg_match('/\b(?:how (?:do|can) (?:i|we) (?:make |get |book |reserve )|(?:make|request) (?:a )?(?:dinner |brunch |lunch )?reservation|(?:any|have|available|open) tables?|check availability|reservation (?:availability|link)|tables? (?:for \d+|available)|(?:book|reserve) (?:us |me )?a table)\b/',$text)
        && !preg_match('/\b(?:cancel\w*|change|reschedule|refund\w*|price|policy|minimum|rules|fee|phone|call|contact|human|team|how much|tickets?|included|without|before|after|accessible|outdoor|parking|specials?)\b/',$text))return 'book';
    if (preg_match('/^(?:ok(?:ay)?|got it|all right|alright|understood|sounds good|cool|great|perfect|sure)(?:,? thanks)?$/u',$text)) return 'ack';
    if (preg_match('/^(?:(?:that|this|it|your (?:reply|answer)) (?:makes? no sense|doesn[’\x27]?t make sense|is (?:unclear|confusing))|i (?:don[’\x27]?t (?:get it|understand(?: that)?)|am confused)|(?:can you )?(?:clarify|explain)(?: that| it| your answer)?|what do you mean(?: by that)?)$/u',$text)) return 'clarify';
    if (preg_match('/^(?:(?:what is|what[’\x27]s|show me|give me|send me|can i get) (?:the |a )?)?(?:booking (?:page|link|url)|link to (?:book|schedule)(?: online)?|online booking(?: link| page)?|book online (?:link|page))$/iu',$text)) return 'book';
    if (ccat_price_question($q) || ccat_policy_question($q) || preg_match('/\b(?:change|modify|reschedule|existing|already|status|rules?|terms?|how far|how long|how early|why|when can|what if|by email|quotes?|estimates?)\b/iu',$text)) return 'fact';
    if (preg_match('/\b(?:my phone|phone (?:policy|repair|charger)|use (?:a|my|your) phone|book (?:club|store|recommendations?))\b/iu',$text)) return 'fact';
    if (preg_match('/\b(?:call (?:you|the team|your office|to book)|(?:your |business |contact )?(?:phone|telephone) number|^phone$|^telephone$|your phone|number to call)\b|^(?:call|number|ring you|give you a call|phone please)$/iu',$text)) return 'call';
    if (preg_match('/^(?:contact(?: us| you| the team| form)?|connect me|human|person|agent|support|customer service|message|talk to someone)$|\b(?:(?:speak|talk|chat) (?:to|with)|contact|message|reach|send a message to) (?:a |the |your |an )?(?:human|person|representative|team|agent|staff|someone|you)\b/iu',$text)) return 'human';
    if (preg_match('/\b(?:hours|opening times?|closing times?|open|close|closed|what time (?:do you|are you))\b/iu',$text) && !preg_match('/\b(?:open (?:a|the)|openings?|open slots?|open tables?)\b/iu',$text)) return 'hours';
    if (preg_match('/^(?:bookings?|appointments?|reservations?) (?:for|on|tomorrow|today|tonight|this|next)\b/iu',$text)) return 'book';
    if (preg_match('/^(?:(?:please |online )?(?:book(?:ing)?s?|reservations?|reserve|appointments?)(?: now| online| please| a table| a room)?|(?:make|request|schedule) (?:a |an )?(?:booking|reservation|appointment)s?)$|(?:\b(?:(?:can|could|may|how do|where do|how can|where can) (?:i|we|you) |(?:want|need|like|ready|looking) to )|^(?:please |let me )?)(?:book|reserve|schedule|make a reservation|make an appointment|make a booking)\b/iu',$text)
        && !preg_match('/\b(?:api|email|policies|policy|availability|available|included|minimum|online only|without|before|after|in advance|read a book|the book)\b/iu',$text)) return 'book';
    if (preg_match('/^(?:(?:what(?: is| are|[’\x27]s)? |show me |tell me |can i get |where (?:is|are) )?(?:all |the |your |business |street |physical )*(?:locations?|address(?:es)?|directions|branches|where are you(?: located)?|where are you based|where can i find you))(?: please)?$|\b(?:locations?|address|branches|located)\b/iu',$text)
        && !preg_match('/\b(?:email|e-mail|mailing|web|billing|pickup|drop.?off|parking|offer|serve|service|nearest|closest)\b/iu',$text)) return 'location';
    return 'fact';
}
function ccat_day_pattern() {
    return '/\b(?:monday|tuesday|wednesday|thursday|friday|saturday|sunday|weekday|weekend)s?\b|\b(?:today|tomorrow|tonight)\b/iu';
}
function ccat_named_places($q,$places) {
    $found=[];
    foreach ($places as [$name,$address]) {
        if (preg_match('/(?<![\pL\d])'.preg_quote($name,'/').'(?![\pL\d])/iu',$q)) $found[]=$name;
    }
    return $found;
}
function ccat_reference($q,$places) {
    $part=trim(preg_replace('/^(?:(?:what|how) about|and|for|at|on|instead|i mean)\s+/iu','',$q)," ?!.");
    $plain=trim(preg_replace('/^(?:the |on |at |this |next )| (?:one|branch|location|instead)$/iu','',$part));
    $match=ccat_named_places($plain,$places);
    if (!$match && $plain!=='' && strlen($plain)>=3) {
        foreach ($places as [$name]) if (preg_match('/\b'.preg_quote($plain,'/').'\b/iu',$name)) $match[]=$name;
    }
    $dayOnly=preg_match(ccat_day_pattern(),$plain) && !trim(preg_replace(ccat_day_pattern(),'',$plain));
    $pronoun=preg_match('/^(?:that|there|it|that one|this one|the other one|then|what about that|what about it)$/iu',$part);
    $branchOnly=count($match) && !trim(str_ireplace($match,'',$plain));
    $follow=$dayOnly || $pronoun || $branchOnly || ($match && !ccat_named_places($plain,$places)) ||
        preg_match('/^(?:(?:what|how) about|and|i mean)\s+/iu',$q);
    return [$follow,$match,$part,$pronoun];
}
// Resolve a bounded chain of references. Only the current topic goes to retrieval.
// A day or place replaces its predecessor instead of accumulating conflicting terms.
function ccat_plan_request($q,$places,$history=[]) {
    $topic=ccat_request_type($q);
    $plan=['topic'=>$topic,'question'=>$q,'history'=>[],'places'=>[]];
    if (!in_array($topic,['location','hours','fact'],true)) return $plan;
    [$ref,$names,$part,$pronoun]=ccat_reference($q,$places);
    $plan['places']=$names;
    // The assistant may have offered branch names drawn from the FAQ instead
    // of manually configured locations. Retain only a matching selection.
    $choice=!$places && $topic==='fact' && isset($history[0]) && strlen($part)>=3 &&
        strpos($history[0]->answer,'?')!==false &&
        preg_match('/(?<![\pL\d])'.preg_quote($part,'/').'(?![\pL\d])/iu',$history[0]->answer);
    $ref=$ref || $choice;
    // "What about ..." can also open a conversation with a complete subject.
    if(!$history && !$names && !$pronoun && $part!=='' && !preg_match(ccat_day_pattern(),$part)
        && preg_match('/^(?:what|how) about /iu',$q) && !preg_match('/^(?:it|that|this|there|those|them|the other one)$/D',ccat12_norm($part)))$ref=false;
    if ($ref && $topic==='fact' && !ccat_price_question($q) && !ccat_policy_question($q) && !ccat_capacity_question($q)) {
        $turn=array_shift($history);
        if (!$turn || ccat_sensitive($turn->question) || ccat_sensitive($turn->answer,false) ||
            ccat_protected_request($turn->question) || ccat_blocked_task($turn->question) || ccat_local_reply($turn->question)) {
            $plan['topic']=$names?'location':'which_topic';
            return $plan;
        }
        $prior=ccat_plan_request($turn->question,$places,$history);
        if ($choice && in_array($prior['topic'],['location','hours'],true)) {
            return ['topic'=>$prior['topic'],'question'=>$part.' '.$prior['topic'],'places'=>[],'history'=>[$turn]];
        }
        // A branch selection answers the previous clarification. Recover the
        // underlying question instead of treating the clarification as a topic.
        if ($names && $prior['topic']==='which_place' && isset($prior['clarifying'])) {
            $prior=$prior['clarifying'];
        }
        if ($pronoun || !in_array($prior['topic'],['location','hours','fact'],true)) {
            $plan['topic']=$prior['topic']==='location' && count($places)>1?'which_place':'which_topic';
            if ($plan['topic']==='which_place') $plan['clarifying']=$prior;
            return $plan;
        }
        if ($prior['topic']==='location' && $places && !$names) {
            $plan['topic']=count($places)>1?'which_place':'which_topic';
            $plan['clarifying']=$prior;
            return $plan;
        }
        if (!$names && !preg_match(ccat_day_pattern(),$part) && $prior['topic']!=='location') {
            // A new subject such as “what about parking?” stands on its own.
            $plan['question']=$part;
            return $plan;
        }
        $base=$prior['question'];
        if ($names) $base=str_ireplace($prior['places'],'',$base);
        if (preg_match(ccat_day_pattern(),$part)) $base=preg_replace(ccat_day_pattern(),'',$base);
        $plan['topic']=$prior['topic'];
        $plan['places']=$names ?: $prior['places'];
        $plan['question']=trim(preg_replace('/\s+/u',' ',trim($base,' ?!.').' '.$part));
        $plan['history']=array_merge([$turn],$prior['history']);
    }
    return $plan;
}
function ccat_search_request($plan) {
    $extra=['hours'=>' open close closed opening closing appointment schedule','location'=>' address located directions'];
    return $plan['question'].($extra[$plan['topic']]??'');
}
function ccat_fact_words($text) {
    $skip='a an and any are about all at be by can could do does did for from get give has have how i if in is it its like me my need of on or our please tell that the their there this to us want we what when where which who will with would you your some available also more much find know show see offer provide offers information info details existing link website times time s t re serve served serving serves services service only here today tomorrow tonight include help now start starts begin begins end ends happen happens request nearest nearby';
    $words=preg_split('/[^\pL\d]+/u',strtolower($text),-1,PREG_SPLIT_NO_EMPTY);
    return array_diff(array_unique($words),explode(' ',$skip));
}
function ccat_relevant_answer($q,$quote,$plan) {
    $topic=$plan['topic']??ccat_request_type($q);
    foreach ($plan['places']??[] as $place) {
        if (!preg_match('/\b'.preg_quote($place,'/').'\b/iu',$quote)) return false;
        $q=str_ireplace($place,'',$q);
    }
    if (preg_match_all(ccat_day_pattern(),$q,$days)) {
        foreach ($days[0] as $day) {
            if (preg_match('/^(today|tomorrow|tonight)$/i',$day)) $day=(new DateTimeImmutable(strtolower($day)==='tomorrow'?'tomorrow':'today',ccat_zone()))->format('l');
            if (!preg_match('/\b'.preg_quote(rtrim(strtolower($day),'s'),'/').'s?\b/iu',$quote)) return false;
        }
    }
    if (preg_match('/\b(?:available|availability|openings?|slots?)\b/iu',$q) && !preg_match('/\b(?:available|availability|openings?|slots?|sold out|fully booked)\b/iu',$quote)) return false;
    if (preg_match('/\b(?:available|availability|openings?|slots?)\b/iu',$q) && preg_match(ccat_day_pattern(),$q)) return false;
    if (preg_match('/\bcancel\w*/iu',$q) && !preg_match('/\bcancel\w*/iu',$quote)) return false;
    if ($topic==='hours') {
        if (!preg_match('/\b(?:closed|24 hours|noon|midnight|24\/7|\d{1,2}:\d{2}|\d{1,2}\s*[ap]\.?m|open (?:all day|daily))\b/iu',$quote)) return false;
        $q=preg_replace('/\b(?:hours|open|opening|closing|close|closed|times?|business|regular|store|office|location|branch|day|this|next|until|still|late|early|yours)\b/iu','',preg_replace(ccat_day_pattern(),'',$q));
    }
    if ($topic==='location') {
        $q=preg_replace('/\b(?:located|location|locations|address|addresses|directions|branches|branch|based|business|physical|street)\b/iu','',$q);
        if (!preg_match('/\b(?:located|address|directions|street|avenue|road|drive|boulevard|st|ave|rd|blvd|lane|way|suite)\b|\b\d+\s+\pL+/iu',$quote)) return false;
    }
    if (preg_match('/\b(?:photos?|pictures?|gallery)\b/iu',$q)) {
        if (!preg_match('/\b(?:photos?|pictures?|gallery)\b/iu',$quote)) return false;
        $q=preg_replace('/\b(?:photos?|pictures?|gallery)\b/iu','',$q);
    }
    if (preg_match('/\be-?mail\b/iu',$q) && preg_match('/\S+@\S+\.\S+/u',$quote)) return true;
    if (ccat_policy_question($q) || ccat_price_question($q) || ccat_capacity_question($q)) return true; // Already checked against complete evidence.
    if (preg_match('/\bwhen\b|\bwhat time\b/iu',$q) && !preg_match('/\d|\b(?:noon|midnight|morning|afternoon|evening|daily|week|month|year|day|before|after|until|hours?)\b/iu',$quote) && !preg_match(ccat_day_pattern(),$quote)) return false;
    $terms=ccat_fact_words($q);
    // A shared noun alone is weak evidence. Require the actual subject, e.g.
    // airport parking is different from airport pickup. Allow common paraphrases.
    $equivalent=[
        'transfer'=>'pickup|transportation|shuttle|ride|serve',
        'ride'=>'transfer|transportation|shuttle','parking'=>'park|garage|valet',
        'pickup'=>'pick[\s-]?up','dropoff'=>'drop[\s-]?off',
        'children'=>'kids?|child','kids'=>'children|child',
        'wheelchair'=>'accessible',
        'reservation'=>'booking','booking'=>'reservation','outdoor'=>'patio|outside','seating'=>'seats?|patio',
        'menu'=>'menus?|dishes','pet'=>'dogs?|cats?','dog'=>'pets?',
    ];
    foreach ($terms as $term) {
        $root=rtrim($term,'s');
        $alternatives=$equivalent[$root]??$equivalent[$term]??'';
        $pattern=preg_quote($root,'/').'s?'.($alternatives?'|'.$alternatives:'');
        if (!preg_match('/\b(?:'.$pattern.')\b/iu',$quote)) return false;
    }
    return true;
}
