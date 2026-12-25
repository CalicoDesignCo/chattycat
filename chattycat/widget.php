<?php defined('ABSPATH') || exit;
$cfg=ccat_site_config();
$words=ccat_words($cfg);
$label=$cfg['bot_name']?:$bot->post_title; ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html($label); ?></title>
<style>
* { box-sizing:border-box }
body { font:16px/1.45 Arial,sans-serif; margin:0; height:100dvh; display:flex; flex-direction:column; background:white; color:#181818; --accent:#f95608 }
#log [hidden] {display:none!important}
#log {overflow-anchor:none; flex:1; min-height:44px; padding:0 16px; overflow:auto; overflow-wrap:anywhere }
#starters:not([hidden]) {display:flex; flex-wrap:wrap; justify-content:flex-end; gap:7px; padding:7px 12px 12px; max-height:42dvh; min-height:52px; overflow:auto}
#starters button,.choices button {max-width:100%; min-height:36px; padding:8px 11px; overflow-wrap:anywhere; line-height:1.3; background:var(--cc-starter_bg); color:var(--cc-starter_text); border-color:var(--cc-starter_border); font-size:var(--cc-starter-size); font-weight:var(--cc-starter-weight); border-radius:var(--cc-starter-radius)}
#starters button:is(:hover,:focus-visible),.choices button:is(:hover,:focus-visible) {background:var(--cc-starter_hover); color:var(--cc-starter_hover_text)}
p { background:#f3f3f3; border-radius:12px; padding:12px; max-width:92%; white-space:pre-wrap }
p.visitor { background:color-mix(in srgb,var(--accent) 17%,white); margin-left:auto }
form { display:flex; gap:8px; padding:12px; border-top:1px solid #ddd }
input,button { font:inherit; padding:10px; border-radius:8px; border:1px solid #ccc; min-width:0 }
input { flex:1 }
button { background:#141414; color:white; cursor:pointer }
button:disabled { opacity:.55 }
#status { font-size:var(--cc-body-size); padding:0 16px }
#log a { color:#155889; text-underline-offset:3px; font-weight:600 }
#log a.source { display:inline-block; margin-top:6px; font-size:var(--cc-body-size) }
#log p { line-height:1.45; margin:12px 0 }
#log p.visitor { margin-left:auto }
#log .quote { display:block; width:100%; font-weight:600; background:var(--accent); border:0; margin-top:12px; min-height:44px }
#log a:focus-visible,button:focus-visible { outline:3px solid #2877ba; outline-offset:2px }
#ccat-test { padding:7px 12px; background:#f2efea; font-size:12px; display:flex; align-items:center; gap:6px; justify-content:space-between }
#ccat-test button { font-size:12px; padding:5px 8px; background:#fff; color:#222; flex-shrink:0 }
body {font:var(--cc-body-weight) var(--cc-body-size)/1.45 var(--cc-body-face);background:var(--cc-surface);color:var(--cc-text)}
#log p {background:var(--cc-bot_bg);color:var(--cc-bot_text)}
#log p.visitor {background:var(--cc-user_bg);color:var(--cc-user_text)}
#log a {color:var(--cc-links)}
form,input {border-color:var(--cc-border)}
input {background:var(--cc-field);color:var(--cc-field_text)}
input::placeholder {color:var(--cc-hint)}
button {background:var(--cc-send_bg);color:var(--cc-send_text)}
#log .quote {background:var(--cc-cta_bg);color:var(--cc-cta_text);border-radius:var(--cc-cta-radius,8px)}
form button {border-radius:var(--cc-send-radius,8px)}
form input {border-radius:var(--cc-field-radius,8px)}
#session {display:flex;align-items:center;gap:8px;padding:4px 12px 0}
#name {font-family:var(--cc-header-face);font-size:var(--cc-header-size);font-weight:var(--cc-header-weight);overflow-wrap:anywhere}
#new-chat {margin-left:auto;background:transparent;color:var(--cc-links);font-size:var(--cc-body-size);padding:7px 9px;border-color:var(--cc-border);white-space:nowrap}
#log a.quote {padding:10px;text-align:center;text-decoration:none}
#status {color:var(--cc-muted)}
#log a:focus-visible,button:focus-visible,input:focus-visible {outline-color:var(--cc-focus)}
.choices{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:6px;margin:6px 0 12px}
#ccat-diagnostic{margin:0 12px;max-height:32dvh;overflow:auto;flex-shrink:0;font:12px/1.45 system-ui;color:#233b37;background:#f0f7f4;border-radius:8px;padding:6px 10px;overflow-wrap:anywhere}
#ccat-diagnostic summary{cursor:pointer;font-weight:600}
#ccat-diagnostic dt{font-weight:700;margin-top:5px}
#ccat-diagnostic dd{margin:0}
</style></head>
<body data-routes="<?php echo esc_attr(wp_json_encode(ccat_action_routes($cfg))); ?>" data-guard="<?php echo esc_attr(wp_json_encode(ccat_guard_rules())); ?>" data-words="<?php echo esc_attr(wp_json_encode($words)); ?>" data-welcome="<?php echo esc_attr($cfg['welcome']); ?>" style="<?php echo esc_attr(ccat_skin($cfg)); ?>" data-origin="<?php echo esc_attr(get_post_meta($bot->ID,'_ccat_origin',true)); ?>">
<?php if(!empty($c13_test)): ?>
<div id="c13-test" data-grant="<?php echo esc_attr($c13_test['id']); ?>" data-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('ccat_panel')); ?>" style="padding:6px;background:#fff2d5;color:#633a03;font:12px/1.5 system-ui;border-radius:6px">
<strong><?php echo $c13_test['raw']?'Test mode · Unverified answers':(!empty($c13_test['direct'])?'Test mode · Core security only':'Test mode · Checks on'); ?></strong> <time></time><br>
<button type="button" id="c13-restore"><?php echo $c13_test['raw']?'Restore guardrails':'End preview'; ?></button>
<button type="button" id="c13-compare" hidden>Compare with checks on</button></div>
<?php elseif (!empty($preview_nonce)): ?>
<div id="ccat-test"><span>Admin preview · <?php if(ccat15_direct($cfg))echo 'Core security only · ';echo ccat_token() ? 'Key saved' : 'Add a key for AI replies'; ?></span>
<button type="button" id="retry" hidden title="Check that resending the last message uses its saved answer">Test retry</button></div>
<?php endif; ?>
<div id="session">
<?php if ($cfg['bot_name']!==''): ?><div id="name"><?php echo esc_html($label); ?></div><?php endif; ?>
<button id="new-chat" type="button" hidden><?php echo esc_html($words['new_chat']); ?></button>
</div>
<div id="log" role="log" aria-live="polite"></div>
<?php if (!empty($preview_nonce)): ?><details id="ccat-diagnostic" hidden><summary>Answer diagnostics</summary><dl></dl></details><?php endif; ?>
<div id="status" role="status"></div>
<?php $starters=ccat_starters($cfg['starters']??''); if ($starters): ?>
<div id="starters" hidden role="group" aria-label="<?php echo esc_attr($words['common']); ?>">
<?php foreach ($starters as [$caption,$prompt]): ?>
    <button type="button" data-question="<?php echo esc_attr($prompt); ?>"><?php echo esc_html($caption); ?></button>
<?php endforeach; ?>
</div>
<?php endif; ?>
<form data-nonce="<?php echo esc_attr($preview_nonce ?? ''); ?>" data-endpoint="<?php echo esc_url(rest_url('chattycat/v1/bots/'.$bot->ID.'/reply')); ?>">
    <input aria-label="<?php echo esc_attr($words['question']); ?>" placeholder="<?php echo esc_attr($words['placeholder']); ?>" required maxlength="500" autocomplete="off">
    <button><?php echo esc_html($words['send']); ?></button>
</form>
<script src="<?php echo esc_url(plugins_url('conversation.js',__FILE__).'?v='.CCAT_PLUGIN_VERSION); ?>"></script>
</body></html>
