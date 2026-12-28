<?php
defined('ABSPATH') || exit;
function ccat_form_ready($config) {
    $id = $config['form'];
    if (!$id) return false;
    if ($config['provider']==='gravity' && class_exists('GFAPI') && function_exists('gravity_form')) {
        $form = GFAPI::get_form($id);
        return !empty($form['is_active']) && empty($form['is_trash']);
    }
    if ($config['provider']==='elementor' && !empty($config['form_widget'])) {
        return ccat_element_ready() && isset(ccat_element_forms($id)[$config['form_widget']]);
    }
    return $config['provider']==='elementor' && shortcode_exists('elementor-template')
        && get_post_type($id)==='elementor_library' && get_post_status($id)==='publish'
        && get_post_field('post_password',$id,'raw')==='';
}

// Keep form assets, validation, submission and notifications on the client site.
add_action('template_redirect',function () {
    if (!isset($_GET['ccat_contact'])) return;
    if (!ccat_live()) { status_header(404); exit; }
    $config = ccat_site_config();
    if (!ccat_form_ready($config)) wp_die(esc_html(ccat_say('noform')),'',['response'=>404]);
    nocache_headers();
    header("Content-Security-Policy: frame-ancestors 'self'");
    header('X-Robots-Tag: noindex');
    show_admin_bar(false);
    ccat_contact_assets($config['provider']);
    $id = $config['form'];
    if ($config['provider']==='gravity') {
        gravity_form_enqueue_scripts($id,true);
        $html = gravity_form($id,false,false,false,null,true,0,false);
    } else {
        // This route runs before normal theme rendering. Register Elementor's
        // dependencies before the widget requests them, then initialize its frontend.
        remove_action('wp_head','wp_enqueue_scripts',1);
        wp_enqueue_scripts();
        if (!empty($config['form_widget'])) {
            $html=ccat_render_element_form($id,$config['form_widget']);
        } else {
            $html=do_shortcode('[elementor-template id="'.$id.'"]');
        }
        if (trim($html)==='') wp_die(esc_html(ccat_say('noform')),'',['response'=>404]);
        $frontend=\Elementor\Plugin::$instance->frontend??null;
        if (is_callable([$frontend,'enqueue_styles'])) $frontend->enqueue_styles();
        if (is_callable([$frontend,'enqueue_scripts'])) $frontend->enqueue_scripts();
    }
    ?>
    <!doctype html><html <?php language_attributes(); ?> style="<?php echo esc_attr(ccat_skin($config)); ?>"><head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo esc_html(ccat_say('form_title')); ?></title>
    <?php wp_head(); ?>
    <style>html body.ccat-contact{margin:0;padding:16px;background:white;color:#191919}body.ccat-contact :is(input,textarea,select){max-width:100%;box-sizing:border-box;font-size:16px}
    <?php echo ccat_form_css(); ?></style>
    </head><body id="ccat-contact" class="ccat-contact"><?php echo $html; wp_footer(); ?></body></html>
    <?php
    exit;
},5);

// Gate only the host page. The conversation and contact frames, REST handlers
// and background jobs have separate URLs and must keep their existing checks.
function ccat_widget_visible(){
    if(isset($_GET['ccat_contact']) || !ccat_live())return false;
    $config=ccat_site_config();
    if($config['display_mode']==='all')return true;
    $target='';
    if(is_singular()){
        // A secondary loop (for example, a footer template) can change get_the_ID().
        $target='post:'.get_queried_object_id();
    }elseif(is_home()){
        $posts=get_option('show_on_front')==='page'?(int)get_option('page_for_posts'):0;
        $target=$posts?'post:'.$posts:'home';
    }elseif(is_post_type_archive()){
        $type=get_queried_object();
        if($type instanceof WP_Post_Type)$target='archive:'.$type->name;
    }
    $match=$target!=='' && in_array($target,$config['display_pages'],true);
    return $config['display_mode']==='except'?!$match:$match;
}
add_action('wp_enqueue_scripts',function () {
    if (!ccat_widget_visible()) return;
    wp_enqueue_style('ccat-site',plugins_url('launcher.css',__FILE__),[],CCAT_PLUGIN_VERSION);
    wp_enqueue_script('ccat-site',plugins_url('launcher.js',__FILE__),[],CCAT_PLUGIN_VERSION,true);
});
add_action('wp_footer',function () {
    if (!ccat_widget_visible()) return;
    $url = add_query_arg('chattycat',ccat_bot_id(),home_url('/'));
    // Separate the preview's browser session from the public conversation.
    if (ccat_preview()) $url = add_query_arg('ccat_preview','1',$url);
    $config = ccat_site_config();
    $native = ccat_form_ready($config);
    $link = ccat_contact_link($config);
    $avatar = $config['avatar'] ?: get_site_icon_url(96);
    $c13_grant=ccat13_grant();
    require __DIR__.'/launcher.php';
});

add_action('elementor/widgets/register',static function($manager) {
    require_once __DIR__.'/elementor-button.php';
    $manager->register(new CCat_Elementor_Button());
});
add_action('elementor/preview/enqueue_styles',static function(){
    wp_enqueue_style('ccat-site',plugins_url('launcher.css',__FILE__),[],CCAT_PLUGIN_VERSION);
});
