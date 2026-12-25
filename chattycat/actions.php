<?php
defined('ABSPATH') || exit;

// The model cannot supply an action destination. Resolve these from local
// settings every time the widget loads, including restored conversations.
function ccat_dial($value) {
    if (!is_string($value) || !preg_match('/^\+?[\d(). -]{7,32}$/D',$value)) return '';
    $digits=preg_replace('/\D/','',$value);
    if (strlen($digits)<7 || strlen($digits)>15) return '';
    if (str_starts_with($value,'+')) return 'tel:+'.$digits;
    if (strlen($digits)===10) return 'tel:+1'.$digits;
    return 'tel:'.(strlen($digits)===11 && $digits[0]==='1'?'+':'').$digits;
}
function ccat_booking_url($url) {
    if (!is_string($url) || !str_starts_with($url,'https://') || !filter_var($url,FILTER_VALIDATE_URL) || preg_match('~[\s\\\\]|%0[ad]~i',$url)) return '';
    $parts=wp_parse_url($url);
    return !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) && !ccat_sensitive($url,false)?$url:'';
}
function ccat_locations($text) {
    $places=[];
    foreach (preg_split('/\R/u',$text,-1,PREG_SPLIT_NO_EMPTY) as $line) {
        if (!trim($line)) continue;
        $fields=array_map('trim',explode('|',$line));
        if (count($fields)!==2 || !$fields[0] || !$fields[1] || strlen($fields[0])>80 || strlen($fields[1])>300 ||
            ccat_sensitive($line,false) || preg_match('~https?://~i',$line) || isset($places[strtolower($fields[0])])) return false;
        $places[strtolower($fields[0])]=$fields;
    }
    return count($places)<=40?array_values($places):false;
}
function ccat_save_actions(&$c,$data) {
    if (isset($data['limit_email'])) {
        $address=trim((string)$data['limit_email']);
        if ($address!=='' && !is_email($address)) return new WP_Error('limit_email','Check the admin alert email address.');
        $c['limit_email']=$address;
    }
    foreach (['booking_phone','business_phone'] as $key) {
        if (!isset($data[$key])) continue;
        $v=trim((string)$data[$key]);
        if ($v!=='' && !ccat_dial($v)) return new WP_Error('phone','Check the phone numbers under Booking & Actions.');
        $c[$key]=$v;
    }
    if (isset($data['booking_url'])) {
        $url=trim((string)$data['booking_url']);
        if ($url!=='' && !ccat_booking_url($url)) return new WP_Error('booking_url','Use a public HTTPS booking address without credentials.');
        $c['booking_url']=$url;
    }
    if (isset($data['locations'])) {
        $text=sanitize_textarea_field($data['locations']);
        if (ccat_locations($text)===false) return new WP_Error('locations','Enter up to 40 locations, each with a unique name and an address separated by |.');
        $c['locations']=$text;
    }
    if (isset($data['actions_present']) || isset($data['booking_form'])) $c['booking_form']=!empty($data['booking_form']);
    return true;
}
function ccat_contact_link($config) {
    if (!empty($config['contact'])) return $config['contact'];
    $page=get_page_by_path('contact');
    if ($page && $page->post_status==='publish' && !$page->post_password) return get_permalink($page);
    return '';
}
function ccat_action_routes($c) {
    $routes=['book'=>[],'call'=>[],'human'=>[]];
    $native=ccat_form_ready($c);
    $link=ccat_contact_link($c);
    if ($native || $link) $routes['human']['contact_team']=['label'=>'human','href'=>''];
    if(empty($c['booking_url']) && function_exists('ccat12_bookings')) {
        $auto=ccat12_bookings();
        if(count($auto)===1) $c['booking_url']=array_key_first($auto);
    }
    if ($url=ccat_booking_url($c['booking_url']??'')) $routes['book']['book_online']=['label'=>'book_online','href'=>$url];
    if ($tel=ccat_dial($c['booking_phone']??'')) $routes['book']['book_phone']=['label'=>'book_phone','href'=>$tel,'number'=>$c['booking_phone']];
    if (!empty($c['booking_form']) && $native) $routes['book']['book_form']=['label'=>'book_form','href'=>''];
    $phone=($c['business_phone']??'') ?: (str_starts_with($link,'tel:')?substr($link,4):'');
    if ($tel=ccat_dial($phone)) $routes['call']['call_team']=['label'=>'call_team','href'=>$tel,'number'=>$phone];
    elseif (isset($routes['book']['book_phone'])) $routes['call']['book_phone']=$routes['book']['book_phone'];
    if (!$routes['human'] && isset($routes['call']['call_team'])) $routes['human']=$routes['call'];
    return $routes;
}
function ccat_action_reply($kind,$config) {
    $routes=ccat_action_routes($config);
    $action=$routes[$kind]?$kind:'human';
    if (!$routes[$action]) return ccat_response(ccat_say('no_route'),'','contact');
    $message=ccat_say($kind==='book'?($action==='book'?'book_intro':'book_fallback'):($action==='call'?'call_intro':'contact_intro'));
    foreach ($routes[$action] as $route) {
        if (!empty($route['number'])) $message.="\n".$route['number'];
    }
    return ccat_response($message,$action);
}
function ccat_actions_panel($c) {
    ?>
    <section class="cat-card">
        <h2>Booking options</h2>
        <p>Choose any combination. A booking request shows these choices immediately, even when Request a Quote is off. With no URL, ChattyCat can find one approved booking page automatically. Control discovery in Performance &amp; Limits. If no route is available, the team contact option is used.</p>
        <div class="cat-grid"><?php
            ccat_input('booking_url','Booking URL',$c['booking_url'],'url','placeholder="https://…"');
            ccat_input('booking_phone','Booking phone',$c['booking_phone'],'tel');
        ?></div>
        <input type="hidden" name="actions_present" value="1">
        <?php ccat_toggle('booking_form','Use the existing human contact form for booking inquiries',$c); ?>
        <p><?php echo ccat_form_ready($c)?'Your current contact form is available.':'Select an active Gravity Forms or Elementor form in General to show a form button.'; ?> Booking actions never confirm a reservation.</p>
    </section>
    <section class="cat-card">
        <h2>Phone and locations</h2>
        <div class="cat-grid"><?php ccat_input('business_phone','Public contact phone',$c['business_phone'],'tel'); ?></div>
        <p>Include a country code for international numbers. Only enter details approved for public use.</p>
        <label>Locations · one name and address per line
        <textarea rows="5" name="locations" placeholder="Downtown | 123 Example Street, City&#10;North | 456 Example Avenue, City"><?php echo esc_textarea($c['locations']); ?></textarea></label>
        <p>Use these names in the Knowledge Base for branch-specific hours. Button labels are in Widget text.</p>
    </section>
    <?php
}
