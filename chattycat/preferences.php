<?php
defined('ABSPATH') || exit;
function ccat_defaults() {
    return [
        'conversation_mode'=>'ai', 'zone'=>'site','avatar_id'=>0,'bot_name'=>'','welcome'=>'','text_launcher'=>0,'hide_bubble'=>0,'words'=>[],'design'=>[],
        'display_mode'=>'all','display_pages'=>[],'show_credit'=>1,
        'sync'=>'daily','sync_time'=>'03:00','sync_weekday'=>1,'sync_day'=>1,
        'expires'=>0,'key_months'=>0,'key_start'=>0,'keep_months'=>12,'keep_count'=>5000,
        'starters'=>'','form_widget'=>'',
        'booking_url'=>'','booking_phone'=>'','business_phone'=>'','booking_form'=>false,'locations'=>'','limit_email'=>'',
        'cc'=>'','sender'=>'','delivery'=>'instant','send_time'=>'08:00','send_weekday'=>1,'send_day'=>1,
        'include_logs'=>1,'model_cache'=>[],'security_mail'=>0,
    ];
}
function ccat_zone($config=null) {
    $zone=($config??ccat_site_config())['zone']??'site';
    return $zone==='site' ? wp_timezone() : new DateTimeZone($zone);
}
function ccat_at($timestamp,$format='M j, Y · g:i a',$config=null) {
    return wp_date($format,(int)$timestamp,ccat_zone($config));
}
function ccat_shift_months($stamp,$months,$c=null) {
    $date=(new DateTimeImmutable('@'.$stamp))->setTimezone(ccat_zone($c));
    $next=$date->modify('first day of this month')->modify(((int)$months).' months');
    return $next->setDate((int)$next->format('Y'),(int)$next->format('m'),min((int)$date->format('j'),(int)$next->format('t')))->getTimestamp();
}
function ccat_copy_defaults() {
    return [
        'open'=>'Open chat','close'=>'Minimize chat','dismiss'=>'Dismiss greeting','launch'=>'Chat now',
        'title'=>'Have a question?','choose'=>'How can we help?','ask'=>'Ask the bot','instant'=>'Get an instant answer',
        'human'=>'Message a human','note'=>'Send a note to the team','contact'=>'Contact the team directly ↗',
        'options'=>'‹ Back to options','back'=>'‹ Back to chat','chat_title'=>'Chat with the assistant','form_title'=>'Message the team',
        'chat_loading_1'=>'Getting ready...','chat_loading_2'=>'One sec...','chat_loading_3'=>'Almost there...','chat_loading_4'=>'Pulling up now...',
        'question'=>'Ask a question','placeholder'=>'Ask a question…','send'=>'Send','waiting'=>'Finding an answer…',
        'common'=>'Common questions','new_tab'=>'Opens in a new tab',
        'partial_hours'=>'I can confirm it’s by appointment only, but I don’t see hours for that day. Would another day work?','follow_choices'=>'Suggested replies',
        'mean_prefix'=>'Do you mean','confirm_yes'=>'Yes','confirm_no'=>'No','which_booking'=>'What would you like to book?',
        'photo_help'=>'Sorry, I can’t show images in the chat. Is there anything else I can help you with?',
        'education'=>'I can share general information, but I can’t assess your personal situation. What would you like me to explain about this topic?',
        'appointment_detail'=>'What would you like to know about the appointment?',
        'page_link'=>'Here you go.','which_link'=>'Which page would you like the link to?',
        'topic_article'=>'Here’s the page about that topic. What would you like to know more about?',
        'programs'=>'Here’s more information about that option. What would you like to know about it?',
        'new_chat'=>'New chat','ack'=>'Got it!','clarify'=>'Which part of my last answer would you like me to explain?',
        'more_context'=>'Could you tell me a little more about what you mean?',
        'which_topic'=>'What would you like to know more about?','which_place'=>'Which location do you mean?',
        'book_online'=>'Book online','book_phone'=>'Call to book','book_form'=>'Ask about booking',
        'call_team'=>'Call the team','call_intro'=>'You can reach us here.',
        'book_intro'=>'Here’s how to check availability and request a booking.',
        'book_fallback'=>'Contact the team to check availability and request a booking.',
        'contact_preview'=>'Disabled in preview',
        'portal_intro'=>'You can sign in through the customer portal below.',
        'portal_help'=>'Our support team can help you sign in. Here’s how to reach them.',
        'contact_intro'=>'Here’s how to reach the team.',
        'policy_help'=>'I couldn’t confirm that policy. Would you like help finding a way to contact the team?',
        'no_route'=>'I couldn’t find a way to reach the team for that. What were you hoping to ask them?',
        'source'=>'View source ↗','quote'=>'Request a Quote','failed'=>'The reply could not be retrieved. Please ask again.',
        'again'=>'Please try again.','limit'=>'Chat has reached its daily limit. Please try again tomorrow.',
        'short'=>'Please send a shorter question or reopen chat.','retry'=>'Reopen chat to continue.',
        'offline'=>'I’m having trouble connecting. Please try again in a moment.',
        'hello'=>'Hi! What can I help you with today?','thanks'=>'You’re welcome! Is there anything else I can help with?',
        'ask_event_date'=>'What date did you have in mind for the event?',
        'ask_named_event'=>'Do you know the date of the “{name}” event?',
        'event_no_match'=>'I couldn’t find that event on the calendar for {date}. Could it be listed under another name?',
        'event_alternative'=>'Another event listed that day is',
        'event_nearby'=>'Here’s a different event on a nearby date —',
        'help_food'=>'I couldn’t confirm that item on the menu. Would you like help finding something similar?',
        'help_drinks'=>'I couldn’t confirm the current selection. Is there a particular drink you’d like me to look for on the menu?',
        'help_events'=>'I couldn’t confirm that event. Here’s the calendar. Do you remember the date or another part of the name?',
        'help_page'=>'This page may help. What would you like to know more about?',
        'phone_button'=>'Call',
        'blocked'=>'I can’t create images, documents or other files here. What can I help you find out about this business?',
        'private'=>'Please don’t share keys, passwords, payment details or private contact information in chat. I removed that message. Please ask again without those details.',
        'internal'=>'I can’t share private information. What would you like to know about this business?',
        'capacity'=>'I couldn’t confirm the capacity. Would you like help finding a way to check with the team?',
        'unrelated'=>'I can only help with questions about this business. What would you like to know about our services?',
        'unknown'=>'I’m not sure yet. Could you tell me a little more about what you’re looking for?',
        'stuck'=>'I still couldn’t find an answer to that. Is there something else I can help you with?',
        'missing_detail'=>'I don’t see {detail} listed. Is there anything else you’d like me to check?',
        'missing_event_detail'=>'I don’t see {detail} listed for this event. What else would you like to know about it?',
        'missing_calendar'=>'I don’t see an event on the calendar for {date}. Would you like me to check another date?',
        'missing_event'=>'I couldn’t find that event on the calendar. Do you remember the date or part of its name?',
        'which_tickets'=>'Which event would you like tickets for?',
        'ticket_page'=>'For ticket details and current availability, open the event page and follow its ticket link.',
        'ticket_details'=>'Check the event page for ticket information.',
        'booking_button'=>'Select “{button}” on this page to check availability and book.',
        'price'=>'I couldn’t confirm the price. Would you like to request a quote?',
        'booking'=>'The team can confirm the details with you. Would you like to request a quote?',
        'noform'=>'The contact form isn’t available right now. Please try again later.','unavailable'=>'Chat isn’t available right now. Please try again later.',
    ];
}
function ccat_words($cfg=null) {
    $words=(array)(($cfg??ccat_site_config())['words']??[]);
    if(in_array($words['unknown']??'',['I don’t have a confirmed answer for that. The team can help if you’d like to ask them directly.',"I'm not sure. The team can help if you’d like to ask them directly."],true))unset($words['unknown']);
    return array_replace(ccat_copy_defaults(),$words);
}
// The editor and widget share one list. Historical phrases remain readable by replay.
function ccat284_label_groups(){
    return [
        'Widget and navigation'=>[
            'launch'=>['Chat now (launcher text)','Shown when the text launcher is on. Also used for an Elementor chat button with a blank label.'],
            'title'=>['Chat header','Header and accessible name of the chat panel.'],
            'choose'=>['Main menu prompt','Prompt above the choices when the visitor opens the main menu.'],
            'ask'=>['Ask the bot','Main menu button that opens the AI chat.'],
            'instant'=>['Ask the bot description','Second line under Ask the bot.'],
            'human'=>['Message a human','Human-contact choice when a form or link is configured. Also used for a contact button attached to a reply.'],
            'note'=>['Message a human description','Second line under the human-contact choice.'],
            'contact'=>['Direct contact link','Direct contact link in the human view when a link is available alongside that view.'],
            'form_title'=>['Contact form title','Title of the embedded contact form and its frame.'],
            'options'=>['Back to options','Returns to the menu from the chat or a human form opened from the menu.'],
            'back'=>['Back to chat','Returns to chat from a human form opened from a conversation.'],
            'new_chat'=>['New chat','Reset control once a draft, pending request or chat exists.'],
            'placeholder'=>['Question placeholder','Hint visible in an empty question input.'],
            'send'=>['Send','Submit button beside the visitor’s question.'],
            'chat_loading_1'=>['Loading phrase 1','First rotating phrase while the chat frame loads. Also the only one used for reduced motion and the stable spoken status.'],
            'chat_loading_2'=>['Loading phrase 2','Second startup phrase, only if the frame is still loading.'],
            'chat_loading_3'=>['Loading phrase 3','Third startup phrase, only if the frame is still loading.'],
            'chat_loading_4'=>['Loading phrase 4','Fourth startup phrase, then rotation restarts if needed.'],
            'open'=>['Open chat','Accessible name of the closed icon launcher. Text launchers use Chat now instead.'],
            'close'=>['Minimize chat','Accessible name of the minimize control and the open launcher.'],
            'dismiss'=>['Dismiss greeting','Accessible name of the × on the greeting flyout.'],
            'chat_title'=>['Chat frame title','Accessible title of the embedded chat frame.'],
            'question'=>['Question field name','Accessible name of the question input.'],
            'waiting'=>['Waiting for a reply','Screen readers announce this while the thinking dots are visible.'],
            'common'=>['Common questions','Accessible group name for the first-question buttons. The individual questions live under Common questions.'],
            'follow_choices'=>['Suggested replies','Screen readers announce this group when a saved reply includes suggested answers.'],
            'new_tab'=>['New tab notice','Added to the accessible name of links that open a new tab, including the ChattyCat credit.'],
        ],
        'Buttons and actions'=>[
            'book_online'=>['Book online','Text of the booking link when the reply offers booking and the site has an eligible booking URL.'],
            'book_phone'=>['Call to book','Text before the booking number when a booking phone action is offered.'],
            'book_form'=>['Booking form','Button for a configured booking form when the booking action is offered and the form is available.'],
            'quote'=>['Request a Quote','Shown in the Design preview and on saved replies that include a quote button.'],
            'call_team'=>['Call the team','Button for the configured public phone action. The saved number is appended.'],
            'phone_button'=>['Call a number','Button created from a phone number in approved answer text, unless an existing action already supplies that number.'],
            'portal_intro'=>['Customer portal introduction','Appears above the approved portal button for a sign-in request. Edit the button label under Knowledge Base → Approved Links.'],
            'portal_help'=>['Sign-in help','A visitor needs sign-in help or no approved portal is configured and support is available.'],
            'contact_intro'=>['Contact introduction','ChattyCat offers support when a reply is withheld or an action is unavailable.'],
            'no_route'=>['No contact method','A support fallback has no usable form, contact link or general phone action.'],
            'page_link'=>['Link introduction','A reply contains only an approved link and needs a short introduction.'],
            'contact_preview'=>['Preview notice','A contact action is disabled during a private test.'],
        ],
        'Security messages'=>[
            'private'=>['Sensitive information','A visitor includes sensitive data that ChattyCat removes before answering.'],
            'internal'=>['Internal or private request','Someone asks for private records, administrator access or hidden instructions.'],
            'blocked'=>['Unsupported task','A visitor requests an unsupported task, such as creating an image or file.'],
        ],
        'System and error messages'=>[
            'unknown'=>['Unknown or outdated information','A final check removes an outdated event. The AI writes its own replies for ordinary unanswered questions.'],
            'noform'=>['Form unavailable','An embedded human form is unavailable or returns empty content.'],
            'offline'=>['Connection interrupted','The service times out or cannot finish reading the sources or answering.'],
            'failed'=>['Reply unavailable','The widget cannot recover a pending answer after retrying, for example after a disrupted connection.'],
            'again'=>['Empty reply','The response reaches the widget with neither an answer nor a message.'],
            'limit'=>['Request limit reached','The site reaches a request limit, including the daily AI limit.'],
            'short'=>['Invalid question or session','A question is empty or too long, or the session details are invalid.'],
            'retry'=>['Reopen chat','A saved reply is missing or conflicts with the current chat.'],
            'unavailable'=>['Chat unavailable','The requested chatbot is unavailable.'],
        ],
    ];
}
function ccat284_labels_active(){
    return array_merge(...array_values(ccat284_label_groups()));
}
function ccat284_widget_words($config){
    return array_intersect_key(ccat_words($config),ccat284_labels_active());
}
function ccat_say($key) {return ccat_words()[$key];}
// Keep these expressions compatible with both PHP and browser RegExp.
// Treat a matching visitor turn as a unit, including unlabeled text around a secret.
function ccat_guard_rules() {
    return [
        'secret'=>'(?:\b(?:sk[-_]|rk_live_|gh[pousr]_|github_pat_|xox[baprs]-)[A-Za-z0-9_-]{8,}|\bAKIA[A-Z0-9]{16}\b|\beyJ[\w-]{6,}\.[\w-]+\.[\w-]+|\bbearer\s+[a-z0-9._+/=-]{10,}|\b(?:api[ _-]?key|access[ _-]?token|client[ _-]?secret|password|passwd|passcode|authorization|token|secret|cvv|cvc|security code|pin)\b["\x27]?\s*(?:[:=]|\bis\b)\s*\S+|-----BEGIN (?:[A-Z ]+ )?PRIVATE KEY-----|\b\d{3}[- ]\d{2}[- ]\d{4}\b|(?:\d[ -]?){12,18}\d)',
        'visitor'=>'(?:\b(?:(?:account|acct|customer|loan|routing)[ -]?(?:number|no\.?|id|#)|(?:verification|reset|recovery|security|one[ -]?time|login|sign[ -]?in|access|2fa|mfa)[ -]?code|otp|passcode|pin)\s*(?:is\b|[:=#-])?\s*(?:[a-z_-]*\d){3}|\b(?:account|acct)\s*#\s*\w+|\b(?:portal|log[ -]?in|sign[ -]?in)\b.{0,90}\b(?:code|pin|number|account|otp)?\s*[:#=]?\s*\d{4,}\b|\b(?:my )?(?:account number|(?:verification|reset|recovery|login|access) code|password|passcode|pin|otp)\s*(?:is\b|[:=#])\s*\S+|\b(?:my (?:(?:full )?name|home address|date of birth|address|dob|user ?name|login(?! is not working[?!. ]*$)|account number)|(?:verification|reset|one[- ]time|recovery) code)\s*(?:is\b|[:=#])\s*\S+|[^\s@]+@[^\s@]+|(?:\+?\d[\s().-]*){9,}\d|\b(?:ssn|social security(?: number)?|credit card(?: number)?|debit card|passport number|routing number)\s*(?:is|[:=#])?\s*\d+|\b(?:my )?(?:password|passcode|api[ _-]?key|secret|token)\s+[\w./+=-]{8,})',
        'marker'=>'[private message removed]',
    ];
}
function ccat_sensitive($text,$visitor=true) {
    $r=ccat_guard_rules();
    return str_contains($text,$r['marker']) || preg_match('~'.$r['secret'].'~iu',$text)!==0
        || ($visitor && preg_match('~'.$r['visitor'].'~iu',$text)!==0);
}
function ccat_mask($text,$visitor=true) {
    return ccat_sensitive($text,$visitor) ? ccat_guard_rules()['marker'] : $text;
}
function ccat_colors() {
    return [
        'Launcher and flyout'=>['bubble'=>'#ffffff','flyout'=>'#ffffff','flyout_text'=>'#171717','focus'=>'#2472ca'],
        'Thinking dots'=>['dots_active'=>'#116756','dots_idle'=>'#c4d5d3'],
        'Message a human button'=>['handoff_bg'=>'#193a3b','handoff_text'=>'#ffffff','handoff_border'=>'#193a3b','handoff_hover'=>'#116756','handoff_hover_text'=>'#ffffff','handoff_focus'=>'#2472ca'],
        'Panel and menu'=>['header'=>'#090909','heading'=>'#ffffff','surface'=>'#ffffff','text'=>'#171717','muted'=>'#575757','border'=>'#d6dbe2','card'=>'#ffffff'],
        'Common question buttons'=>['starter_bg'=>'#505763','starter_text'=>'#ffffff','starter_border'=>'#505763','starter_hover'=>'#303743','starter_hover_text'=>'#ffffff'],
        'Conversation'=>['bot_bg'=>'#f3f3f3','bot_text'=>'#181818','user_bg'=>'#e7edf5','user_text'=>'#171717','links'=>'#155889','field'=>'#ffffff','field_text'=>'#171717','hint'=>'#626a74','send_bg'=>'#141414','send_text'=>'#ffffff','cta_text'=>'#ffffff','cta_bg'=>'#141414'],
        'Human form'=>['form_bg'=>'#ffffff','form_text'=>'#191919','form_field'=>'#ffffff','form_input'=>'#191919','form_border'=>'#94989e','form_placeholder'=>'#606875','form_error'=>'#a22020','form_submit'=>'#ffffff','form_button'=>'#141414','form_button_border'=>'#141414','form_link'=>'#155889'],
    ];
}
function ccat_fonts() {
    return ['inherit'=>'Use website font','system-ui'=>'System UI','Arial'=>'Arial','Helvetica'=>'Helvetica','Verdana'=>'Verdana','Tahoma'=>'Tahoma','Trebuchet MS'=>'Trebuchet MS','Georgia'=>'Georgia','Times New Roman'=>'Times New Roman','Courier New'=>'Courier New','Inter'=>'Inter','Roboto'=>'Roboto','Open Sans'=>'Open Sans','Montserrat'=>'Montserrat','Lato'=>'Lato','Poppins'=>'Poppins','custom'=>'Custom font family'];
}
function ccat_hex($input) {
    if (!is_string($input) || !preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/iD',trim($input),$match)) return '';
    $digits=strtolower($match[1]);
    if (strlen($digits)===3) $digits=preg_replace('/(.)/','$1$1',$digits);
    return '#'.$digits;
}
// Each value describes its control, default pixel value and allowed maximum.
function ccat_positions(){
    return ['bottom-right'=>'Bottom right','bottom-left'=>'Bottom left','bottom-center'=>'Bottom center',
        'top-right'=>'Top right','top-left'=>'Top left','top-center'=>'Top center'];
}
function ccat_launcher_effects(){
    return ['off'=>'Off','bounce'=>'Bounce','wiggle'=>'Wiggle','spin'=>'360° spin','hello'=>'Say “Hi!”','pulse'=>'Pulse ring','shine'=>'Passing shine'];
}
function ccat_dimensions() {
    return [
        'launch_icon_desktop'=>['Desktop icon diameter',58,96,44],
        'launch_icon_mobile'=>['Mobile icon diameter',58,96,44],
        'launch_text_desktop'=>['Desktop text button height',50,96,44],
        'launch_text_mobile'=>['Mobile text button height',50,96,44],
        'edge_x'=>['Side margin',20,500],
        'edge_y'=>['Top or bottom margin',18,500],
        'dot_size'=>['Dot diameter',8,24,3],
        'handoff_width'=>['Border width',1,8],
        'handoff_radius'=>['Corner radius',16,100],
        'handoff_x'=>['Horizontal padding',12,48],
        'handoff_y'=>['Vertical padding',6,32],
        'launcher_radius'=>['Text launcher',28,100],
        'icon_radius'=>['Chat icon',29,100],
        'choice_radius'=>['Menu buttons',10,100],
        'starter_radius'=>['Common questions',7,100],
        'field_radius'=>['Chat message field',8,100],
        'send_radius'=>['Send button',8,100],
        'cta_radius'=>['Quote button',8,100],
        'form_field_radius'=>['Human form fields',3,100],
        'form_button_radius'=>['Human form submit button',8,100],
        'form_button_width'=>['Submit border width',0,8],
    ];
}
function ccat_design($cfg) {
    $defaults=array_merge(...array_values(ccat_colors()));
    $defaults['form_button']=$defaults['cta_bg']=$cfg['color']??'#141414';
    $defaults['position']='bottom-right';
    $defaults['launch_effect']='bounce';
    $defaults['launch_interval']=5;
    foreach (['header','body','form','handoff'] as $area) $defaults+=[$area.'_font'=>'inherit',$area.'_custom'=>'',$area.'_size'=>13,$area.'_weight'=>$area==='header'?600:400];
    $defaults['handoff_weight']=600;
    $defaults['form_button_border']=$cfg['design']['form_button']??$defaults['form_button'];
    $defaults+=['starter_size'=>13,'starter_weight'=>600];
    foreach (ccat_dimensions() as $key=>$spec) $defaults[$key]=$spec[1];
    return array_replace($defaults,$cfg['design']??[]);
}
function ccat_starters($text) {
    $buttons=[];
    foreach (preg_split('/\R/',(string)$text) as $line) {
        if (trim($line)==='') continue;
        $parts=array_map('trim',explode('|',$line,2));
        $buttons[]=[$parts[0],$parts[1]??$parts[0]];
    }
    return $buttons;
}
function ccat_save_more(&$c,$d,$prior) {
    if (!isset($d['dashboard'])) return true;
    $c['starters']=sanitize_textarea_field($d['starters']??$prior['starters']);
    $buttons=ccat_starters($c['starters']);
    if (count($buttons)>12) return new WP_Error('starters','Choose up to 12 common questions.');
    foreach ($buttons as [$label,$question]) {
        if ($label==='' || $question==='' || !preg_match('/^.{1,120}$/usD',$label) || !preg_match('/^.{1,500}$/usD',$question)) {
            return new WP_Error('starters','Give each common question a label of up to 120 characters and a question of up to 500 characters.');
        }
    }
    $c['zone']=$d['zone']??'site';
    if ($c['zone']!=='site' && !in_array($c['zone'],timezone_identifiers_list(),true)) return new WP_Error('zone','Choose a valid time zone.');
    foreach (['text_launcher','hide_bubble','include_logs','security_mail'] as $key) $c[$key]=empty($d[$key])?0:1;
    foreach (['bot_name','welcome'] as $key) $c[$key]=sanitize_text_field($d[$key]??'');
    $id=absint($d['avatar_id']??0);
    if ($id && !wp_attachment_is_image($id)) return new WP_Error('avatar','Select an image in the Media Library.');
    $c['avatar_id']=$id;
    $c['avatar']=$id ? (wp_get_attachment_image_url($id,'thumbnail') ?: '') : (!empty($d['avatar_clear'])?'':$prior['avatar']);
    $c['words']=[];
    foreach (ccat_copy_defaults() as $k=>$default) {
        // A hidden or omitted field must survive an ordinary settings save.
        if(!isset($d['words'][$k])){
            if(isset($prior['words'][$k]))$c['words'][$k]=$prior['words'][$k];
            continue;
        }
        $value=sanitize_text_field($d['words'][$k]);
        if ($value!=='' && $default!==$value) $c['words'][$k]=$value;
    }
    $design=[];
    $dimensions=ccat_dimensions();
    foreach (ccat_design($prior) as $k=>$value) {
        $v=$d['design'][$k]??$value;
        if ($k==='position') {
            if(!is_string($v) || !isset(ccat_positions()[$v]))return new WP_Error('position','Choose a valid chat position.');
            $design[$k]=$v;
        }
        elseif ($k==='launch_effect'){
            if(!is_string($v) || !isset(ccat_launcher_effects()[$v]))return new WP_Error('launch_effect','Choose a listed launcher animation.');
            $design[$k]=$v;
        }
        elseif ($k==='launch_interval'){
            if(!is_scalar($v) || !ctype_digit((string)$v) || (int)$v<5 || (int)$v>300)return new WP_Error('launch_interval','Choose a whole number from 5 to 300 seconds for the launcher animation.');
            $design[$k]=(int)$v;
        }
        elseif (str_ends_with($k,'_font')) $design[$k]=isset(ccat_fonts()[$v])?$v:'inherit';
        elseif (isset($dimensions[$k])) {
            [$label,,$max]=$dimensions[$k];
            $min=$dimensions[$k][3]??0;
            if (!is_scalar($v) || !ctype_digit((string)$v) || (int)$v<$min || (int)$v>$max) return new WP_Error('dimensions',$label.' must be a whole number between '.$min.' and '.$max.' pixels.');
            $design[$k]=(int)$v;
        }
        elseif (str_ends_with($k,'_size')) $design[$k]=min(28,max(12,(int)$v));
        elseif (str_ends_with($k,'_weight')) $design[$k]=min(900,max(300,(int)$v));
        elseif (str_ends_with($k,'_custom')) $design[$k]=preg_replace('/[^\pL\pN _-]/u','',sanitize_text_field($v));
        else {
            $design[$k]=ccat_hex($v);
            if (!$design[$k]) return new WP_Error('color','Use a valid hex color such as #24364B for '.str_replace('_',' ',$k).'.');
        }
    }
    $c['design']=$design;
    foreach (['keep_months'=>120,'keep_count'=>1000000,'key_months'=>120] as $key=>$max) {
        $v=$d[$key]??$prior[$key];
        if (!ctype_digit((string)$v) || (int)$v>$max) return new WP_Error('limits','Check your retention values.');
        $c[$key]=(int)$v;
    }
    if (empty($c['secret'])) $c['expires']=$c['key_start']=0;
    elseif (!empty($d['renew']) || $prior['secret']!==$c['secret'] || !$prior['key_start'] || (!$prior['key_months'] && $c['key_months'])) $c['key_start']=time();
    $c['expires']=$c['key_start'] && $c['key_months'] ? ccat_shift_months($c['key_start'],$c['key_months'],$c) : 0;
    if ($c['expires'] && $c['expires']<=time()) return new WP_Error('expiry','That expiration date has passed. Restart the timer to use this period.');
    $c['delivery']=in_array($d['delivery']??'',['off','instant','daily','weekly','monthly'],true)?$d['delivery']:'off';
    $cc=preg_split('/[\s,;]+/',trim($d['cc']??''),-1,PREG_SPLIT_NO_EMPTY);
    $c['sender']=trim($d['sender']??'');
    if (count($cc)>25 || ($c['sender'] && !is_email($c['sender']))) return new WP_Error('mail','Check the sender and use at most 25 CC addresses.');
    foreach ($cc as $address) if (!is_email($address)) return new WP_Error('mail','Check each CC address.');
    $c['cc']=implode(', ',array_diff(array_unique($cc),[$c['inbox']]));
    if (in_array($c['delivery'],['daily','weekly','monthly'],true) && !$c['inbox']) return new WP_Error('mail','Enter a recipient to schedule QA reports.');
    return ccat_save_clock($c,$d,'send');
}
function ccat_save_clock(&$c,$d,$p) {
    $t=$d[$p.'_time']??$c[$p.'_time'];
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$t)) return new WP_Error('time','Choose a valid time.');
    $c[$p.'_time']=$t;
    $c[$p.'_weekday']=max(1,min(7,(int)($d[$p.'_weekday']??1)));
    $c[$p.'_day']=max(1,min(31,(int)($d[$p.'_day']??1)));
    return true;
}
add_action('wp_ajax_ccat_models',function(){
    ccat_verify_admin();
    $key=ccat_token();
    if (!$key) wp_send_json_error('Save the site key before refreshing models.');
    $res=wp_remote_get('https://api.openai.com/v1/models',['headers'=>['Authorization'=>'Bearer '.$key],'redirection'=>0,'timeout'=>15]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res)!==200) wp_send_json_error('Could not list models. Check the project key and model permissions.');
    $items=json_decode(wp_remote_retrieve_body($res),true)['data']??[];
    $ids=[];
    foreach ($items as $item) {
        $id=$item['id']??'';
        if (preg_match('/^gpt-[0-9][a-z0-9.-]*$/D',$id) && !preg_match('/audio|image|realtime|transcrib|search|codex|tts|research|embed|instruct|vision|moderation|computer|responses/',$id)) $ids[]=$id;
    }
    if (!$ids) wp_send_json_error('No matching GPT text models were returned.');
    rsort($ids,SORT_NATURAL);
    update_option('ccat_available_models',$ids,false);
    wp_send_json_success($ids);
});
