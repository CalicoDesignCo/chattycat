<?php
defined('ABSPATH') || exit;

function ccat_site_config() {
    $legacy = array_intersect_key((array)get_option('ccat_site_config',[]), array_flip(['greeting','delay','color','provider','avatar','form','contact']));
    $saved=get_option('ccat_local_config',null);
    // Older versions stored an answer mode. Normalize it at read time as well as on save.
    // Do not turn on retention for upgraded sites that previously had no limits.
    if (is_array($saved)) {
        $saved['conversation_mode']='ai';
        $saved+=['keep_months'=>0,'keep_count'=>0];
    } elseif (!get_option('ccat16_fresh') && ccat_bot_id()) {
        $saved=['keep_months'=>0,'keep_count'=>0];
    }
    return wp_parse_args($saved??[], $legacy + [
        'greeting'=>'Hi there! How can we help you today?', 'delay'=>15, 'color'=>'#f95608',
        'avatar'=>'', 'provider'=>'link', 'contact'=>'', 'form'=>0, 'limit'=>50, 'quote_cta'=>false,
        'model'=>'gpt-5.4-mini', 'reasoning_effort'=>'default', 'inbox'=>'', 'enabled'=>false, 'preview'=>false, 'secret'=>'',
    ]+ccat_defaults());
}
function ccat_cipher_key() {
    return hash('sha256',wp_salt('auth').'|chattycat|'.get_current_blog_id(),true);
}
function ccat_encrypt($key) {
    // Keep the existing base64(nonce || secretbox) layout on native PHP and WordPress.
    $nonce = random_bytes(24);
    return base64_encode($nonce.sodium_crypto_secretbox($key,$nonce,ccat_cipher_key()));
}
function ccat_token() {
    $config=ccat_site_config();
    if (($config['expires'] && time()>=$config['expires']) || !is_string($config['secret'])) return '';
    $bytes = base64_decode($config['secret'],true);
    if (!$bytes || strlen($bytes)<41) return '';
    try {
        return sodium_crypto_secretbox_open(substr($bytes,24),substr($bytes,0,24),ccat_cipher_key()) ?: '';
    } catch (Throwable $error) {
        return '';
    }
}

// Resolve old bookmarks before WordPress checks menu access (before admin_init).
add_action('admin_menu',static function(){
    global $pagenow;
    if($pagenow!=='admin.php' || !current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'GET')!=='GET')return;
    $dest=ccat250_legacy_page($_GET['page']??'');
    if($dest){wp_safe_redirect(admin_url('admin.php?page='.$dest));exit;}
},1);
function ccat250_legacy_page($slug){
    return match($slug){
        'ccat-coverage'=>'ccat-knowledge',
        'ccat-visibility'=>'chattycat&section=advanced',
        default=>''
    };
}
add_action('admin_menu',function () {
    add_menu_page('ChattyCat','ChattyCat','manage_options','chattycat','ccat_settings_page','dashicons-format-chat');
    add_submenu_page('chattycat','Settings','Settings','manage_options','chattycat','ccat_settings_page');
    add_submenu_page('chattycat','Knowledge Base','Knowledge Base','manage_options','ccat-knowledge','ccat_library_page');
    add_submenu_page('chattycat','Testing','Testing','manage_options','ccat-testing','ccat12_lab');
    add_submenu_page('chattycat','Performance & Limits','Performance & Limits','manage_options','ccat-limits','ccat12_performance');
    add_submenu_page('chattycat','ChattyCat Stats','Stats','manage_options','ccat-stats','ccat_stats_page');
});
add_action('admin_post_ccat_save',function () {
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat_save');
    $result = ccat_save_settings(wp_unslash($_POST));
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()),'ChattyCat',['back_link'=>true]);
    wp_safe_redirect(admin_url('admin.php?page=chattycat&saved=1'));
    exit;
});
function ccat_save_settings($data) {
    $id = ccat_bot_id();
    if (!$id) return new WP_Error('bot','Reactivate ChattyCat to restore the local bot.');
    $config = ccat_site_config();
    $prior=$config;
    if (isset($data['dashboard'])) {
        $data['ccat_pages']=implode("\n",ccat_pages($id));
        if (empty($data['imported'])) {
            $data['faq']=get_post_field('post_content',$id,'raw');
            $data['ccat_instructions']=get_post_meta($id,'_ccat_instructions',true);
        }
    }
    $origin = ccat_origin();
    $urls = array_unique(array_filter(array_map('trim',preg_split('/\R/',$data['ccat_pages'] ?? ''))));
    foreach ($urls as $url) {
        if (!ccat_valid_source($url,$origin)) return new WP_Error('url','Use public HTTPS pages on this site without fragments.');
    }
    $config['inbox'] = trim($data['inbox'] ?? '');
    if ($config['inbox'] && !is_email($config['inbox'])) return new WP_Error('inbox','Enter one valid inbox address.');
    $config['model'] = trim($data['model'] ?? '');
    if (!preg_match('/^gpt-[a-z0-9.-]+$/D',$config['model'])) return new WP_Error('model','Enter a GPT text model ID.');
    $effort=$data['reasoning_effort']??($config['model']===$prior['model']?$prior['reasoning_effort']:'default');
    if(!is_string($effort) || !isset(ccat211_efforts()[$effort]))return new WP_Error('effort','Choose a listed reasoning effort.');
    $config['reasoning_effort']=ccat211_effort(['model'=>$config['model'],'reasoning_effort'=>$effort]);
    $guard=ccat_guard_save($config,$data,$prior);
    if (is_wp_error($guard)) return $guard;
    $config['enabled'] = !empty($data['enabled']);
    $config['preview'] = !empty($data['preview']);
    if ($config['enabled'] && $config['preview']) return new WP_Error('mode','Choose either administrator preview or public chat.');
    $token = trim($data['api_key'] ?? '');
    if (!empty($data['remove_key'])) {
        $config['secret'] = '';
        $config['enabled'] = false;
    } elseif ($token!=='') {
        if (!preg_match('/^sk-[a-zA-Z0-9_-]{16,}$/D',$token)) return new WP_Error('key','Check your OpenAI project API key.');
        try {
            $config['secret'] = ccat_encrypt($token);
        } catch (Throwable $error) {
            return new WP_Error('key_storage','ChattyCat could not save the project key securely. Ask your site administrator to check PHP Sodium support.');
        }
    } elseif ($config['enabled'] && !ccat_token()) {
        return new WP_Error('missing','Save a valid API key before enabling chat.');
    }
    $config['provider'] = in_array($data['provider'] ?? '',['gravity','elementor','link'],true) ? $data['provider'] : 'link';
    $config['form'] = absint($data['form'] ?? 0);
    if (isset($data['dashboard'])) {
        $selected=ccat_save_form($config,$data,$prior);
        if (is_wp_error($selected)) return $selected;
    } else $config['form_widget']='';
    $config['quote_cta'] = !empty($data['quote_cta']);
    $config['contact'] = esc_url_raw($data['contact'] ?? '',['https','tel','mailto']);
    $config['avatar'] = esc_url_raw($data['avatar'] ?? '',['https']);
    $config['color'] = ccat_hex($data['color'] ?? $prior['color']);
    if (!$config['color']) return new WP_Error('color','Enter a valid hex color for the launcher accent, such as #24364B.');
    $config['greeting'] = sanitize_text_field($data['greeting'] ?? '');
    $config['delay'] = max(0,min(3600,(int)($data['delay'] ?? 15)));
    $config['limit'] = max(1,min(10000,(int)($data['limit'] ?? 50)));
    $actions=ccat_save_actions($config,$data);
    if (is_wp_error($actions)) return $actions;
    $more=ccat_save_more($config,$data,$prior);
    if (is_wp_error($more)) return $more;
    $faq = sanitize_textarea_field($data['faq'] ?? '');
    if (strlen($faq)>32000) return new WP_Error('faq','Shorten the FAQ to 32 KB or less.');
    $result = wp_update_post(wp_slash(['ID'=>$id,'post_title'=>sanitize_text_field($data['name'] ?? get_bloginfo('name')),'post_content'=>$faq]),true);
    if (is_wp_error($result)) return $result;
    $old = get_post_meta($id,'_ccat_pages',true) ?: [];
    update_post_meta($id,'_ccat_origin',$origin);
    update_post_meta($id,'_ccat_brand',absint($data['brand'] ?? 0));
    update_post_meta($id,'_ccat_instructions',wp_slash(sanitize_textarea_field($data['ccat_instructions'] ?? '')));
    update_post_meta($id,'_ccat_pages',wp_slash(array_values($urls)));
    foreach (array_diff($old,$urls) as $url) {
        delete_post_meta($id,ccat_source_key($url));
        wp_clear_scheduled_hook('ccat_sync_source',[$id,$url]);
    }
    foreach (array_diff($urls,$old) as $url) wp_schedule_single_event(time(),'ccat_sync_source',[$id,$url]);
    try {
        $saved = update_option('ccat_local_config',$config,false);
        // WordPress also returns false for an unchanged option.
        if (!$saved && $prior['secret']!==$config['secret']) {
            return new WP_Error('key_storage','WordPress could not save the project key change. Check database access and try again.');
        }
    } catch (Throwable $error) {
        return new WP_Error('settings_storage','WordPress could not save the ChattyCat settings. Check database access and try again.');
    }
    if ($prior['limit']!==$config['limit'] || $prior['limit_email']!==$config['limit_email']) ccat_limit_alert($id);
    if ($prior['secret']!==$config['secret']) delete_option('ccat_available_models');
    ccat_plan_changes($prior,$config);
    return true;
}
