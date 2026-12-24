<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function () {
    add_submenu_page('chattycat','Conversations','Conversations','manage_options','ccat-inbox','ccat_inbox_page');
});
// Page by the latest turn of each session. A long thread is never split
// into unrelated rows or returned again on the next page.
function ccat_thread_page($bot=0,$before=0,$limit=20,$q='',$dates=[]) {
    global $wpdb;
    $table = ccat_table();
    $filter = $bot ? $wpdb->prepare('WHERE bot=%d',$bot) : '';
    $matches=[];
    if ($q!=='') {
        $like='%'.$wpdb->esc_like($q).'%';
        $matches[]=$wpdb->prepare('(question LIKE %s OR answer LIKE %s)',$like,$like);
    }
    if (!empty($dates['from'])) $matches[]=$wpdb->prepare('created >= %s',gmdate('Y-m-d H:i:s',$dates['from']->getTimestamp()));
    if (!empty($dates['to'])) $matches[]=$wpdb->prepare('created < %s',gmdate('Y-m-d H:i:s',$dates['to']->modify('+1 day')->getTimestamp()));
    $cursor = $before ? $wpdb->prepare('HAVING MAX(id)<%d',$before) : '';
    if ($matches) $cursor.=($cursor?' AND ':' HAVING ').'MAX(CASE WHEN '.implode(' AND ',$matches).' THEN 1 ELSE 0 END)=1';
    $heads = $wpdb->get_results($wpdb->prepare(
        "SELECT bot,session,MAX(id) AS newest FROM $table $filter
         GROUP BY bot,session $cursor ORDER BY newest DESC LIMIT %d",$limit+1));
    if (!$heads) return [[],0];
    $more = count($heads)>$limit;
    if ($more) array_pop($heads);
    $threads = $pairs = [];
    foreach ($heads as $head) {
        $pairs[] = $wpdb->prepare('(bot=%d AND session=%s AND id<=%d)',$head->bot,$head->session,$head->newest);
        $threads[$head->bot.'|'.$head->session] = [];
    }
    $rows = $wpdb->get_results("SELECT id,bot,session,created,question,answer,mailed FROM $table WHERE ".implode(' OR ',$pairs).' ORDER BY id');
    foreach ($rows as $row) {
        $row->question=ccat_mask($row->question);
        $row->answer=ccat_mask($row->answer,false);
        $threads[$row->bot.'|'.$row->session][] = $row;
    }
    return [array_values(array_filter($threads)),$more ? (int)end($heads)->newest : 0];
}
function ccat_thread_time($date,$format='M j, Y · g:i a') {
    return ccat_at(strtotime($date.' UTC'),$format);
}
function ccat_thread_summary($turns) {
    $states = array_map('intval',array_column($turns,'mailed'));
    if (in_array(3,$states,true)) return 'Scheduled report';
    if (in_array(0,$states,true)) return 'Queued for QA';
    if (in_array(1,$states,true)) return 'Accepted by mailer';
    return 'Email disabled';
}
function ccat_inbox_page() {
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    $bot = absint($_GET['bot'] ?? 0);
    $before = absint($_GET['before'] ?? 0);
    ccat_head('Conversations','ccat-inbox');
    $q=sanitize_text_field(wp_unslash($_GET['q']??''));
    $dates=ccat_dates(0);
    ccat_filters('ccat-inbox',$dates,$q);
    [$threads,$next] = ccat_thread_page($bot,$before,20,$q,$dates);
    $url = add_query_arg(['page'=>'ccat-inbox','bot'=>$bot,'q'=>rawurlencode($q),'from'=>$dates['from']?$dates['from']->format('Y-m-d'):'','to'=>$dates['to']?$dates['to']->format('Y-m-d'):''],admin_url('admin.php'));
    ?>
    <div id="ccat-inbox">
    <p>Open a conversation to read it from the beginning. Times are shown in <?php echo esc_html(ccat_zone()->getName()); ?>.</p>
    <style>
    #ccat-inbox {max-width:1080px}
    #ccat-inbox details {background:#fff;border:1px solid #d6d9df;border-radius:9px;margin:10px 0;overflow:hidden}
    #ccat-inbox summary {display:flex;gap:16px;align-items:center;padding:16px 20px;cursor:pointer;list-style:none}
    #ccat-inbox summary::-webkit-details-marker{display:none}
    #ccat-inbox summary:focus-visible{outline:2px solid #2271b1;outline-offset:-3px}
    #ccat-inbox summary:hover,#ccat-inbox details[open] summary{background:#f7fafc}
    #ccat-inbox summary::after {content:'›';font-size:23px;color:#325678}
    #ccat-inbox details[open] summary::after {transform:rotate(90deg)}
    #ccat-inbox .ccat-subject {flex:1;min-width:0}
    #ccat-inbox .ccat-subject strong {font-size:15px;display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;line-height:1.6;color:#18344d}
    #ccat-inbox small {display:block;margin-top:3px;font-size:12px;color:#556571}
    #ccat-inbox .ccat-count {background:#e9f1fb;color:#1a5180;border-radius:18px;padding:4px 12px;font-weight:600;white-space:nowrap}
    #ccat-inbox .ccat-thread {border-top:1px solid #e0e6eb;padding:4px 22px 18px}
    #ccat-inbox .ccat-pair {display:grid;gap:10px;padding:14px 0}
    #ccat-inbox .ccat-pair + .ccat-pair {border-top:1px solid #edf0f3}
    #ccat-inbox .ccat-bubble {justify-self:start;max-width:82%;overflow-wrap:anywhere;padding:10px 14px;background:#f3f5f7;border-radius:12px}
    #ccat-inbox .ccat-bubble p {white-space:pre-wrap;margin:4px 0 0;font-size:14px}
    #ccat-inbox .ccat-bubble b {font-size:12px;color:#425771}
    #ccat-inbox .ccat-bubble time {margin-left:10px;font-size:12px;color:#556571}
    #ccat-inbox .ccat-answer {justify-self:end;background:#eaf4fc}
    #ccat-inbox .ccat-answer a {overflow-wrap:anywhere}
    @media(max-width:640px){#ccat-inbox summary{padding:12px;gap:8px;flex-wrap:wrap}#ccat-inbox .ccat-subject{flex-basis:100%}#ccat-inbox .ccat-thread{padding:4px 12px 14px}}
    </style>
    <?php if ($before): ?><a href="<?php echo esc_url($url); ?>">← Latest conversations</a><?php endif; ?>
    <?php if (!$threads): ?><p>No conversations found.</p><?php endif; ?>
    <?php foreach ($threads as $turns):
        $first = $turns[0];
        $last = end($turns);
        $count = count($turns);
        ?>
        <details>
            <summary>
                <span class="ccat-subject"><strong><?php echo esc_html($first->question); ?></strong>
                <small><?php echo esc_html(get_the_title($first->bot).' · '.ccat_thread_time($last->created)); ?></small></span>
                <span class="ccat-count"><?php echo (int)$count; ?> <?php echo $count===1?'exchange':'exchanges'; ?></span>
                <small><?php echo esc_html(ccat_thread_summary($turns)); ?></small>
            </summary>
            <div class="ccat-thread">
            <?php foreach ($turns as $turn): ?>
                <div class="ccat-pair">
                    <div class="ccat-bubble"><b>Visitor</b><time><?php echo esc_html(ccat_thread_time($turn->created,'M j · g:i a')); ?></time><p><?php echo esc_html($turn->question); ?></p></div>
                    <div class="ccat-bubble ccat-answer"><b>ChattyCat</b><p><?php echo wp_kses(make_clickable(esc_html($turn->answer)),['a'=>['href'=>true,'rel'=>true]],['https','mailto','tel']); ?></p></div>
                </div>
            <?php endforeach; ?>
            <small>Session <?php echo esc_html($first->session); ?></small>
            </div>
        </details>
    <?php endforeach; ?>
    <?php if ($next): ?><a class="button" href="<?php echo esc_url(add_query_arg('before',$next,$url)); ?>">Older conversations →</a><?php endif; ?>
    </div></div>
    <?php
}
