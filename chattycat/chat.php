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
    global $wpdb;
    $name = 'ccat_daily_'.$bot;
    $day = gmdate('Ymd').':';
    add_option($name, $day.'0', '', false);
    $sql = "UPDATE {$wpdb->options} SET option_value = CONCAT(%s, IF(LEFT(option_value,9)=%s, CAST(SUBSTRING(option_value,10) AS UNSIGNED)+1, 1))
        WHERE option_name=%s AND (LEFT(option_value,9)<>%s OR CAST(SUBSTRING(option_value,10) AS UNSIGNED)<%d)";
    return $limit > 0 && $wpdb->query($wpdb->prepare($sql,$day,$day,$name,$day,$limit)) === 1;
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
    $local = ccat_local_reply($question,$config);
    $token = $local ? '' : ccat_token();
    if ((!$token || !$config['model']) && !$local) {
        return ccat_error(ccat_preview() ? 'Save an OpenAI project key in ChattyCat to test AI answers.' : 'Chat is currently unavailable. Please contact the business directly.',503);
    }
    if (ccat_preview()) $config['inbox'] = '';
    $claim = ccat_claim_message($key,$fingerprint,$bot->ID,$session);
    if ($claim!==true) return $claim;
    $table = ccat_table();
    $reply=$local;
    if (!$reply) {
        $history = $wpdb->get_results($wpdb->prepare("SELECT question,answer FROM $table WHERE bot=%d AND session=%s ORDER BY id DESC LIMIT 4",$bot->ID,$session));
        $history=array_values(array_filter($history,static fn($turn)=>
            !ccat_sensitive($turn->question) && !ccat_sensitive($turn->answer,false) &&
            !ccat_protected_request($turn->question) && !ccat_blocked_task($turn->question)));
        $search = $question;
        if (str_word_count($question)<6 && !empty($history[0])) $search .= ' '.$history[0]->question;
        $current = ccat_current_page($bot->ID,$data['page'] ?? '');
        $website = ccat_website_context($bot->ID,$search,$current);
        $docs = ccat_doc_context($bot->ID,$search);
        $config['prefer_website'] = get_post_meta($bot->ID,'_ccat_doc_priority',true)==='website';
        $faq = trim(wp_strip_all_tags($bot->post_content));
        $instructions = get_post_meta($bot->ID,'_ccat_instructions',true);
        if (($website || $faq || $docs) && !ccat_reserve($bot->ID,$config['limit'])) {
            $wpdb->delete(ccat_receipts(),['request_key'=>$key,'turn_id'=>0]);
            return ccat_error('The daily chat limit has been reached.',429);
        }
        $config['business_name'] = $bot->post_title;
        $reply = ccat_grounded_answer($question,$current,$history,$website,$faq,$instructions,$config,$token,$docs);
    }
    if (ccat_sensitive($reply['answer'],false)) $reply=ccat_response(ccat_guard_rules()['marker'])+['event'=>'output'];
    $mailed=empty($config['inbox']) || $config['delivery']==='off' ? 2 : ($config['delivery']==='instant'?0:3);
    $saved = $wpdb->insert($table,['recipient'=>ccat_recipient_id($config),'mailed'=>$mailed,'bot'=>$bot->ID,'brand_id'=>(int)get_post_meta($bot->ID,'_ccat_brand',true),'session'=>$session,'created'=>current_time('mysql',true),'question'=>$question,'answer'=>$reply['answer']]);
    if (!$saved) return ccat_error('Chat is temporarily unavailable.',503);
    $turn_id = (int)$wpdb->insert_id;
    $event=$reply['event']??'';
    $preview=ccat_preview();
    $metrics=['turn_id'=>$turn_id,'gap'=>$reply['gap']??'','preview'=>(int)$preview];
    if (get_option('ccat_metric_schema')==='3') $metrics['guard_event']=$event;
    $wpdb->insert(ccat_activity(),$metrics);
    $reply['tag']=ccat_click_tag($turn_id,$session);
    unset($reply['gap'],$reply['event']);
    $wpdb->update(ccat_receipts(),['turn_id'=>$turn_id,'action_name'=>$reply['action']],['request_key'=>$key]);
    if ($event) ccat_alert_admin($event,$preview);
    return rest_ensure_response($reply);
}
