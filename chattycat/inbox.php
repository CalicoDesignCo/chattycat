<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function () {
    add_submenu_page('chattycat','Conversations','Conversations','manage_options','ccat-inbox','ccat_inbox_page');
});
// Page by the latest turn of each session. A long thread is never split
// into unrelated rows or returned again on the next page.
function ccat_thread_page($bot=0,$before=0,$limit=20,$q='',$dates=[],$attention='all',$page=0,$testing=false) {
    global $wpdb;
    $table = $testing?ccat16_trials():ccat_table();
    $filter = $bot ? $wpdb->prepare('WHERE bot=%d',$bot) : '';
    $matches=[];
    if ($q!=='') {
        $like='%'.$wpdb->esc_like($q).'%';
        $matches[]=$wpdb->prepare('(question LIKE %s OR answer LIKE %s)',$like,$like);
    }
    if (!empty($dates['from'])) $matches[]=$wpdb->prepare('created >= %s',gmdate('Y-m-d H:i:s',$dates['from']->getTimestamp()));
    if (!empty($dates['to'])) $matches[]=$wpdb->prepare('created < %s',gmdate('Y-m-d H:i:s',$dates['to']->modify('+1 day')->getTimestamp()));
    $metrics=ccat_activity();$ready=get_option('ccat13_schema')==='1';
    if($ready && in_array($attention,['open','resolved'],true)){
        $needs="attention=1 OR (attention=0 AND gap<>'' AND guard_event='' AND reason NOT IN ('scope','protection','clarification'))";
        $whereAttention=$attention==='resolved'?'attention=2':$needs;
        $matches[]=$testing?"($whereAttention)":"id IN (SELECT turn_id FROM $metrics WHERE $whereAttention)";
    }
    $cursor = $before ? $wpdb->prepare('HAVING MAX(id)<%d',$before) : '';
    if ($matches) $cursor.=($cursor?' AND ':' HAVING ').'MAX(CASE WHEN '.implode(' AND ',$matches).' THEN 1 ELSE 0 END)=1';
    $sql="SELECT bot,session,MAX(id) AS newest FROM $table $filter GROUP BY bot,session $cursor";
    $total=$page?(int)$wpdb->get_var("SELECT COUNT(*) FROM ($sql) AS filtered_threads"):0;
    $page=min(max(1,$page),max(1,(int)ceil($total/$limit)));
    $heads=$wpdb->get_results($sql.' ORDER BY newest DESC LIMIT '.(int)($limit+1).' OFFSET '.(int)(($page-1)*$limit));
    if (!$heads) return [[],0,$total,$page];
    $more = count($heads)>$limit;
    if ($more) array_pop($heads);
    $threads = $pairs = [];
    foreach ($heads as $head) {
        $pairs[] = $wpdb->prepare('(bot=%d AND session=%s AND id<=%d)',$head->bot,$head->session,$head->newest);
        $threads[$head->bot.'|'.$head->session] = [];
    }
    $fields=$ready?",m.attention,m.reason,m.gap,m.guard_event,m.trace_data,m.preview":"";
    $join=$ready?" LEFT JOIN $metrics m ON m.turn_id=$table.id":"";
    if($testing){$fields=',attention,reason,gap,guard_event,trace_data,preview';$join='';}
    $rows = $wpdb->get_results("SELECT id,bot,session,created,question,answer,mailed $fields FROM $table $join WHERE ".implode(' OR ',$pairs).' ORDER BY id');
    foreach ($rows as $row) {
        $row->question=ccat_mask($row->question);
        $row->answer=ccat_mask($row->answer,false);
        $threads[$row->bot.'|'.$row->session][] = $row;
    }
    return [array_values(array_filter($threads)),$more ? (int)end($heads)->newest : 0,$total,$page];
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
    $test=($_GET['view']??'')==='test';
    $page=max(1,absint($_GET['paged']??1));
    ccat_head('Conversations','ccat-inbox');
    echo '<nav class="cat-tabs"><a class="button '.(!$test?'button-primary':'').'" href="'.esc_url(admin_url('admin.php?page=ccat-inbox')).'">Conversations</a> <a class="button '.($test?'button-primary':'').'" href="'.esc_url(admin_url('admin.php?page=ccat-inbox&view=test')).'">Test</a></nav>';
    if($test)echo '<p>Administrator-only tests. Excluded from visitor statistics, reports and email.</p>';
    $q=sanitize_text_field(wp_unslash($_GET['q']??''));
    $dates=ccat_dates(0);
    ccat_filters('ccat-inbox',$dates,$q);
    $attention=sanitize_key($_GET['attention']??'all');
    [$threads,$next,$total,$page] = ccat_thread_page($bot,0,20,$q,$dates,$attention,$page,$test);
    $url = add_query_arg(['page'=>'ccat-inbox','view'=>$test?'test':'visitor','attention'=>$attention,'bot'=>$bot,'q'=>rawurlencode($q),'from'=>$dates['from']?$dates['from']->format('Y-m-d'):'','to'=>$dates['to']?$dates['to']->format('Y-m-d'):''],admin_url('admin.php'));
    ?>
    <div id="ccat-inbox" data-tests="<?php echo (int)$test; ?>">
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
    <?php ccat16_pager($url,$page,$total); ?>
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
                <?php $num=count(array_filter($turns,'ccat13_needs'));if($num): ?><strong class="c13-issue"><?php echo (int)$num; ?> <?php echo $num===1?'needs':'need'; ?> review</strong><?php endif; ?>
                <span class="ccat-count"><?php echo (int)$count; ?> <?php echo $count===1?'exchange':'exchanges'; ?></span>
                <small><?php echo esc_html($test?((json_decode($first->trace_data,true)['origin']??'Private test')):ccat_thread_summary($turns)); ?></small>
            </summary>
            <div class="ccat-thread">
            <div class="c13-actions" data-turn="<?php echo (int)$last->id; ?>"><button type="button" data-play="all">Replay conversation</button><span role="status"></span></div>
            <?php foreach ($turns as $turn): ?>
                <div class="ccat-pair">
                    <div class="ccat-bubble"><b>Visitor</b><time><?php echo esc_html(ccat_thread_time($turn->created,'M j · g:i a')); ?></time><p><?php echo esc_html($turn->question); ?></p></div>
                    <div class="ccat-bubble ccat-answer"><b>ChattyCat</b><?php
                    $trace=json_decode($turn->trace_data??'',true)?:[];
                    $mode=$trace['mode']??'';
                    if(!empty($turn->preview))echo ' <small class="cat-tag">Admin preview</small>';
                    if($mode==='Core security only')echo ' <small class="cat-tag">Core security only</small>';
                    if($mode==='AI-led')echo ' <small class="cat-tag">AI-led</small>';
                    ?><p><?php echo wp_kses(make_clickable(esc_html($turn->answer)),['a'=>['href'=>true,'rel'=>true]],['https','mailto','tel']); ?></p><?php
                    if(!empty($turn->preview) && !empty($trace['performance']) && current_user_can('manage_options')){
                        echo '<details><summary>Server timing</summary>';
                        echo '<small>'.esc_html(($trace['model']??'').' · '.(ccat211_efforts()[$trace['effort']??'']??'No answer generation')).'</small>';
                        foreach(ccat211_fields($trace['performance']) as $key=>$v)echo '<div>'.esc_html($key.' · '.$v).'</div>';
                        if(!empty($trace['documents']))echo '<div>Google Docs &amp; Sheets · '.esc_html($trace['documents']).'</div>';
                        echo '</details>';
                    }
                    if($test)ccat16_test_details($turn);ccat13_controls($turn); ?></div>
                </div>
            <?php endforeach; ?>
            <small>Session <?php echo esc_html($first->session); ?></small>
            </div>
        </details>
    <?php endforeach; ?>
    <?php if($total>20)ccat16_pager($url,$page,$total); ?>
    </div><?php ccat16_warning($test?'tests':'chats');ccat13_replay_panel(); ?></div>
    <?php
}
