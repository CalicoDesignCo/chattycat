<?php
defined('ABSPATH') || exit;
function ccat284_labels($config){
    $defaults=ccat_copy_defaults();
    $old=[];
    foreach(array_diff_key($defaults,ccat284_labels_active()) as $key=>$unused){
        $old['words['.$key.']']=$config['words'][$key]??'';
    }
    ?>
    <section class="cat-card ccat-labels" data-legacy-words="<?php echo esc_attr(wp_json_encode($old)); ?>">
      <h2>Labels and translations</h2>
      <p>Customize the text visitors see or hear. Clear a field to restore its English default. These labels don’t change which requests the AI answers or how security checks work.</p>
      <p>Edit form fields in Gravity Forms or Elementor. The opening greeting has its own setting.</p>
      <?php foreach(ccat284_label_groups() as $group=>$items): ?>
        <details<?php if(isset($items['launch']))echo ' open'; ?>>
          <summary><?php echo esc_html($group); ?> <span class="cat-tag"><?php echo count($items); ?></span></summary>
          <div class="cat-grid">
          <?php foreach($items as $key=>[$label,$hint]):
              $default=$defaults[$key];
              $value=$config['words'][$key]??'';
              $id=$key==='launch'?'cat-launch-label':'cat-label-'.$key;
              $attrs='id="'.esc_attr($id).'" name="words['.esc_attr($key).']" placeholder="'.esc_attr($default).'" aria-describedby="'.esc_attr($id).'-hint"';
              ?>
              <div class="cat-input">
                <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
                <?php if(strlen($default)>45): ?>
                  <textarea rows="3" <?php echo $attrs; ?>><?php echo esc_textarea($value); ?></textarea>
                <?php else: ?>
                  <input type="text" <?php echo $attrs; ?> value="<?php echo esc_attr($value); ?>">
                <?php endif; ?>
                <small id="<?php echo esc_attr($id); ?>-hint"><strong>When this appears</strong> <?php echo esc_html($hint); ?></small>
              </div>
          <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </section>
    <?php
}
function ccat_verify_admin() {
    if (!current_user_can('manage_options')) wp_send_json_error('Administrator access required.',403);
    check_ajax_referer('ccat_panel','nonce');
}
add_action('admin_enqueue_scripts',function(){
    $page=$_GET['page']??'';
    if (!in_array($page,['chattycat','ccat-knowledge','ccat-stats','ccat-inbox','ccat-security','ccat-limits','ccat-testing','ccat-corrections'],true) || !current_user_can('manage_options')) return;
    if ($page==='chattycat' && ($_GET['section']??'')!=='advanced') {
        wp_enqueue_media();
        wp_enqueue_style('ccat-site',plugins_url('launcher.css',__FILE__),[],CCAT_PLUGIN_VERSION);
        wp_enqueue_script('ccat-templates',plugins_url('templates.js',__FILE__),[],CCAT_PLUGIN_VERSION.'-instructions',true);
    }
    wp_enqueue_style('ccat-admin',plugins_url('admin.css',__FILE__),[],CCAT_PLUGIN_VERSION.'-instructions');
    if(in_array($page,['ccat-testing','ccat-limits'],true)) wp_enqueue_script('ccat-workbench',plugins_url('workbench.js',__FILE__),[],CCAT_PLUGIN_VERSION,true);
    wp_enqueue_script('ccat-studio',plugins_url('studio.js',__FILE__),[],CCAT_PLUGIN_VERSION.'-instructions',true);
    if($page==='chattycat' && ($_GET['section']??'')==='advanced')wp_enqueue_script('ccat-summary',plugins_url('summary.js',__FILE__),[],CCAT_PLUGIN_VERSION,true);
    wp_enqueue_script('ccat-admin',plugins_url('admin.js',__FILE__),[],CCAT_PLUGIN_VERSION.'-instructions',true);
});
function ccat_head($title,$page) {
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    $c=ccat_site_config();
    $status=$c['preview']?'Private preview':($c['enabled']?'Public chat':'Chat off');
    echo '<div class="wrap cat-dash" data-nonce="'.esc_attr(wp_create_nonce('ccat_panel')).'"><div class="cat-mast"><div class="cat-brand"><span class="dashicons dashicons-format-chat"></span> ChattyCat</div><span class="cat-state">'.esc_html($status).'</span></div>';
    echo '<h1>'.esc_html($title).'</h1><nav class="cat-nav" aria-label="ChattyCat">';
    foreach (['chattycat'=>'Settings','ccat-knowledge'=>'Knowledge Base','ccat-corrections'=>'Custom Corrections','ccat-testing'=>'Testing','ccat-limits'=>'Performance & Limits','ccat-inbox'=>'Conversations','ccat-stats'=>'Stats','ccat-security'=>'Security'] as $slug=>$label)
        echo '<a '.($slug===$page?'aria-current="page"':'').' href="'.esc_url(admin_url('admin.php?page='.$slug)).'">'.$label.'</a>';
    echo '</nav>';
    if(!empty($_GET['cleared']))echo '<div class="notice notice-success inline"><p>Operation completed for this site.</p></div>';
    if (isset($_GET['saved'])) echo '<div class="cat-success" role="status">Changes saved.</div>';
}
function ccat_input($name,$label,$value,$type='text',$attrs='') {
    printf('<label class="cat-input">%s<input type="%s" name="%s" value="%s" %s></label>',esc_html($label),esc_attr($type),esc_attr($name),esc_attr($value),$attrs);
}
function ccat_select($name,$label,$value,$options) {
    echo '<label class="cat-input">'.esc_html($label).'<select name="'.esc_attr($name).'">';
    foreach ($options as $key=>$text) printf('<option value="%s" %s>%s</option>',esc_attr($key),selected($value,$key,false),esc_html($text));
    echo '</select></label>';
}
function ccat_toggle($key,$label,$c) {
    printf('<label class="cat-toggle"><input type="checkbox" name="%s" value="1" %s>%s</label>',esc_attr($key),checked(!empty($c[$key]),true,false),esc_html($label));
}
function ccat_clock_fields($key,$prefix,$options,$c) {
    echo '<div class="cat-grid" data-clock="'.esc_attr($key).'">';
    ccat_select($key,'Frequency',$c[$key],$options);
    ccat_input($prefix.'_time','Local time',$c[$prefix.'_time'],'time');
    ccat_select($prefix.'_weekday','Day of week',$c[$prefix.'_weekday'],[1=>'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']);
    ccat_input($prefix.'_day','Day of month (or last day)',$c[$prefix.'_day'],'number','min="1" max="31"');
    echo '</div>';
}
// Never expose or persist provider error text, request bodies or credentials in diagnostics.
function ccat251_connection_id($c) {
    return hash_hmac('sha256',wp_json_encode([$c['secret'],$c['model'],ccat211_effort($c)]),wp_salt('auth'));
}
function ccat251_connection_state($c,$ready) {
    if (!$ready) return ['state'=>'missing','label'=>'No active key','note'=>'Save a valid project key to test the connection.'];
    $test=get_option('ccat_connection_test',[]);
    if (($test['id']??'')!==ccat251_connection_id($c)) {
        return ['state'=>'untested','label'=>'Not tested','note'=>'Key saved. Test the saved model to verify access.'];
    }
    $ok=$test['ok'];
    return ['state'=>$ok?'connected':'failed','label'=>$ok?'Connected':'Test failed',
        'note'=>'Last check · '.ccat_at($test['time']).' · '.$test['note']];
}
function ccat251_test_connection() {
    $c=ccat_site_config();
    $token=ccat_token();
    if (!$token) return ccat251_connection_state($c,false);
    $bot=ccat_bot_id();
    if (!$bot || !$c['model']) return new WP_Error('config','Save a model before testing.');
    if (!ccat_reserve($bot,$c['limit'])) return new WP_Error('limit','Daily AI limit reached. No test sent. Try after midnight UTC.');
    $payload=['model'=>$c['model'],'max_completion_tokens'=>512,'response_format'=>['type'=>'json_object'],
        'messages'=>[['role'=>'system','content'=>'Return only a JSON object.'],['role'=>'user','content'=>'Reply with {"ok":true}']]];
    $effort=ccat211_effort($c);
    if ($effort!=='default') $payload['reasoning_effort']=$effort;
    $res=wp_remote_post('https://api.openai.com/v1/chat/completions',[
        'timeout'=>25,'redirection'=>0,'limit_response_size'=>65536,
        'headers'=>['Authorization'=>'Bearer '.$token,'Content-Type'=>'application/json'],
        'body'=>wp_json_encode($payload),
    ]);
    $ok=false;
    if (is_wp_error($res)) {
        $note='Could not reach OpenAI. Check the server connection and try again.';
    } else {
        $status=(int)wp_remote_retrieve_response_code($res);
        $json=json_decode(wp_remote_retrieve_body($res),true);
        $content=$json['choices'][0]['message']['content']??null;
        $ok=$status===200 && is_string($content) && (json_decode($content,true)['ok']??false)===true;
        $note=$ok?$c['model'].' responded successfully.':match($status){
            401=>'OpenAI rejected the key. Check or replace the saved project key.',
            403,404=>'Check project permissions and access to this model.',
            400,422=>'Check that this model supports Chat Completions, JSON mode and the selected reasoning effort.',
            429=>($json['error']['code']??'')==='insufficient_quota'?'Check the OpenAI project quota and billing.':'OpenAI rate limit reached. Wait and try again.',
            200=>'The model did not return the expected JSON reply. Try again or change the model or effort.',
            default=>'OpenAI returned HTTP '.$status.'. Try again later.',
        };
    }
    $id=ccat251_connection_id($c);
    if ($id!==ccat251_connection_id(ccat_site_config()) || !ccat_token()) return new WP_Error('changed','Settings changed. Reload before testing again.');
    update_option('ccat_connection_test',['id'=>$id,'time'=>time(),'ok'=>$ok,'note'=>$note],false);
    return ccat251_connection_state($c,true);
}
add_action('wp_ajax_ccat_test_connection',static function(){
    ccat_verify_admin();
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_send_json_error('POST required.',405);
    $result=ccat251_test_connection();
    if (is_wp_error($result)) wp_send_json_error($result->get_error_message());
    wp_send_json_success($result);
});
// Fetch the picker on demand. Never read a page's body or change its approval.
add_action('wp_ajax_ccat_display_targets',static function(){
    ccat_verify_admin();
    $latest=get_option('show_on_front')==='posts';
    $front=$latest?0:(int)get_option('page_on_front');
    $posts=$latest?0:(int)get_option('page_for_posts');
    $targets=[];
    $add=static function($key,$title,$url,$group,$label,$note='')use(&$targets){
        $targets[]=['key'=>$key,'title'=>wp_specialchars_decode(wp_strip_all_tags($title),ENT_QUOTES),
            'path'=>wp_make_link_relative($url),'group'=>$group,'label'=>$label,'note'=>$note];
    };
    if($latest)$add('home','Homepage',home_url('/'),'page','Pages','Latest posts');
    foreach(get_post_types(['public'=>true],'objects') as $type){
        if(!is_post_type_viewable($type) || ccat_excluded_type($type))continue;
        $group=$type->name;
        $label=$group==='post'?'Blog posts':$type->labels->name;
        if($type->has_archive && ($url=get_post_type_archive_link($group)))
            $add('archive:'.$group,$label,$url,$group,$label,'Archive');
        $items=get_posts(['post_type'=>$group,'post_status'=>'publish','numberposts'=>-1,'orderby'=>'title ID',
            'order'=>'ASC','suppress_filters'=>false,'update_post_term_cache'=>false,'update_post_meta_cache'=>false]);
        foreach($items as $post){
            $url=get_permalink($post);
            if(!$url)continue;
            $id=$post->ID;
            $add('post:'.$id,$post->post_title?:'Untitled #'.$id,$url,$group,$label,
                $id===$front?'Homepage':($id===$posts?'Posts page':''));
        }
    }
    wp_send_json_success($targets);
});
function ccat263_display_panel($c){
    ?>
    <section class="cat-card" id="ccat-display">
        <h2>Page visibility</h2>
        <p>Choose where the chat bubble, timed greeting and Elementor button appear. The same rules apply in private preview. Knowledge Base selections stay separate.</p>
        <fieldset><legend class="screen-reader-text">Show chat on</legend>
        <div class="cc263-modes">
        <?php foreach(ccat263_display_modes() as $key=>$label): ?>
            <label><input type="radio" name="display_mode" value="<?php echo esc_attr($key); ?>" <?php checked($c['display_mode'],$key); ?>> <?php echo esc_html($label); ?></label>
        <?php endforeach; ?>
        </div></fieldset>
        <input type="hidden" name="display_pages" value="<?php echo esc_attr(wp_json_encode($c['display_pages'])); ?>">
        <div id="cc263-picker" hidden>
            <p id="cc263-summary" role="status"></p>
            <div id="cc263-tools" hidden>
                <div class="cc263-search">
                    <label>Find a page<input type="search" id="cc263-search" placeholder="Search title or path"></label>
                    <label>Content type<select id="cc263-group"><option value="">All types</option></select></label>
                    <label class="cat-toggle"><input type="checkbox" id="cc263-selected"> Selected only</label>
                </div>
                <div class="cat-row">
                    <span id="cc263-matches" aria-live="polite"></span>
                    <div><button type="button" class="button" id="cc263-add">Select results</button>
                    <button type="button" class="button" id="cc263-clear">Clear results</button></div>
                </div>
                <div id="cc263-list" role="group" aria-label="Chat visibility pages"></div>
                <button type="button" class="button" id="cc263-more" hidden>Show more</button>
                <p class="cat-help">Each choice applies to that page only. Child pages have their own checkboxes. Save changes, then clear any page cache.</p>
            </div>
            <div id="cc263-message" role="status"></div>
            <button type="button" class="button" id="cc263-retry" hidden>Reload page list</button>
        </div>
        <input type="hidden" name="credit_present" value="1">
        <?php ccat_toggle('show_credit','Show “Chatbot by ChattyCat” in the chat window',$c); ?>
    </section>
    <?php
}
function ccat_settings_page() {
    ccat_head('Settings','chattycat');
    $c=ccat_site_config(); $id=ccat_bot_id();
    if (!$id) wp_die('Reactivate ChattyCat to restore the local bot.');
    $ready=ccat_token()!=='';
    $advanced=($_GET['section']??'')==='advanced';
    $tabs=['general'=>'General','actions'=>'Booking &amp; Actions','design'=>'Design','copy'=>'Widget text','email'=>'QA email','guardrails'=>'Guardrails','privacy'=>'Privacy','templates'=>'Templates'];
    echo '<div class="cat-tabs">';
    foreach($tabs as $key=>$label){
        echo $advanced?'<a href="'.esc_url(admin_url('admin.php?page=chattycat#'.$key)).'">'.$label.'</a>':'<button type="button" data-tab="'.$key.'">'.$label.'</button>';
    }
    echo '<a '.($advanced?'aria-current="page"':'').' href="'.esc_url(admin_url('admin.php?page=chattycat&section=advanced')).'">Advanced Settings</a></div>';
    if($advanced){ccat_visibility_page();return;}
    ?>
    <form id="ccat-config" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat_save'); ?>
    <input type="hidden" name="action" value="ccat_save"><input type="hidden" name="dashboard" value="1">
    <?php ccat_guard_panel($c); ?>
    <div data-panel="general"><section class="cat-card"><h2>Site and visibility</h2>
    <div class="cat-grid"><?php
    ccat_input('name','Business name',get_post_field('post_title',$id,'raw'));
    ccat_input('brand','CRM brand ID (optional)',get_post_meta($id,'_ccat_brand',true),'number','min="0"');
    ccat_select('zone','Time zone',$c['zone'],['site'=>'Use website · '.wp_timezone_string()]+array_combine(timezone_identifiers_list(),timezone_identifiers_list()));
    ?><div><?php
    ccat_input('limit','Daily AI request limit (UTC)',$c['limit'],'number','min="1" max="10000"');
    ccat_input('limit_email','Admin alert email',$c['limit_email'],'email');
    ?><small>AI-led uses one request for a direct reply or two when the model reads website pages. Both count toward this limit. New or changed menu images share this limit. Optional email sends immediately at the limit, then hourly via WP-Cron until requests are available again. Leave blank to disable.</small></div><?php
    ?></div><div class="cat-row"><?php
    ccat_toggle('preview','Private preview for signed-in administrators only',$c);
    ccat_toggle('enabled','Enable the public chat widget',$c);
    ccat_toggle('hide_bubble','Hide default chat bubble and timed greeting',$c);
    ?></div><p>To open chat from a custom button, place the ChattyCat Button widget in Elementor. When Elementor is active, hiding the bubble leaves only your custom buttons available. Place a button on every page where visitors should be able to start a chat.</p><p><a target="_blank" rel="noopener" href="<?php echo esc_url(home_url('/')); ?>">Open website ↗</a> · Preview replies stay local. The contact form is real.</p></section>
    <?php ccat263_display_panel($c);$connection=ccat251_connection_state($c,$ready); ?>
    <section class="cat-card"><div class="cat-row"><h2>OpenAI connection</h2>
    <span class="cat-tag" id="ccat-connection" role="status" data-state="<?php echo esc_attr($connection['state']); ?>"><?php echo esc_html($connection['label']); ?></span></div>
    <div class="cat-grid"><?php
    ccat_input('api_key','Project API key','','password','autocomplete="new-password" placeholder="'.($ready?'Leave blank to keep saved key':'Enter project key').'"');
    $models=array_unique(array_merge([$c['model']],get_option('ccat_available_models',[])));
    ccat_select('model','Text model',$c['model'],array_combine($models,$models));
    ccat_select('reasoning_effort','Reasoning effort',ccat211_effort($c),ccat211_efforts());
    ?></div><p id="cat-effort-note" data-pattern="<?php echo esc_attr(CCAT211_MODEL_PATTERN); ?>">Applies to chat answers. Model default preserves current behavior. Lower effort can reduce waiting time but may miss details in follow-ups. Higher effort can use more tokens. Menu scans and separate routing and review calls keep their defaults.</p>
    <button type="button" class="button button-primary" id="ccat-test-connection" aria-describedby="ccat-test-help" <?php disabled(!$ready); ?>>Test Connection</button>
    <button type="button" class="button" id="cat-models">Refresh available models</button> <span id="cat-model-status" role="status"></span>
    <p id="ccat-connection-note" role="status"><?php echo esc_html($connection['note']); ?></p>
    <p id="ccat-test-help">Each test uses one request from your daily limit and may incur an OpenAI charge. Only a short test prompt is sent. Save changes before testing. Choose a model that supports Chat Completions and JSON mode.</p></section>
    <section class="cat-card"><?php
    ccat_form_picker($c);
    ccat_toggle('quote_cta','Show “Request a Quote” for pricing and quote inquiries',$c);
    ?></section></div>
    <div data-panel="actions" hidden><?php ccat_actions_panel($c); ?></div>
    <div data-panel="design" hidden><?php ccat_design_panel($c); ?></div>
    <div data-panel="copy" hidden><section class="cat-card"><h2>Identity and welcome</h2><div class="cat-grid"><?php
    ccat_input('bot_name','Bot name (optional)',$c['bot_name']);
    ccat_input('welcome','Greeting after Ask the bot (optional)',$c['welcome']);
    ccat_input('greeting','Flyout message (blank disables it)',$c['greeting']);
    ccat_input('delay','Flyout delay in seconds',$c['delay'],'number','min="0" max="3600"');
    ?></div></section>
    <section class="cat-card"><h2>Common questions</h2>
    <p>Add up to 12 buttons above the first message. Selecting a button sends the question immediately. Leave blank to hide them.</p>
    <label>One question per line, or a short label followed by | and the full question
    <textarea name="starters" rows="5" placeholder="Airport pickup | Which airports do you serve?&#10;How can I request a quote?"><?php echo esc_textarea($c['starters']); ?></textarea></label>
    <p>Adjust the button colors, type and corners in Design.</p></section>
    <?php ccat284_labels($c); ?></div>
    <div data-panel="email" hidden><section class="cat-card"><h2>Quality review</h2>
    <p>Scheduled reports include daily activity, replies, information gaps, suggested fixes, clicks and keywords. Instant mode sends each transcript after five idle minutes. Manual only saves the recipient list for on-demand reports. Transcripts include buttons shown and clicks recorded by send time. Later activity appears in Conversations. Preview chats are excluded.</p>
    <div class="cat-grid"><?php
    ccat_input('inbox','QA recipient (blank disables delivery)',$c['inbox'],'email');
    ccat_input('sender','From email (optional)',$c['sender'],'email');
    ccat_input('cc','CC addresses, separated by commas',$c['cc']);
    ?></div><?php
    ccat_clock_fields('delivery','send',['off'=>'Manual only','instant'=>'After each chat','daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'],$c);
    ccat_toggle('include_logs','Include conversation logs in scheduled reports',$c);
    $due=get_option('ccat_report_due');
    echo '<p>'.esc_html(ccat_zone()->getName().($due?' · Next report '.ccat_at($due):'')).'</p>';
    if (get_option('ccat_report_error')) echo '<p role="alert">Last email was declined by the mailer. Check the site mail configuration.</p>';
    ?><p>Reports cover activity since the last report or schedule change. Use an authenticated sender. SMTP settings may override this address. WP-Cron runs due jobs when WordPress receives traffic.</p></section>
    <?php ccat_manual_panel($c); ?></div>
    <div data-panel="privacy" hidden><section class="cat-card"><h2>API key lifetime</h2>
    <p>Core security stays active for every conversation. <a href="<?php echo esc_url(admin_url('admin.php?page=ccat-security')); ?>">Review security events</a></p>
    <?php ccat_toggle('security_mail','Email the WordPress administrator about new public security events (at most once per day, no chat text)',$c); ?>
    <p>Administrators can replace the key. The saved value is never displayed. Expiration erases this site’s encrypted copy and disables public chat. It cannot revoke a key at OpenAI or erase backups.</p>
    <?php ccat_input('key_months','Delete key after months (0 keeps it)',$c['key_months'],'number','min="0" max="120"');
    echo '<p>'.esc_html($c['expires']?'Expires '.ccat_at($c['expires']):'No expiry scheduled. The timer starts when enabled or when you replace the key.').'</p>';
    ccat_toggle('renew','Restart the expiry timer when saving',[]);
    ccat_toggle('remove_key','Remove the saved key and disable public chat',[]);
    ?><p>The plugin must remain active. It rejects expired keys on access and removes them on the next WordPress run.</p></section>
    <section class="cat-card"><div class="cat-row"><h2>Conversation retention</h2><button class="button" type="button" id="cat-reset-limits">Use 12 months and 5,000 chats</button></div><p>Zero disables a limit. Daily cleanup permanently removes whole threads exceeding either limit, including click and retry records. Reports and statistics reflect retained data.</p><div class="cat-grid"><?php
    ccat_input('keep_months','Months since last message',$c['keep_months'],'number','min="0" max="120"');
    ccat_input('keep_count','Maximum conversations to keep',$c['keep_count'],'number','min="0" max="1000000"');
    ?></div></section></div>
    <div data-panel="templates" hidden><section class="cat-card"><h2>Setup templates</h2>
    <p>Transfer design, labels, common questions, model, greeting and form type. Review client details before sharing. Site credentials, recipients, avatar, page URLs, retention and form IDs stay local.</p>
    <label><input type="checkbox" id="ccat-include-rules"> Include personality and special instructions in export</label>
    <label><input type="checkbox" id="ccat-include-faq"> Include approved FAQs in export</label>
    <p><button type="button" class="button" id="ccat-export">Export template</button></p>
    <label>Upload template <input type="file" accept=".json,application/json" id="ccat-import"></label>
    <p id="ccat-result" role="status"></p>
    <input type="hidden" name="imported" value="0"><div id="cat-import-review" hidden>
    <label>Personality after import<textarea name="personality" rows="3"><?php echo esc_textarea($c['personality']??''); ?></textarea></label>
    <label>Special Instructions For Bot after import<textarea name="ccat_instructions" data-old-rules="<?php echo esc_attr($c['restrictions']??''); ?>" rows="5"><?php echo esc_textarea(ccat284_profile($id)['special']); ?></textarea></label>
    <label>FAQs after import<textarea name="faq" rows="5"><?php echo esc_textarea(get_post_field('post_content',$id,'raw')); ?></textarea></label></div></section></div>
    <div class="cat-actions"><button type="submit" class="button button-primary">Save ChattyCat settings</button><span>Applies to this website only</span></div>
    </form><?php ccat16_warning('reset'); ?></div><?php
}
function ccat_color_input($name,$label,$value) {
    $value=ccat_hex($value);
    $id='cat-hex-'.sanitize_key($name);
    ?>
    <div class="cat-color">
        <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
        <div class="cat-hex">
            <input type="color" aria-label="<?php echo esc_attr('Pick '.$label); ?>" value="<?php echo esc_attr($value); ?>">
            <input type="text" data-hex required pattern="#?([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})" title="Enter a hex color such as #24364B" autocomplete="off" spellcheck="false" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr(strtoupper($value)); ?>">
        </div>
    </div>
    <?php
}
function ccat_design_panel($c) {
    $design=ccat_design($c);
    ?>
    <div class="cat-design"><div><section class="cat-card"><h2>Launcher</h2>
    <div class="cat-row"><img id="cat-avatar" alt="" width="52" height="52" <?php echo $c['avatar']?'src="'.esc_url($c['avatar']).'"':'hidden'; ?>>
    <input type="hidden" name="avatar_id" value="<?php echo (int)$c['avatar_id']; ?>"><input type="hidden" name="avatar_clear" value="0">
    <button type="button" id="cat-media" class="button">Choose from Media Library</button><button type="button" class="button-link" id="cat-remove">Remove</button></div>
    <?php ccat_toggle('text_launcher','Use a text button instead of the chat icon',$c); ?>
    <button type="button" id="cat-edit-launch" class="button-link">Edit “Chat now” in translations</button>
    <div class="cat-swatches"><?php ccat_color_input('color','Launcher and menu accent',$c['color']); ?></div>
    <h3>Floating button size</h3>
    <p>Choose a preset or enter 44–96 pixels. Mobile applies to screens up to 767 px wide. The icon scales with its button. For text, the size sets the minimum height and the label sets the width.</p>
    <?php foreach(['icon','text'] as $mode): ?>
    <div class="cc288-sizes" data-launch-mode="<?php echo $mode; ?>" <?php if(($mode==='text')!==(bool)$c['text_launcher'])echo 'hidden'; ?>>
        <?php foreach(['desktop'=>'Desktop','mobile'=>'Mobile'] as $device=>$label):
            $key='launch_'.$mode.'_'.$device;
            [,$default,$max,$min]=ccat_dimensions()[$key]; ?>
        <div class="cc288-size">
            <div class="cc288-controls">
                <?php ccat_input("design[$key]",$label.' (px)',$design[$key],'number','required min="'.$min.'" max="'.$max.'" step="1"'); ?>
                <div role="group" aria-label="<?php echo $label; ?> size presets">
                <?php foreach(['Small'=>$min,'Default'=>$default,'Large'=>($mode==='icon'?72:64)] as $preset=>$pixels): ?>
                    <button type="button" data-launch-px="<?php echo $pixels; ?>" title="<?php echo $pixels; ?> px"><?php echo $preset; ?></button>
                <?php endforeach; ?>
                </div>
            </div>
            <div class="cc288-demo" aria-hidden="true"><div class="cat-mock-launch"><?php if($mode==='icon')ccat_launcher_icon(); ?></div></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <h3>Closed button animation</h3>
    <div class="cat-grid"><?php
        ccat_select('design[launch_effect]','Animation',$design['launch_effect'],ccat_launcher_effects());
        ccat_input('design[launch_interval]','Repeat every (seconds)',$design['launch_interval'],'number','required min="5" max="300" step="1"');
    ?></div>
    <div class="cat-row cc288-play"><button type="button" class="button" id="cc288-play">Preview animation</button><span role="status" id="cc288-motion-note"></span></div>
    <p>The button bounces every 5 seconds by default. Choose Off for a still button. The first animation waits for the selected interval. Motion pauses when chat is open or the page is hidden and stays off for visitors who prefer reduced motion.</p>
    </section><section class="cat-card"><h2>Bubble position</h2>
    <p>Margins are measured from the selected edges. Center positions ignore the side margin. The widget adjusts to fit smaller screens.</p>
    <div class="cat-grid"><?php
    ccat_select('design[position]','Position',$design['position'],ccat_positions());
    $sizing=static function($keys)use($design){
        foreach($keys as $key){
            $spec=ccat_dimensions()[$key];
            ccat_input('design['.$key.']',$spec[0].' (px)',$design[$key],'number','required min="'.($spec[3]??0).'" max="'.$spec[2].'" step="1"');
        }
    };
    $sizing(['edge_x','edge_y']); ?></div>
    </section><section class="cat-card"><h2>Thinking dots</h2>
    <p>Dots show that a reply is in progress. The waiting text in Widget text is read by screen readers.</p>
    <div class="cat-grid"><?php $sizing(['dot_size']); ?></div>
    <div class="cat-swatches"><?php ccat_color_input('design[dots_active]','Active dot',$design['dots_active']);ccat_color_input('design[dots_idle]','Inactive dots',$design['dots_idle']); ?></div>
    </section><section class="cat-card"><h2>Message a human button</h2>
    <p>Appears under an unknown answer when a human form or contact link is available. Edit its label in Widget text.</p>
    <div class="cat-grid"><?php $sizing(['handoff_width','handoff_radius','handoff_x','handoff_y']); ?></div>
    <div class="cat-swatches"><?php foreach(['bg'=>'Background','text'=>'Text','border'=>'Border','hover'=>'Hover background','hover_text'=>'Hover text','focus'=>'Focus ring'] as $k=>$label)
        ccat_color_input('design[handoff_'.$k.']',$label,$design['handoff_'.$k]); ?></div>
    </section><section class="cat-card"><h2>Corner radius</h2>
    <p>Set each radius in pixels. Use 0 for square corners.</p>
    <div class="cat-grid"><?php
    foreach (ccat_dimensions() as $key=>[$label,,$max]) {
        if ($key==='handoff_radius' || !str_ends_with($key,'_radius')) continue;
        ccat_input('design['.$key.']',$label.' (px)',$design[$key],'number','required min="0" max="'.$max.'" step="1"');
    }
    ?></div>
    <h3>Human form submit border</h3><p>Use 0 to remove the border from the embedded form. The keyboard focus outline stays visible.</p>
    <div class="cat-grid"><?php
    ccat_input('design[form_button_width]','Border width (px)',$design['form_button_width'],'number','required min="0" max="8" step="1"');
    ccat_color_input('design[form_button_border]','Submit border color',$design['form_button_border']);
    ?></div></section><section class="cat-card"><h2>Typography</h2><p>Use the website font or a family already loaded by the site. Custom fonts use the family name.</p>
    <?php foreach (['body'=>'Chat and menu','header'=>'Heading','form'=>'Human form','handoff'=>'Message a human button'] as $k=>$label) {
        echo '<h3>'.$label.'</h3><div class="cat-grid">';
        ccat_select("design[{$k}_font]",'Family',$design[$k.'_font'],ccat_fonts());
        ccat_input("design[{$k}_custom]",'Custom family',$design[$k.'_custom']);
        ccat_input("design[{$k}_size]",'Size in pixels',$design[$k.'_size'],'number','min="12" max="28"');
        ccat_select("design[{$k}_weight]",'Weight',$design[$k.'_weight'],[300=>'Light',400=>'Regular',500=>'Medium',600=>'Semibold',700=>'Bold',800=>'Extra bold',900=>'Black']);
        echo '</div>';
    } ?></section><section class="cat-card"><h2>Common question buttons</h2><div class="cat-grid"><?php
    ccat_input('design[starter_size]','Size in pixels',$design['starter_size'],'number','min="12" max="28"');
    ccat_select('design[starter_weight]','Weight',$design['starter_weight'],[300=>'Light',400=>'Regular',500=>'Medium',600=>'Semibold',700=>'Bold',800=>'Extra bold',900=>'Black']);
    ?></div><p>These buttons use the chat font. Edit the questions in Widget text.</p></section><section class="cat-card"><h2>Colors</h2>
    <p>Type or paste a hex value like #24364B, or select a swatch. Three-digit values also work.</p>
    <?php foreach (ccat_colors() as $heading=>$palette) {
        if(isset($palette['dots_active']) || isset($palette['handoff_bg']))continue;
        echo '<h3>'.$heading.'</h3><div class="cat-swatches">';
        foreach ($palette as $k=>$v) {
            if ($k==='form_button_border') continue;
            $label=['bubble'=>'Launcher icon or text','form_button'=>'Submit background','form_submit'=>'Submit text','form_border'=>'Field border','cta_bg'=>'Quote button','cta_text'=>'Quote text','hint'=>'Placeholder','heading'=>'Header text','header'=>'Header background','user_bg'=>'Visitor background','user_text'=>'Visitor text','form_input'=>'Input text','card'=>'Menu choices'][$k]??ucfirst(str_replace(['_','bg'],[' ','background'],$k));
            ccat_color_input('design['.$k.']',$label,$design[$k]);
        }
        echo '</div>';
    } ?></section></div>
    <aside class="cat-sample"><strong>Design preview</strong>
    <div class="cat-tabs" role="group" aria-label="Design preview">
        <button type="button" data-sample="chat" aria-pressed="true">Chat</button>
        <button type="button" data-sample="form" aria-pressed="false">Human form</button>
    </div>
    <div class="cat-mock">
        <header></header>
        <div class="cat-mock-chat">
            <span>How much is it?</span><p></p><button type="button" class="cat-mock-quote" disabled></button>
            <div class="cat-mock-wait" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
            <button type="button" class="cat-mock-handoff"></button>
            <div id="cat-starter-preview"></div>
            <div class="cat-mock-compose"><div class="cat-mock-field"></div><button type="button" class="cat-mock-send" disabled></button></div>
        </div>
        <div class="cat-mock-human" hidden>
            <div>First name</div><div class="cat-mock-input">Your name</div>
            <div>Phone</div><div class="cat-mock-input">Phone number</div>
            <button type="button" class="cat-mock-submit" disabled>Submit</button>
        </div>
    </div>
    <p>Preview only. The connected form supplies its own labels and fields.</p></aside></div><?php
}
