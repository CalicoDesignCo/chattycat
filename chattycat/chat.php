<?php
defined('ABSPATH') || exit;

require_once __DIR__.'/answers.php';
require_once __DIR__.'/receipts.php';

function ccat_error($message, $status) {
    if (!ccat_preview()) {
        $codes=[400=>'short',404=>'unavailable',409=>'retry',429=>'limit',503=>'offline'];
        if (isset($codes[$status])) $message=ccat_say($codes[$status]);
    }
    return new WP_Error('chattycat', $message, ['status'=>$status]);
}
// One counter per bot. Conditional database updates serialize competing reservations.
function ccat_reserve($bot, $limit) {
    $name = 'ccat_daily_'.$bot;
    $day = gmdate('Ymd').':';
    // Compare the complete old value so a concurrent reservation or UTC rollover
    // cannot overwrite a newer count. Never use a cached get_option for this.
    for ($attempt=0;$attempt<10;$attempt++) {
        $old=ccat_counter_read($name);
        $count=str_starts_with($old,$day)?(int)substr($old,9):0;
        if ($count>=$limit) return false;
        if (!ccat_counter_claim($name,$old,$day.($count+1))) continue;
        if ($count+1===$limit && ccat_site_config()['limit_email']!=='') ccat_limit_alert($bot);
        return true;
    }
    return false;
}
add_action('rest_api_init', function () {
    register_rest_route('chattycat/v1','/bots/(?P<bot>[1-9][0-9]*)/reply', [
        'methods'=>'POST','permission_callback'=>'__return_true','callback'=>'ccat_reply',
    ]);
});
function ccat_reply($req) {
    global $wpdb;
    $bot = ccat_public_bot((int)$req['bot']);
    if (!$bot) return ccat_error('Chat unavailable.',404);
    $data = $req->get_json_params();
    $raw = is_string($data['question'] ?? null) ? $data['question'] : '';
    $session = $data['session'] ?? '';
    if (!is_string($session) || !wp_is_uuid($session,4)) return ccat_error('Reopen chat to continue.',400);
    $request_id = $data['lookup'] ?? $data['request_id'] ?? '';
    if (!is_string($request_id) || !wp_is_uuid($request_id,4)) return ccat_error('Reopen chat and try again.',400);
    $key = hash('sha256',$bot->ID.'|'.strtolower($session).'|'.strtolower($request_id));
    if (isset($data['lookup'])) {
        return ccat_receipt_response($key,null,$bot->ID,$session)
            ?: rest_ensure_response(['answer'=>ccat_mask((string)get_transient('ccat_reply_'.$key),false) ?: null]);
    }
    if (strlen($raw)>8000) return ccat_error('Please send a shorter question or reopen chat.',400);
    $question=ccat_mask(trim(sanitize_textarea_field(ccat_mask($raw))));
    if (!$question || strlen($question)>2000) return ccat_error('Please send a shorter question or reopen chat.',400);
    $fingerprint = hash('sha256',$question);
    $prior = ccat_receipt_response($key,$fingerprint,$bot->ID,$session);
    if ($prior) return $prior;
    if (!empty($data['retry_only'])) return ccat_error('No original message found.',409);
    $config = ccat_site_config();
    $started=microtime(true);
    $GLOBALS['ccat_trace110']=['calls'=>0,'prompt'=>0,'completion'=>0];
    $plan=[];$current = ccat_current_page($bot->ID,$data['page'] ?? '');
    $local = ccat_local_reply($question,$config);
    if ($local) {
        ccat_trace('resolved',ccat_request_type($question).' · local');
        ccat_trace('checks',($local['event']??'')?: (ccat_blocked_task($question)?'Unsupported task blocked':'Local response'));
    }
    $table = ccat_table();
    if (!$local) {
        $places=ccat_locations($config['locations']) ?: [];
        $history=ccat_history($bot->ID,$session,ccat_preview());
        $plan=ccat_dialogue_plan($question,$places,$history,$current);
        $local=ccat_route_request($plan,$places,$config);

    }
    $token = $local ? '' : ccat_token();
    if ((!$token || !$config['model']) && !$local) {
        return ccat_error(ccat_preview() ? 'Save an OpenAI project key in ChattyCat to test AI answers.' : 'Chat is currently unavailable. Please contact the business directly.',503);
    }
    if (ccat_preview()) $config['inbox'] = '';
    $claim = ccat_claim_message($key,$fingerprint,$bot->ID,$session);
    if ($claim!==true) return $claim;
    $reply=$local;
    if (!$reply) {
        $search=ccat_search_request($plan);
        $index=ccat_library_index($bot->ID,$search,$current);
        $config['directory']=[];
        foreach (array_slice($index,0,80) as $i=>$item) $config['directory']['P'.($i+1)]=$item;
        ccat_trace('search',count($index).' pages · '.wp_html_excerpt($search,220).' · '.implode(', ',array_column(array_slice($index,0,5),'label')));
        $website = ccat_website_context($bot->ID,$search,$current,$plan['topic']);
        $docs = ccat_doc_context($bot->ID,$search);
        $config['prefer_website'] = get_post_meta($bot->ID,'_ccat_doc_priority',true)==='website';
        $faq = trim(wp_strip_all_tags($bot->post_content));
        $instructions = get_post_meta($bot->ID,'_ccat_instructions',true);
        if (($website || $faq || $docs) && !ccat_reserve($bot->ID,$config['limit'])) {
            $wpdb->delete(ccat_receipts(),['request_key'=>$key,'turn_id'=>0]);
            return ccat_error('The daily chat limit has been reached.',429);
        }
        $config['business_name'] = $bot->post_title;
        $reply = ccat_grounded_answer($question,$current,$plan['history'],$website,$faq,$instructions,$config,$token,$docs,$plan);
    }
    $reply=ccat_finish_dialogue($reply,$plan,$config);
    if (ccat_sensitive($reply['answer'],false)) $reply=ccat_response(ccat_guard_rules()['marker'])+['event'=>'output'];
    $mailed=empty($config['inbox']) || $config['delivery']==='off' ? 2 : ($config['delivery']==='instant'?0:3);
    $saved = $wpdb->insert($table,['recipient'=>ccat_recipient_id($config),'mailed'=>$mailed,'bot'=>$bot->ID,'brand_id'=>(int)get_post_meta($bot->ID,'_ccat_brand',true),'session'=>$session,'created'=>current_time('mysql',true),'question'=>$question,'answer'=>$reply['answer']]);
    if (!$saved) return ccat_error('Chat is temporarily unavailable.',503);
    $turn_id = (int)$wpdb->insert_id;
    $event=$reply['event']??'';
    $preview=ccat_preview();
    $metrics=['turn_id'=>$turn_id,'gap'=>$reply['gap']??'','preview'=>(int)$preview];
    if (in_array(get_option('ccat_metric_schema'),['3','4'],true)) $metrics['guard_event']=$event;
    if (get_option('ccat_metric_schema')==='4') $metrics['dialogue']=$reply['dialogue']??($event || !empty($reply['gap']) || ccat_request_type($question)==='ack' || ccat_local_reply($question,$config)?'other':'answered');
    if ($preview) $reply['diagnostics']=ccat_preview_trace($started,$config,$event,$reply);
    unset($GLOBALS['ccat_trace110'],$reply['dialogue']);
    $wpdb->insert(ccat_activity(),$metrics);
    $reply['tag']=ccat_click_tag($turn_id,$session);
    unset($reply['gap'],$reply['event']);
    $wpdb->update(ccat_receipts(),['turn_id'=>$turn_id,'action_name'=>$reply['action']],['request_key'=>$key]);
    if ($event) ccat_alert_admin($event,$preview);
    return rest_ensure_response($reply);
}
