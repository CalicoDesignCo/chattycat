<?php
defined('ABSPATH') || exit;

// Claim a message before reserving budget or talking to the provider. The receipt
// is deliberately separate from saved conversations so an unfinished send never
// appears in the inbox, usage totals or outbound email.
function ccat_receipts() {
    global $wpdb;
    return $wpdb->prefix.'chattycat_local_requests';
}
function ccat_install_receipts() {
    global $wpdb;
    if (get_option('ccat_receipt_schema')==='1') return;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $table = ccat_receipts();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        request_key char(64) NOT NULL,
        fingerprint char(64) NOT NULL,
        started bigint unsigned NOT NULL,
        turn_id bigint unsigned NOT NULL DEFAULT 0,
        action_name varchar(20) NOT NULL DEFAULT '',
        PRIMARY KEY  (request_key),
        KEY saved_turn (turn_id)
    ) $charset;");
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===$table) {
        update_option('ccat_receipt_schema','1',false);
    }
}
add_action('init','ccat_install_receipts',6);

function ccat_receipt_response($key,$fingerprint,$bot,$session) {
    global $wpdb;
    $table = ccat_receipts();
    $turns = ccat_table();
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT r.fingerprint,r.started,r.turn_id,r.action_name,t.answer FROM $table r
         LEFT JOIN $turns t ON t.id=r.turn_id AND t.bot=%d AND t.session=%s
         WHERE r.request_key=%s",$bot,$session,$key));
    if ($wpdb->last_error) return ccat_error('Please try again later.',503);
    if (!$row) return null;
    if ($fingerprint!==null && !hash_equals($row->fingerprint,$fingerprint)) {
        return ccat_error('Please send this as a new message.',409);
    }
    if (!$row->turn_id && time()-(int)$row->started<60) {
        return new WP_REST_Response(['pending'=>true],202);
    }
    if ($row->answer===null) return ccat_error('This reply is unavailable. Please ask again.',409);
    $reply=['answer'=>ccat_mask($row->answer,false),'action'=>$row->action_name];
    if(in_array('portal',explode('+',$row->action_name),true)){
        $portal=ccat281_portal($bot);
        if($portal)$reply['portal']=$portal;
        else $reply=ccat281_reply($bot,ccat_site_config(),'portal');
    }
    if(get_option('ccat13_schema')==='1'){
        $trace=json_decode($wpdb->get_var($wpdb->prepare('SELECT trace_data FROM '.ccat_activity().' WHERE turn_id=%d',$row->turn_id))??'',true);
        if(!empty($trace['offered_controls']) && !isset($trace['rendered_controls']))$reply['track_render']=true;
    }
    return rest_ensure_response($reply+['titles'=>ccat280_titles($bot,$reply['answer']),'reused'=>true,'tag'=>ccat_click_tag((int)$row->turn_id,$session)]);
}

function ccat_claim_message($key,$fingerprint,$bot,$session) {
    global $wpdb;
    $table = ccat_receipts();
    $changed = $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO $table (request_key,fingerprint,started) VALUES (%s,%s,%d)",
        $key,$fingerprint,time()));
    if ($changed===1) return true;
    return ccat_receipt_response($key,$fingerprint,$bot,$session) ?: ccat_error('Chat is temporarily unavailable.',503);
}
