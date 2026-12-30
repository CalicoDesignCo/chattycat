<?php defined('ABSPATH') || exit;
$words=ccat284_widget_words($config);
$design=ccat_design($config);
$position=$design['position'];
$hide=!empty($config['hide_bubble']) && did_action('elementor/loaded');
$l=static function($key)use($words){return esc_html($words[$key]);};
$portrait = $avatar ? '<img alt="" src="'.esc_url($avatar).'">' : '<span aria-hidden="true">?</span>';
?>
<div id="ccat-site" hidden data-launch-mode="<?php echo empty($config['text_launcher'])?'icon':'text'; ?>" data-position="<?php echo esc_attr($position); ?>" data-pilot="<?php echo esc_attr($c13_grant['id']??''); ?>" data-guard="<?php echo esc_attr(wp_json_encode(ccat_guard_rules())); ?>" data-delay="<?php echo (int)$config['delay']; ?>" data-words="<?php echo esc_attr(wp_json_encode($words)); ?>" style="<?php echo esc_attr(ccat_skin($config)); ?>">
    <div class="ccat-teaser" hidden>
        <button type="button" data-action="open"><?php echo $portrait; ?><span><?php echo esc_html($config['greeting']); ?></span></button>
        <button type="button" data-action="dismiss" aria-label="<?php echo $l('dismiss'); ?>">×</button>
    </div>
    <section id="ccat-panel" role="dialog" aria-label="<?php echo $l('title'); ?>" hidden>
        <div class="ccat-title"><?php echo $portrait; ?><strong><?php echo $l('title'); ?></strong><button type="button" data-action="close" aria-label="<?php echo $l('close'); ?>">⌄</button></div>
        <div class="ccat-choices">
            <p><?php echo $l('choose'); ?></p>
            <button type="button" data-action="chat"><strong><?php echo $l('ask'); ?></strong><small><?php echo $l('instant'); ?></small></button>
            <?php if ($native || $link): ?>
            <button type="button" data-action="human"><strong><?php echo $l('human'); ?></strong><small><?php echo $l('note'); ?></small></button>
            <?php endif; ?>
        </div>
        <button type="button" data-action="back" hidden><?php echo $l('options'); ?></button>
        <div class="ccat-chat-stage">
            <iframe title="<?php echo $l('chat_title'); ?>" data-view="chat" hidden data-src="<?php echo esc_url($url); ?>"></iframe>
            <div class="ccat-startup" role="status" hidden>
                <span><?php echo $l('chat_loading_1'); ?></span>
                <div aria-hidden="true"></div>
            </div>
        </div>
        <?php if ($native): ?>
        <iframe title="<?php echo $l('form_title'); ?>" data-view="human" hidden data-src="<?php echo esc_url(add_query_arg('ccat_contact','1',home_url('/'))); ?>"></iframe>
        <?php endif; ?>
        <?php if ($link): ?><a class="ccat-contact-link" hidden href="<?php echo esc_url($link); ?>"><?php echo $l('contact'); ?></a><?php endif; ?>
        <?php if($config['show_credit']??true): ?>
        <div class="ccat-credit"><a href="https://chattycat.co/" target="_blank" rel="noopener noreferrer" aria-label="Chatbot by ChattyCat (<?php echo esc_attr($words['new_tab']); ?>)">Chatbot by ChattyCat</a></div>
        <?php endif; ?>
    </section>
    <button type="button" data-action="toggle" data-effect="<?php echo esc_attr($design['launch_effect']); ?>" data-interval="<?php echo (int)$design['launch_interval']; ?>" <?php if(empty($config['text_launcher']) && (int)$design['icon_radius']===29)echo 'data-round '; ?><?php if($hide)echo 'hidden'; ?> aria-label="<?php echo $l(!empty($config['text_launcher'])?'launch':'open'); ?>" aria-controls="ccat-panel" aria-expanded="false">
        <?php if (!empty($config['text_launcher'])): ?><span class="ccat-launch-label"><?php echo $l('launch'); ?></span><?php else: ?>
        <?php ccat_launcher_icon(); endif; ?>
    </button>
</div>
