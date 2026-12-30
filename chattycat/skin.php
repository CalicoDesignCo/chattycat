<?php
defined('ABSPATH') || exit;
// One graphic for the floating button and the live Design previews.
function ccat_launcher_icon(){
    ?><svg aria-hidden="true" viewBox="0 0 32 32" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
        <path d="M8 16a10 10 0 1 1 19 2l2 6-6-2a10 10 0 0 1-6 1"/>
        <path d="M4 24a7 7 0 1 1 4 4l-6 1z"/></svg><?php
}
function ccat_skin($c) {
    $design=ccat_design($c);
    $css='--ccat-accent:'.(sanitize_hex_color($c['color'])?:'#f95608').';';
    foreach (ccat_colors() as $group) foreach ($group as $k=>$v) {
        $css.='--cc-'.$k.':'.(sanitize_hex_color($design[$k])?:$v).';';
    }
    foreach (['header','body','form','handoff'] as $k) {
        $family=$design[$k.'_font'];
        if ($family==='custom') $family=$design[$k.'_custom'];
        $family=preg_replace('/[^\pL\pN _-]/u','',$family);
        $css.='--cc-'.$k.'-face:'.(!$family || $family==='inherit' ? 'var(--cc-site-face,Arial,sans-serif)' : ($family==='system-ui'?'system-ui,sans-serif':"'$family',sans-serif")).';';
        $css.='--cc-'.$k.'-size:'.(int)$design[$k.'_size'].'px;--cc-'.$k.'-weight:'.(int)$design[$k.'_weight'].';';
    }
    foreach (ccat_dimensions() as $key=>[,, $max]) {
        $css.='--cc-'.str_replace('_','-',$key).':'.min($max,max(ccat_dimensions()[$key][3]??0,(int)$design[$key])).'px;';
    }
    return $css.'--cc-starter-size:'.(int)$design['starter_size'].'px;--cc-starter-weight:'.(int)$design['starter_weight'].';';
}
function ccat_form_css() {
    return <<<'CSS'
html,html body.ccat-contact {background:var(--cc-form_bg)!important;color:var(--cc-form_text)!important}
body.ccat-contact :is(div,p,label,span,button,textarea,select,input,.gfield_label,.elementor-field-label):not(.dashicons) {
font-family:var(--cc-form-face)!important;font-size:var(--cc-form-size)!important;font-weight:var(--cc-form-weight)!important;color:var(--cc-form_text)!important}
body#ccat-contact.ccat-contact :is(input:not([type=submit],[type=button],[type=checkbox],[type=radio],[type=reset],[type=hidden],[type=image],[type=file]),textarea,select) {
background-color:var(--cc-form_field)!important;color:var(--cc-form_input)!important;border-color:var(--cc-form_border)!important;border-radius:var(--cc-form-field-radius)!important}
body.ccat-contact :is(input,textarea)::placeholder {color:var(--cc-form_placeholder)!important}
body#ccat-contact.ccat-contact :is(button[type=submit],input[type=submit],.gform_button,.elementor-button) {
background:var(--cc-form_button)!important;color:var(--cc-form_submit)!important;
border:var(--cc-form-button-width) solid var(--cc-form_button_border)!important;
border-radius:var(--cc-form-button-radius)!important;box-shadow:none!important;box-sizing:border-box;max-width:100%}
body#ccat-contact.ccat-contact :is(button[type=submit],.gform_button,.elementor-button) span {
color:var(--cc-form_submit)!important;background:transparent!important}
body.ccat-contact :is(.validation_message,.gfield_validation_message,.elementor-message-danger,.gform_validation_errors *) {color:var(--cc-form_error)!important}
body.ccat-contact a {color:var(--cc-form_link)!important}
body#ccat-contact.ccat-contact :focus-visible {outline:2px solid var(--cc-focus)!important;outline-offset:2px!important}
CSS;
}
