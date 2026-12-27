<?php
defined('ABSPATH') || exit;
function ccat_table() {
    global $wpdb;
    return $wpdb->prefix . 'chattycat_local_turns';
}
function ccat_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = ccat_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        bot bigint unsigned NOT NULL,
        brand_id bigint unsigned NOT NULL DEFAULT 0,
        session char(36) NOT NULL,
        created datetime NOT NULL,
        question text NOT NULL,
        answer text NOT NULL,
        recipient char(64) NOT NULL DEFAULT '',
        mailed tinyint NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY thread (bot,session,id),
        KEY delivery (mailed,created)
    ) $charset;");
    if (!ccat_bot_id()) {
        if(get_option('ccat_local_config',false)===false)add_option('ccat16_fresh',1,'',false);
        $id = wp_insert_post(['post_type'=>'ccat_local_bot','post_title'=>get_bloginfo('name'),'post_status'=>'publish'],true);
        if (is_wp_error($id)) wp_die(esc_html($id->get_error_message()));
        update_option('ccat_local_id',$id,false);
        if(get_option('ccat_local_config',false)===false && get_option('ccat16_policy',false)===false)
            update_post_meta($id,'_ccat261_setup',1);
    }
    update_post_meta(ccat_bot_id(),'_ccat_origin',ccat_origin());
}

function ccat_bot_id() {
    $id = (int)get_option('ccat_local_id');
    return $id && get_post_type($id)==='ccat_local_bot' ? $id : 0;
}
function ccat_origin() {
    $parts = wp_parse_url(home_url('/'));
    return $parts['scheme'].'://'.strtolower($parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');
}
add_action('init',function () {
    register_post_type('ccat_local_bot',['public'=>false,'show_ui'=>false,'can_export'=>false,'supports'=>['title','editor']]);
});
function ccat_preview() {
    return !empty(ccat_site_config()['preview']) && current_user_can('manage_options');
}
function ccat_live() {
    $config = ccat_site_config();
    $allowed = !empty($config['preview']) ? ccat_preview() : !empty($config['enabled']);
    return $allowed && ccat_bot_id() && get_post_meta(ccat_bot_id(),'_ccat_origin',true)===ccat_origin();
}
add_action('template_redirect',function () {
    if (ccat_preview() || ccat13_grant()) nocache_headers();
},1);
function ccat_public_bot($id) {
    return ccat_live() && $id===ccat_bot_id() ? get_post($id) : null;
}
add_action('template_redirect', function () {
    if (!isset($_GET['chattycat'])) return;
    $bot = ccat_public_bot(absint($_GET['chattycat']));
    if (!$bot) { status_header(404); exit; }
    nocache_headers();
    header('Referrer-Policy: no-referrer');
    header('Content-Security-Policy: frame-ancestors '.get_post_meta($bot->ID,'_ccat_origin',true));
    $preview_nonce = ccat_preview() ? wp_create_nonce('wp_rest') : '';
    $c13_test=false;
    if(isset($_GET['ccat_testing'])){
        $c13_test=ccat13_grant();
        if(!$c13_test){status_header(403);exit;}
        $preview_nonce=wp_create_nonce('wp_rest');
    }
    include __DIR__.'/widget.php';
    exit;
});
require_once __DIR__.'/preferences.php';
require_once __DIR__.'/skin.php';
require_once __DIR__.'/settings.php';
require_once __DIR__.'/actions.php';
require_once __DIR__.'/limit-alerts.php';
require_once __DIR__.'/dashboard.php';
require_once __DIR__.'/planning.php';
require_once __DIR__.'/insights.php';
require_once __DIR__.'/security.php';
require_once __DIR__.'/review.php';
require_once __DIR__.'/client-report.php';
require_once __DIR__.'/client-pdf.php';
require_once __DIR__.'/digest.php';
require_once __DIR__.'/manual.php';
require_once __DIR__.'/forms.php';
require_once __DIR__.'/site.php';
require_once __DIR__.'/knowledge.php';
require_once __DIR__.'/discovery.php';
require_once __DIR__.'/documents.php';
require_once __DIR__.'/knowledge-admin.php';
require_once __DIR__.'/onboarding.php';
require_once __DIR__.'/library.php';
require_once __DIR__.'/visibility.php';
require_once __DIR__.'/events.php';
require_once __DIR__.'/performance.php';
require_once __DIR__.'/chat.php';
require_once __DIR__.'/reports.php';
require_once __DIR__.'/inbox.php';
require_once __DIR__.'/search.php';
require_once __DIR__.'/guidance.php';
require_once __DIR__.'/workbench.php';
require_once __DIR__.'/coverage.php';
require_once __DIR__.'/pilot.php';
require_once __DIR__.'/corrections.php';
require_once __DIR__.'/replay.php';
require_once __DIR__.'/trials.php';
require_once __DIR__.'/management.php';
