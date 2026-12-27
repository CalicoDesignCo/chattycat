<?php
defined('ABSPATH') || exit;

// The contact document is its own request. Preserve form bootstrap callbacks (including
// Gravity Forms' inline header and AJAX footer), without running site-wide code snippets.
function ccat_contact_callback($callback,$provider) {
    $file='';
    if ($callback instanceof Closure) {
        $ref=new ReflectionFunction($callback);
        $owner=$ref->getClosureScopeClass()?->getName()??'';
        $file=wp_normalize_path((string)$ref->getFileName());
    } else {
        $owner=is_array($callback)?$callback[0]:$callback;
        $owner=is_object($owner)?get_class($owner):explode('::',(string)$owner,2)[0];
    }
    $owner=ltrim($owner,'\\');
    if ($provider==='gravity') {
        return (bool)preg_match('/^(?:Gravity_Forms\\\\|(?:RG|GF)Forms|GF[A-Z_]|gform_)/',$owner)
            || str_contains($file,'/gravityforms/');
    }
    return in_array($owner,['Elementor\Frontend','Elementor\Plugin','ElementorPro\Plugin','ElementorPro\Frontend'],true)
        || str_starts_with($owner,'ElementorPro\\Modules\\Forms\\')
        || str_contains($file,'/elementor-pro/modules/forms/');
}
function ccat_contact_assets($provider) {
    // Start with clean queues, keeping registrations so WordPress can resolve every
    // dependency of the selected form, including custom field and CAPTCHA scripts.
    $scripts=wp_scripts();
    $scripts->dequeue($scripts->queue);
    $styles=wp_styles();
    $styles->dequeue($styles->queue);
    // Site snippets may already be attached to the shared jQuery dependency.
    foreach (['jquery','jquery-core','jquery-migrate'] as $handle) {
        if (isset($scripts->registered[$handle])) {
            unset($scripts->registered[$handle]->extra['before'],$scripts->registered[$handle]->extra['after']);
        }
    }
    $hooks=[
        'wp_head'=>['wp_enqueue_scripts','wp_print_styles','wp_print_head_scripts'],
        'wp_footer'=>['wp_print_footer_scripts'],
        'wp_enqueue_scripts'=>['wp_localize_jquery_ui_datepicker'],
        'wp_print_scripts'=>['wp_just_in_time_script_localization'],
        'wp_print_styles'=>[],
        'wp_print_footer_scripts'=>['_wp_footer_scripts'],
    ];
    if ($provider==='elementor') {
        foreach (['register_scripts','register_styles','enqueue_scripts','enqueue_styles'] as $stage) {
            $hooks['elementor/frontend/before_'.$stage]=[];
            $hooks['elementor/frontend/after_'.$stage]=[];
        }
    }
    foreach ($hooks as $hook=>$core) {
        // Inspect at dispatch time so callbacks registered while rendering are covered too.
        add_action($hook,static function()use($hook,$core,$provider){
            global $wp_filter;
            foreach ($wp_filter[$hook]->callbacks as $priority=>$callbacks) {
                foreach ($callbacks as $entry) {
                    $callback=$entry['function'];
                    if (!in_array($callback,$core,true) && !ccat_contact_callback($callback,$provider)) {
                        remove_action($hook,$callback,$priority);
                    }
                }
            }
        },PHP_INT_MIN,0);
    }
}

// Keep only the selected widget. Never embed a full page as a contact form.
function ccat_element_forms($id) {
    $post=get_post($id);
    if (!$post || $post->post_status!=='publish' || $post->post_password!=='' ||
        ($post->post_type!=='elementor_library' && !is_post_type_viewable($post->post_type))) return [];
    $data=get_post_meta($id,'_elementor_data',true);
    $nodes=is_array($data)?$data:json_decode((string)$data,true);
    $found=[];
    $walk=function($nodes)use(&$walk,&$found) {
        foreach ((array)$nodes as $node) {
            if (!is_array($node)) continue;
            if (($node['elType']??'')==='widget' && ($node['widgetType']??'')==='form' &&
                preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$node['id']??'')) {
                $node['elements']=[];
                $found[$node['id']]=$node;
            } elseif (!empty($node['elements'])) $walk($node['elements']);
        }
    };
    $walk($nodes);
    return $found;
}
function ccat_element_ready() {
    return class_exists('\Elementor\Plugin') && defined('ELEMENTOR_PRO_VERSION') &&
        isset(\Elementor\Plugin::$instance->documents);
}
function ccat_form_catalog() {
    global $wpdb;
    $forms=['gravity'=>[],'elementor'=>[]];
    if (is_callable(['GFAPI','get_forms']) && function_exists('gravity_form')) {
        $list=GFAPI::get_forms(true,false,'title','ASC');
        if (is_array($list)) foreach ($list as $form) {
            if (empty($form['is_active']) || !empty($form['is_trash'])) continue;
            $id=absint($form['id']);
            $forms['gravity'][(string)$id]=sanitize_text_field($form['title']).' · #'.$id;
        }
    }
    if (ccat_element_ready()) {
        $ids=$wpdb->get_col("SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID
            WHERE p.post_status='publish' AND p.post_password='' AND m.meta_key='_elementor_data' AND m.meta_value LIKE '%\"form\"%'");
        foreach ($ids as $id) {
            foreach (ccat_element_forms($id) as $key=>$node) {
                $label=sanitize_text_field($node['settings']['form_name']??'')?:'Form';
                $forms['elementor'][$id.':'.$key]=$label.' · '.wp_strip_all_tags(get_the_title($id)).' (#'.$id.' / '.$key.')';
            }
        }
    }
    foreach ($forms as &$group) natcasesort($group);
    return $forms;
}
function ccat_form_choice($c) {
    return $c['form'] ? $c['form'].(!empty($c['form_widget'])?':'.$c['form_widget']:'') : '';
}
function ccat_save_form(&$c,$data,$prior) {
    $choice=(string)($data['form_choice']??'');
    if ($c['provider']==='link') {
        $c['form']=0;
        $c['form_widget']='';
        return true;
    }
    if ($choice!=='' && $prior['provider']===$c['provider'] && $choice===ccat_form_choice($prior)) {
        $c['form']=$prior['form'];
        $c['form_widget']=$prior['form_widget'];
        return true;
    }
    if (!preg_match('/^([1-9][0-9]*)(?::([a-zA-Z0-9_-]{1,64}))?$/D',$choice,$parts) ||
        ($c['provider']==='elementor')!==isset($parts[2])) return new WP_Error('form','Select a contact form or use a contact link.');
    $c['form']=(int)$parts[1];
    $c['form_widget']=$parts[2]??'';
    if (!ccat_form_ready($c)) return new WP_Error('form','This form is unavailable. Scan forms and select an active form.');
    return true;
}
function ccat_form_picker($c) {
    $catalog=ccat_form_catalog();
    $current=ccat_form_choice($c);
    $group=$catalog[$c['provider']]??[];
    if ($current && $c['provider']!=='link' && !isset($group[$current])) {
        $group[$current]=($c['provider']==='elementor' && empty($c['form_widget'])?'Existing template':'Saved form unavailable').' · #'.$current;
    }
    echo '<div class="cat-row"><h2>Human contact</h2><button class="button" id="cat-scan-forms" type="button">Scan forms</button></div>';
    echo '<div class="cat-grid">';
    ccat_select('provider','Message a human',$c['provider'],['link'=>'Contact link','gravity'=>'Gravity Forms','elementor'=>'Elementor Pro form']);
    ccat_select('form_choice','Contact form',$current,[''=>'Choose a form']+$group);
    ccat_input('contact','Fallback contact URL, tel: or mailto:',$c['contact']);
    echo '</div><p role="status" id="cat-form-count" data-catalog="'.esc_attr(wp_json_encode($catalog)).'">Choose an active Gravity Form or an Elementor Pro Form widget from a published page or template.</p>';
    if ($c['provider']!=='link' && !ccat_form_ready($c)) echo '<p role="alert">The saved form is unavailable. Choose a replacement or use the contact link.</p>';
}
add_action('wp_ajax_ccat_scan_forms',function(){
    ccat_verify_admin();
    wp_send_json_success(ccat_form_catalog());
});
function ccat_render_element_form($id,$widget) {
    $node=ccat_element_forms($id)[$widget]??null;
    if (!$node || !ccat_element_ready()) return '';
    $manager=\Elementor\Plugin::$instance->documents;
    $document=$manager->get_doc_for_frontend($id);
    if (!$document || !is_callable([$document,'print_elements_with_wrapper'])) return '';
    $manager->switch_to_document($document);
    $level=ob_get_level();
    try {
        ob_start();
        $document->print_elements_with_wrapper([$node]);
        return ob_get_clean();
    } finally {
        while (ob_get_level()>$level) ob_end_clean();
        $manager->restore_document();
    }
}
