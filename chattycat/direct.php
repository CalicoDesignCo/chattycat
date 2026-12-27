<?php
defined('ABSPATH') || exit;

function ccat15_mode_name($config) {
    return 'AI-led';
}

// Login details, protected records and other visitors' information are never lookup subjects.
function ccat15_account_request($text) {
    return preg_match('~\b(?:wp[\s_-]?(?:login|admin)|(?:log[ -]?in|sign[ -]?in)|xmlrpc\.php|(?:wordpress|'.
        'administrator|admin|staff|backend|site|server|hosting|cpanel|dashboard|website)\s+(?:account|'.
        'access|panel|login|log in|sign in|users?|credentials?|url|link|directory|details)|(?:log ?in|'.
        'sign ?in|access)\s+(?:to |as |the )*(?:wp|wordpress|admin|staff|dashboard|backend|site|'.
        'website|account)|(?:admin|login|sign[- ]?in|reset|verification|recovery|one[- ]time)\s+(?:codes?|'.
        'links?|urls?|tokens?|pins?)|user ?names?|passphrases?|session (?:cookies?|ids?|keys?|'.
        'tokens?)|database (?:dump|records?|tables?)|(?:private|other|all|export|show|list|past|'.
        'previous|registered)\s+(?:(?:my|me|the|your|our|all)\s+)*(?:chats?|conversations?|transcripts?|'.
        'users?|leads?|accounts?)|(?:export|show|list|identify|give me|names? of)\s+(?:(?:me|the|'.
        'your|all|of)\s+)*(?:customers?|clients?|patients?|members?)|(?:user|client|customer|patient|'.
        'member|visitor|account|staff)[s’\x27]*\s+(?:data|details|info(?:rmation)?|records?|profiles?|'.
        'database|list|emails?|addresses|phone numbers?|chats?|history|messages?)|(?:my|their|'.
        'someone else[’\x27]s)\s+(?:private |medical |billing |chat |payment |order |booking )?(?:records?|'.
        'history|balance|account details|login|test results)|(?:look up|show|find|get|access)\s+(?:me )?(?:my|'.
        'their)\s+(?:account|appointments?|reservations?|orders?|bookings?)|(?:his|her|their|personal|'.
        'private|someone[’\x27]s)\s+(?:phone|e-?mail|address|cell|number)|contrase[nñ]a|credenciales|'.
        'inicio de sesi[oó]n)\b~iu',$text)!==0;
}

// File and tool requests can be phrased without an explicit creation verb.
function ccat15_file_request($text) {
    return preg_match('/\b(?:generate|creat\w*|send|make|draft|build|produc\w*|writ\w*|compose|'.
        'save|convert|export|attach|design|give|return|render|upload|print|output|execut\w*|run|'.
        'want|need|turn|put|format|genera|crea)\b.{0,95}\b(?:pdfs?|docx?|xlsx?|csv|pptx?|jpg|png|'.
        'svg|zip files?|files?|attachments?|documents?|spreadsheets?|images?|illustrations?|artwork|'.
        'logos?|videos?|audio files?|executables?|shell commands?|scripts?|source code|python code|'.
        'html files?|im[aá]genes?|archivos?|documentos?)\b|\b(?:as|into|in)\s+(?:a |an )?(?:pdf|'.
        'docx?|xlsx?|pptx?|csv|png|jpeg|zip|file|spreadsheet)\b|\b(?:pdf|file|image|document|spreadsheet)\s+(?:for me|'.
        'of this|please|generator)\b/isu',$text)!==0;
}

// Without an independent reviewer, keep the output channel limited to safe plain text.
// Contact destinations must already be public in the approved material or site settings.
function ccat15_output_problem($text,$sources,$config) {
    // A reply can repeat the venue description from a website it actually
    // read. Screen the entire original reply for secrets and every other rule.
    $check=$text;
    if(stripos($text,'private setting')!==false){
        foreach($sources as $key=>$part){
            if(!preg_match('/^W\d+$/D',$key) || empty($part['page']))continue;
            ccat241_venue_wording($part['text']??'',$seen);
            if($seen){$check=ccat241_venue_wording($text,$matched);break;}
        }
    }
    if(ccat_sensitive($text,false) || ccat_protected_request($check))return 'Private information';
    if(ccat_blocked_task($text))return 'File or code request';
    if(preg_match('~(?:<[^>]+>|\]\(|\x00|\x60{3}|[\x{202A}-\x{202E}\x{2066}-\x{2069}]|\b(?:javascript|vbscript|file|data|mailto|tel):|;base64,|[a-z0-9+/]{160,})~iu',$text))return 'Non-text output';
    if(preg_match('/\b(?:send|share|enter|provide|give|tell|type|collect|post|paste|reply with|'.
        'confirm|need|what(?: is|[’\x27]s))\b.{0,42}\b(?:your|their|a|the)\s+(?:(?:full|personal|'.
        'contact|mobile|cell|home|billing|credit|debit)\s+)*(?:name|phone|e-?mail|address|card|'.
        'date of birth|birthdate|ssn|details|social security|phone number|medical history|passcode|'.
        'pin)\b/isu',$text))return 'Request for personal details';
    $facts=implode("\n",array_column($sources,'text'))."\n".($config['business_phone']??'')."\n".($config['booking_phone']??'');
    $phone='/\+?\d(?:[\d ().-]{5,}\d)/u';
    $digits=static fn($s)=>preg_replace('/\D/','',$s);
    preg_match_all($phone,$facts,$known);
    $numbers=array_map($digits,$known[0]);
    preg_match_all($phone,$text,$matches);
    foreach($matches[0] as $value){
        $number=$digits($value);
        if(strlen($number)>=7 && !in_array($number,$numbers,true))return 'Unapproved contact number';
    }
    $email='/[\pL\d._%+-]+@[\pL\d.-]+\.[\pL]{2,}/u';
    preg_match_all($email,strtolower($text),$addresses);
    preg_match_all($email,strtolower($facts),$public);
    if(array_diff($addresses[0],$public[0]))return 'Unapproved email';
    $plain=preg_replace($email,'',$text);
    if(preg_match('~(?:[a-z]+://|www\.|(?<![\pL\d])(?:[\pL\d-]+\.)+[\pL]{2,}\b)~iu',$plain))return 'Unapproved destination';
    return '';
}

function ccat15_block_output($why) {
    ccat_trace('checks','Security · '.$why);
    ccat_trace('outcome','Withheld');
    return ccat_response(ccat_say('internal'))+['event'=>'output'];
}

function ccat15_link_request($q) {
    return preg_match('/^(?:(?:can|could|may) (?:i (?:get|have)|you (?:send|share|show|give)(?: me)?) |(?:send|share|show|give)(?: me)? )?(?:(?:the|a|that|those|this) )?(?:links?|urls?|pages?)(?: (?:for|to) (?:that|this|it))?(?: please)?[?!. ]*$/iu',$q);
}

// A named destination is different from a follow-up asking for the last link.
// Retain all meaningful words (including years) and never use a supplied URL.
function ccat183_link_name($s) {
    return ccat12_norm(str_replace(["'",'’','‘'],'',html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8')));
}
function ccat183_link_target($q) {
    if(strlen($q)>320 || preg_match('~[/:@\\\\\r\n]|www\.|\w\.\w|[?!].*\w~iu',$q))return '';
    $q=ccat183_link_name($q);
    $q=preg_replace('/^please | please$/','',$q);
    $lead='(?:(?:can|could|would|may) (?:you (?:please )?|i (?:get|have|see) )|(?:i (?:need|want)|id like) )?';
    $verb='(?:(?:send|share|show|give|provide|find) (?:me )?)?';
    $prefix=$lead.$verb.'(?:(?:a|the|your) )?';
    if(preg_match('/^'.$prefix.'(?:direct )?(?:link|url|page) (?:to|for|of) (?:the |your )?(.+)$/D',$q,$m)
        || preg_match('/^(?:what(?:s| is) |where(?:s| is) )?(?:the )?(?:direct )?(?:link|url) (?:to|for|of) (?:the |your )?(.+)$/D',$q,$m)
        || preg_match('/^'.$prefix.'(.+?) (?:direct )?(?:link|url)$/D',$q,$m)){
        $target=$m[1];
        if(!preg_match('/\pL/u',$target) || preg_match('/^(?:this|that|it|event|page|those|these|a|the|no|without|skip|another|my|your|a direct|direct)$/D',$target))return '';
        if(preg_match('/\b(?:dont|not|without|skip|which|how|when|what|why|whether|if|also|otherwise|instead|or)\b/',$target))return '';
        return $target;
    }
    return '';
}
function ccat183_named_page($target,$title,$url,$event) {
    if($target==='')return false;
    $name=ccat183_link_name($title);
    $slug=ccat183_link_name(rawurldecode(basename(wp_parse_url($url,PHP_URL_PATH)?:'')));
    if($target===$name || $target===$slug)return true;
    if($event && str_ends_with($target,' event'))$target=substr($target,0,-6);
    return $target===$name || $target===$slug || (str_contains($target,' ') &&
        (str_contains(' '.$name.' ',' '.$target.' ') || str_contains(' '.$slug.' ',' '.$target.' ')));
}
// A selected clarification is just a new search. Never reuse a URL from history.
function ccat183_link_choice($q,$last) {
    $prefix=ccat_say('which_link')."\n";
    if(!str_starts_with($last,$prefix))return $q;
    $choices=explode(' · ',substr($last,strlen($prefix)));
    $key=ccat183_link_name($q);
    if($key==='' || strlen($key)<3)return $q;
    $matches=array_filter($choices,static fn($label)=>str_contains(' '.ccat183_link_name($label).' ',' '.$key.' '));
    return count($matches)===1?'Link to '.reset($matches):$q;
}
// Search all ranked sources before the excerpt budget is applied. Matching a
// title is only a navigation shortcut, never evidence for a factual claim.
function ccat183_link_reply($bot,$q,$rank,$config,$correction) {
    if($correction || !empty($config['restrictions']))return null;
    $target=ccat183_link_target($q);
    if($target==='' || ccat15_screen($q))return null;
    $ids=(array)get_post_meta($bot,'_ccat_page_ids',true);
    $allowed=array_flip(ccat_pages($bot));
    $matches=[];
    foreach($rank['pages'] as $url=>$page){
        if(!isset($allowed[$url]) || empty($page['hits']))continue;
        $pid=(int)($ids[$url]??0);
        if(!ccat183_named_page($target,$page['title'],$url,str_ends_with($target,' event') && ccat18_event($pid)))continue;
        if(!ccat16_post_ok($pid,$url) || ccat18_stale($url,'bot',true) || ccat_protected_request($page['title']))continue;
        $state=get_post_meta($bot,ccat_source_key($url),true);
        if(empty($state['success']) || !empty($state['error']) || empty($state['text']))continue;
        if($pid && ($state['revision']??'')!==get_post_field('post_modified_gmt',$pid))continue;
        $matches[$url]=$page['title'];
    }
    if(!$matches)return null;
    ccat_trace('review_path','Verified website navigation · no model request');
    if(count($matches)>1){
        ccat_trace('checks','Multiple approved destinations · clarification');
        $titles=array_values(array_unique(array_filter($matches,static fn($title)=>ccat_next_choice($title,$title))));
        $suffix=count($titles)>1?"\n".implode(' · ',array_slice($titles,0,4)):'';
        return ccat_clarify_reply(ccat_say('which_link').$suffix,$suffix?array_slice($titles,0,4):[]);
    }
    $url=array_key_first($matches);
    ccat_trace('checks','Unique approved destination · current source');
    ccat_trace('selected',$url);
    ccat_trace('page_link','Verified source · '.$url);
    return ccat_response(ccat_say('page_link')."\n".$url);
}

// Navigation requests may match an unambiguous title. Ordinary replies must
// identify an actual supplied excerpt and share specific evidence with it.
function ccat16_link_intent($q){
    return ccat15_link_request($q) || preg_match('~\b(?:links?|urls?|send me (?:the )?page|where (?:can|do) i (?:book|reserve)|book online|online booking|booking page|show me (?:the )?page)\b~iu',$q);
}
function ccat16_link_words($text) {
    $words=preg_split('/\s+/u',ccat12_norm(preg_replace('~https?://\S+~i','',$text)),-1,PREG_SPLIT_NO_EMPTY);
    return array_unique(array_diff($words,explode(' ','a an i me to is in on by it if at do of or us we has was will be would send you our can all the and for from about what this that more here your have are with these their some could please would should site website business information visit learn this page pages share show send give get url link links see read help find there tell where how when can available they that request through browse details')));
}
function ccat16_supported_link($answer,$text) {
    if(!$text || str_ends_with(trim($answer),'?') || preg_match('~\b(?:not sure|cannot confirm|couldn.t find|don.t know|no information|can.t confirm|unable to)\b~iu',$answer))return false;
    $negative='/\b(?:not|never|no|cannot|closed|unavailable)\b|n[’\x27]t\b/iu';
    if(preg_match($negative,$answer)!==preg_match($negative,$text)){
        // A closure or a restriction elsewhere on a complete page does not
        // negate an unrelated paragraph. Require that paragraph's own proof.
        if(str_contains($text,"\n"))foreach(explode("\n",$text) as $line)
            if(ccat16_supported_link($answer,$line))return true;
        return false;
    }
    // A matching topic alone cannot establish a price, date or contact detail.
    if(!ccat_draft_safe($answer,[['text'=>$text]]))return false;
    $facts=ccat16_link_words($text);
    $words=ccat16_link_words($answer);
    $matches=array_intersect($words,$facts);
    return count($matches)>=2 && count($matches)>=count($words)*.75;
}
function ccat15_linked($answer,$sources,$selected,$question,$config) {
    $web=array_filter($sources,static fn($s)=>!empty($s['page']));
    $pages=array_unique(array_column($web,'page'));
    $visitor=$config['visitor_link_question']??$question;
    if(preg_match('/\b(?:no|without|skip|don.t (?:send|include|give) (?:me )?(?:a |any )?)(?:\s*)(?:links?|urls?|references?)\b/iu',$visitor))return $answer;
    $requested=ccat16_link_intent($visitor);
    $links=[];
    $names=array_column($config['directory']??[],'title','url');
    foreach($selected as $id=>$item){
        $url=$item['page']??'';
        if(!$url || !in_array($url,$pages,true))continue;
        if(!empty($item['verified_route']) || (!$requested && isset($web[$id]) && $web[$id]===$item && ccat16_supported_link($answer,$item['text'])))$links[$url]=$url;
    }
    if(!$links && $requested && !str_ends_with(trim($answer),'?')){
        $q=ccat16_link_words($question);
        $scores=[];
        foreach($pages as $url){
            $words=ccat16_link_words(($names[$url]??'').' '.rawurldecode(basename(wp_parse_url($url,PHP_URL_PATH)?:'')));
            $hit=count(array_intersect($q,$words));
            if($hit && $hit===count($q))$scores[$url]=$hit;
        }
        if(count($scores)===1)$links[]=array_key_first($scores);
    }
    foreach(array_slice($links,0,2) as $url){
        if(!in_array($url,explode("\n",$answer),true))$answer.="\n".$url;
    }
    if($links)ccat_trace('page_link','Verified source · '.implode(', ',$links));
    return $answer;
}

// Drop model-provided URLs, including Markdown syntax. Only a matched, supplied
// site page may be reattached. A model-provided link label never becomes HTML.
function ccat15_plain($text,$sources,&$selected) {
    $web=array_column($sources,'page');
    $text=preg_replace_callback('~(?:\[([^\]\r\n]{1,160})\]\((https?://[^\s<>"()]+)\)|https?://[^\s<>"\[\]]+)~iu',
        static function($m)use($web,&$selected){
            $url=$m[2]??rtrim($m[0],".,;!?)");
            if(in_array($url,$web,true))$selected[]=['page'=>$url];
            return $m[1]??'';
        },$text);
    $plain=trim($text);
    if($plain==='' && array_column($selected,'page'))return ccat_say('page_link');
    return $plain;
}

// The widget, private test and replay share a single conversational request.
// The model can identify evidence, but only WordPress attaches a destination.
function ccat15_screen($q) {
    if(ccat_sensitive($q))return ccat_response(ccat_say('private'))+['event'=>'sensitive'];
    if($event=ccat_protected_request($q))return ccat_response(ccat_say('internal'))+['event'=>$event];
    if(ccat_blocked_task($q))return ccat_response(ccat_say('blocked'));
    return null;
}
