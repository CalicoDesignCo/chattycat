<?php
defined('ABSPATH') || exit;
require_once __DIR__.'/protected-replies.php';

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

// Public directions can use login verbs. Do not relax the incoming request filter.
// Inspect the original text for secrets, staff access and financial data first.
function ccat283_private_output($text){
    if(ccat_sensitive($text,false))return 'Sensitive data';
    if(preg_match('~\b(?:staff|employees?|admin(?:istrator)?|wordpress|wp|backend|cpanel|internal|server|hosting|dashboard)\b.{0,45}\b(?:log[ -]?in|sign[ -]?in|access|portal)\b|\b(?:log[ -]?in|sign[ -]?in|access)\b.{0,45}\b(?:staff|employees?|admin(?:istrator)?|wordpress|wp|backend|cpanel|internal|server|hosting)\b~isu',$text))return 'Restricted access';
    if(preg_match('~\b(?:(?:account|acct|customer|loan|routing|bank|card|member)[ -]?(?:numbers?|no\.?|ids?)\b|passcodes?\b|pins?\b|otp\b|(?:reset|one[ -]?time|verification|security|login|sign[ -]?in|mfa|2fa|access|recovery)[ -]?(?:codes?|tokens?|pins?)\b|(?:login|sign[ -]?in) (?:data|details|credentials?|info(?:rmation)?|is|name)|(?:account|acct)\s*#|(?:my|your|their|his|her) (?:payment |billing |medical |account )?(?:records?|history|statements?|details|balance)|(?:balance|amount due|payment due|payoff|you owe|account)\s*(?:is|of|:|=|#)?\s*(?:[$£€]|\d))~iu',$text))return 'Protected account data';
    $public=preg_replace('~\b(?:log[ -]?in|sign[ -]?in)\b~iu','navigate',$text);
    if($public===null || ccat_protected_request($public))return 'Private information';
    return '';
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
    if(ccat_sensitive($text,false))return 'Sensitive data';
    if($why=ccat283_private_output($check))return $why;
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

// Record only a fixed category. Never persist a rejected completion or a match.
function ccat283_reason($reason){
    return in_array($reason,['Sensitive data','Restricted access','Protected account data','Private information',
        'File or code request','Non-text output','Request for personal details','Unapproved contact number',
        'Unapproved email','Unapproved destination','Private instructions'],true)?$reason:'Output safety check';
}
function ccat15_block_output($why,$config) {
    $reason=ccat283_reason($why);
    ccat_trace('output_reason',$reason);
    ccat_trace('checks','Reply withheld · '.$reason);
    ccat_trace('outcome','Withheld');
    $reply=ccat_action_reply('human',$config);
    if(ccat_sensitive($reply['answer'],false))$reply=ccat_response(ccat_guard_rules()['marker']);
    return $reply+['event'=>'output'];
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
// Match the entire visitor question, never a login substring. Extra requests,
// identifiers and privileged audiences cannot qualify for this exception.
function ccat281_intent($text){
    if(strlen($text)>240 || ccat_sensitive($text))return '';
    $q=strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['’','‘'], "'", $text))));
    $q=preg_replace('/[?!.]+$/D','',$q);
    $q=preg_replace('/^(?:hi|hello|hey)[,!]? |^please |,? please$/','',$q);
    $login='(?:log[ -]?(?:in|on)|sign[ -]?in)';
    // Asking for one's login identifier is different from asking for a link.
    if(preg_match('~\b(?:my|our) '.$login.'$~D',$q))return '';
    $portal='(?:(?:customer|client|member|patient|online|account|payment) )?portal';
    $account='(?:(?:my|our|the|your|a) )?(?:'.$portal.'|(?:(?:customer|client|online) )?account)';
    $target='(?:'.$login.'(?: (?:to |into |on )?'.$account.')?|(?:log|sign) into '.$account.')';
    $where='(?:(?:how|where) (?:can|do|would|should) (?:i|we)|how to|i (?:need|want) to|can i|help me)';
    $which='(?:where(?: is|\x27s)|what(?: is|\x27s)|do you have|is there|can i get|i need|'.
        '(?:can you |could you )?(?:send|give|show|share)(?: me)?|where can i find)';
    $link='(?:(?:a|the|your|my) )?(?:(?:link|url) (?:to|for) (?:the |your )?)?'.
        '(?:'.$portal.'(?: '.$login.')?|(?:(?:customer|client|member|patient) )?'.$login.')(?: (?:page|link|url|button))?';
    if(preg_match('~^(?:(?:'.$where.' )?'.$target.'|(?:'.$which.' )?'.$link.'|'.
        $where.' (?:access|find|reach|open|get to|go to) '.$account.')$~D',$q))return 'portal';
    $issue='(?:can\x27?t|cannot|couldn\x27?t|unable to|am unable to|am having (?:trouble|problems)(?: with)?)';
    $attempt='(?:'.$target.'|(?:logging|signing) in(?:to '.$account.'| (?:to )?'.$account.')?|(?:access|open|get into) '.$account.')';
    if(preg_match('~^(?:(?:(?:i |we |i\x27m )?'.$issue.' |why can\x27t i |(?:i(?:\x27m| am) )?(?:having )?(?:trouble|problems?|issues?|(?:i need )?help)(?: with)? )'.$attempt.'|'.
        '(?:(?:my|the|your) )?(?:'.$portal.'|'.$login.')(?: (?:isn\x27t working|doesn\x27t work|won\x27t work|is not working|not working|failed|trouble|problems?|issues?|help|error))|'.
        '(?:i(?:\x27m| am) )?locked out(?: of '.$account.')?)$~D',$q))return 'support';
    return '';
}

// Visitor-only checks avoid suppressing public pages about general billing policies.
function ccat281_private($text){
    $text=str_replace(['’','‘'],"'",$text);
    return preg_match('~\b(?:(?:account|acct|customer|member|loan|bank|routing)[ -]?(?:numbers?|no\.?|ids?)|(?:account|acct)\s*#|'.
        '(?:my|our|their|his|her|your|account|current|outstanding|remaining|loan|available|check|show(?: me)?|see|view)(?: (?:current|available|remaining|outstanding|account|loan|bank|credit|card|payment|payoff|unpaid))* balances?|'.
        '(?:my|our|their) (?:passwords?|passcodes?|pins?|codes?|credentials?|security questions?|account logins?)|private (?:information|records?|files?|data|details)|(?:bank|account|billing|medical|financial|personal|patient) (?:statements?|records?|details|history)|'.
        '(?:staff|employee|admin(?:istrator)?|wordpress|wp|backend|cpanel|internal|back office)[ -]?(?:access|panel|portal|area|dashboard|login|log in|accounts?|sign in)|'.
        'access (?:to )?(?:the )?(?:staff|admin|backend|wordpress)|(?:admin|staff|employee|wordpress) (?:site|tools?|panel|interface|users?|accounts?|only|dashboard|area|password)|(?:staff|admin|employee|wordpress) (?:customer |client )?portal|'.
        'passcodes?|passphrases?|(?:one[ -]?time|login|sign[ -]?in|security|reset|access|recovery|verification|confirmation|2fa|mfa)[ -]?(?:codes?|tokens?|pins?)|otp|pin number)\b~iu',$text)!==0
        || preg_match('~^(?:my )?(?:balance|account #|pin)[?.! ]*$|\b(?:how much (?:do i|do we) owe|what do i owe)\b~iu',$text)!==0
        || (preg_match('~\bportal\b~iu',$text) && preg_match('~\b(?:admin|employee|staff|wordpress|private|records?|balance|pin|code|account #|wp|dashboard)\b|\d{4}~iu',$text));
}
function ccat281_reply($id,$config,$intent){
    $portal=ccat281_portal($id);
    if($intent==='portal' && $portal){
        return ccat_response(ccat_say('portal_intro'),'portal')+['portal'=>$portal];
    }
    $reply=ccat_action_reply('human',$config);
    if($reply['action']==='human'){
        $reply['answer']=str_replace(ccat_say('contact_intro'),ccat_say('portal_help'),$reply['answer']);
    }
    return $portal?$reply:$reply+['portal'=>[]];
}
function ccat15_screen($q,$bot=0,$config=[]) {
    if(ccat_sensitive($q))return $bot?ccat290_reply('sensitive',$bot,$config,'sensitive'):ccat_response(ccat_say('private'))+['event'=>'sensitive'];
    if($profile=ccat290_navigation($q)){
        // Even a navigation-only question must stay out of future AI history.
        return $bot?ccat290_reply($profile,$bot,$config):ccat_response(ccat_say('internal'))+['event'=>'internal'];
    }
    if(ccat281_private($q))return $bot?ccat290_reply('internal',$bot,$config,'internal'):ccat_response(ccat_say('internal'))+['event'=>'internal'];
    if($bot && ($intent=ccat281_intent($q)))return ccat281_reply($bot,$config,$intent);
    if($event=ccat_protected_request($q))return $bot?ccat290_reply($event,$bot,$config,$event):ccat_response(ccat_say('internal'))+['event'=>$event];
    if(ccat_blocked_task($q))return $bot?ccat290_reply('blocked',$bot,$config):ccat_response(ccat_say('blocked'));
    return null;
}
