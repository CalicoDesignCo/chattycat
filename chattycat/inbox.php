<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function () {
    add_submenu_page('chattycat','Conversations','Conversations','manage_options','ccat-inbox','ccat_inbox_page');
});
// Page by the latest turn of each session. A long thread is never split
// into unrelated rows or returned again on the next page.
function ccat_thread_page($bot=0,$before=0,$limit=20,$q='',$dates=[],$attention='all',$page=0,$testing=false,$queue=false,$scope='all') {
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
    if(!$ready && ($queue || $attention==='gaps' || $scope!=='all'))return [[],0,0,1];
    if(!$testing && in_array($scope,['public','preview'],true)){
        $matches[]="id IN (SELECT turn_id FROM $metrics WHERE preview=".($scope==='preview'?1:0).")";
    }
    if($ready && in_array($attention,['open','resolved','ignored','corrected','gaps'],true)){
        // Older installs kept a separate completed/hidden bitmask for gap reviews.
        $state=$testing?'attention':"(CASE WHEN attention=0 AND gap<>'' AND review>0 THEN CASE WHEN review>=2 THEN 4 ELSE 2 END ELSE attention END)";
        $needs="$state=1 OR ($state=0 AND (guard_event='output' OR (gap<>'' AND guard_event='' AND reason NOT IN ('scope','protection','clarification'))))";
        $whereAttention=['gaps'=>"gap<>''",'resolved'=>"$state IN (2,3,4)",'ignored'=>"$state=4",'corrected'=>"$state=3"][$attention]??$needs;
        $matches[]=$testing?"($whereAttention)":"id IN (SELECT turn_id FROM $metrics WHERE $whereAttention)";
    }
    $cursor = $before ? $wpdb->prepare('HAVING MAX(id)<%d',$before) : '';
    if ($matches) $cursor.=($cursor?' AND ':' HAVING ').'MAX(CASE WHEN '.implode(' AND ',$matches).' THEN 1 ELSE 0 END)=1';
    $order=$queue && $matches?', MAX(CASE WHEN '.end($matches).' THEN id ELSE 0 END) AS latest_review':'';
    $sort=$order?'latest_review':'newest';
    $sql="SELECT bot,session,MAX(id) AS newest$order FROM $table $filter GROUP BY bot,session $cursor";
    $total=$page?(int)$wpdb->get_var("SELECT COUNT(*) FROM ($sql) AS filtered_threads"):0;
    $page=min(max(1,$page),max(1,(int)ceil($total/$limit)));
    $heads=$wpdb->get_results($sql." ORDER BY $sort DESC LIMIT ".(int)($limit+1).' OFFSET '.(int)(($page-1)*$limit));
    if (!$heads) return [[],0,$total,$page];
    $more = count($heads)>$limit;
    if ($more) array_pop($heads);
    $threads = $pairs = [];
    foreach ($heads as $head) {
        $pairs[] = $wpdb->prepare('(bot=%d AND session=%s AND id<=%d)',$head->bot,$head->session,$head->newest);
        $threads[$head->bot.'|'.$head->session] = [];
    }
    $fields=$ready?",m.attention,m.review,m.reason,m.gap,m.guard_event,m.trace_data,m.preview":"";
    $join=$ready?" LEFT JOIN $metrics m ON m.turn_id=$table.id":"";
    if($testing){$fields=',attention,reason,gap,guard_event,trace_data,preview';$join='';}
    $rows = $wpdb->get_results("SELECT id,bot,session,created,question,answer,mailed $fields FROM $table $join WHERE ".implode(' OR ',$pairs).' ORDER BY id');
    ccat285_load_controls($rows,$testing);
    foreach ($rows as $row) {
        if(!$testing)$row->attention=ccat285_attention($row);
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
// Resolve the exchange independently of inbox paging and queue position.
// This route is read-only and must never fall through to the private trial table.
function ccat_qa_thread($turn){
    global $wpdb;
    if(!current_user_can('manage_options') || !$turn || !ccat_bot_id() || get_option('ccat13_schema')!=='1')return [];
    $table=ccat_table();$metrics=ccat_activity();
    $rows=$wpdb->get_results($wpdb->prepare(
        "SELECT t.id,t.bot,t.session,t.created,t.question,t.answer,t.mailed,
                m.attention,m.review,m.reason,m.gap,m.guard_event,m.trace_data,m.preview
         FROM $table picked JOIN $table t ON t.bot=picked.bot AND t.session=picked.session
         JOIN $metrics m ON m.turn_id=t.id AND m.preview=0
         WHERE picked.id=%d AND picked.bot=%d ORDER BY t.id",$turn,ccat_bot_id()));
    if(!$rows || !in_array($turn,array_map('intval',array_column($rows,'id')),true))return [];
    ccat285_load_controls($rows);
    foreach($rows as $row){
        $row->attention=ccat285_attention($row);
        $row->question=ccat_mask($row->question);
        $row->answer=ccat_mask($row->answer,false);
    }
    return [$rows];
}
function ccat_inbox_page() {
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    $bot = absint($_GET['bot'] ?? 0);
    $direct=isset($_GET['ccat_reply']);
    $target=$direct?(int)filter_var($_GET['ccat_reply'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):0;
    $test=!$direct && ($_GET['view']??'')==='test';
    $page=max(1,absint($_GET['paged']??1));
    ccat_head('Conversations','ccat-inbox');
    echo '<nav class="cat-tabs"><a class="button '.(!$test?'button-primary':'').'" href="'.esc_url(admin_url('admin.php?page=ccat-inbox')).'">Conversations</a> <a class="button '.($test?'button-primary':'').'" href="'.esc_url(admin_url('admin.php?page=ccat-inbox&view=test')).'">Test</a></nav>';
    if($direct){
        $threads=ccat_qa_thread($target);$waiting=0;
    }else{
        if($test)echo '<p>Administrator-only tests. Excluded from visitor statistics, reports and email.</p>';
        $q=sanitize_text_field(wp_unslash($_GET['q']??''));
        $dates=ccat_dates(0);
        $attention=sanitize_key($_GET['attention']??'all');
        $scope=!$test && in_array($_GET['scope']??'',['public','preview'],true)?$_GET['scope']:'all';
        [$threads,$next,$total,$page] = ccat_thread_page($bot,0,20,$q,$dates,$attention,$page,$test,false,$scope);
        $reviewPage=max(1,absint($_GET['review_page']??1));
        [$review,, $waiting,$reviewPage]=ccat_thread_page($bot,0,5,'',[],'open',$reviewPage,$test,true);
        $url = add_query_arg(['page'=>'ccat-inbox','view'=>$test?'test':'visitor','attention'=>$attention,'scope'=>$scope,'bot'=>$bot,'q'=>rawurlencode($q),'from'=>$dates['from']?$dates['from']->format('Y-m-d'):'','to'=>$dates['to']?$dates['to']->format('Y-m-d'):''],admin_url('admin.php'));
    }
    ?>
    <div id="ccat-inbox" data-tests="<?php echo (int)$test; ?>">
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
    #ccat-inbox .ccat-section h2{font-size:19px;line-height:1.4;margin:0;display:flex;align-items:center;gap:10px;color:#18344d}
    #ccat-inbox .ccat-review{border:1px solid #e9d4ad;border-radius:14px;padding:18px 20px;background:#fffaf1;margin:18px 0 28px}
    #ccat-inbox .ccat-review.is-clear{background:#f3faf7;border-color:#cce5dc}
    #ccat-inbox .ccat-section{scroll-margin-top:55px}
    #ccat-inbox #ccat-linked-reply{background:#f2faf9;border-left:4px solid #00685f;padding:16px;scroll-margin-top:72px}
    #ccat-inbox #ccat-linked-reply:focus{outline:2px solid #00685f;outline-offset:2px}
    #ccat-inbox .ccat-section h2{margin-bottom:6px}
    #ccat-inbox .ccat-section .cat-filters{margin:14px 0}
    #ccat-inbox .ccat-review .ccat-needs{scroll-margin-top:60px}
    #ccat-inbox .ccat-review .ccat-needs:focus{outline:2px solid #b45309;outline-offset:3px}
    #ccat-inbox .ccat-jump{font-size:12px;margin-right:8px}
    #ccat-inbox .ccat-review .ccat-reason{white-space:nowrap}
    @media(max-width:1000px){#ccat-inbox .ccat-review summary{flex-wrap:wrap;gap:8px}#ccat-inbox .ccat-review .ccat-subject{flex-basis:100%}}
    #ccat-inbox .ccat-section header{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
    #ccat-inbox .ccat-review p{margin:7px 0}
    #ccat-inbox .ccat-reason{font-size:12px;border-radius:6px;font-weight:600;background:#ffedcc;color:#834500;padding:4px 9px}
    #ccat-inbox .ccat-needs{border-left:3px solid #c8780b;padding-left:12px}
    #ccat-inbox .ccat-presented{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:9px 0;font-size:12px;color:#40576a}
    #ccat-inbox .ccat-presented span{max-width:100%;background:white;color:#154b70;border:1px solid #a9c9df;padding:4px 9px;border-radius:7px;font-weight:600}
    #ccat-inbox .ccat-presented .clicked{background:#e9f8ef;color:#105636;border-color:#9fcfb7}
    #ccat-inbox .ccat-review .cc16-pages{margin:12px 0 0}
    @media(max-width:640px){#ccat-inbox .ccat-review{padding:12px}#ccat-inbox .ccat-bubble{max-width:95%}}
    </style>
    <?php $pages=($waiting || $threads)?ccat284_sources():[];ccat284_picker($pages);
    if($direct){
        echo '<section class="ccat-section"><header><h2>Review a reply</h2><a href="'.esc_url(admin_url('admin.php?page=ccat-inbox')).'">All conversations</a></header>';
        if($threads)ccat284_threads($threads,false,false,$pages,$target);
        else echo '<p role="status">This reply is no longer available. It may have been removed under your conversation retention settings.</p>';
        echo '</section></div></div>';
        return;
    }
    ?>
    <section class="ccat-section ccat-review<?php if(!$waiting)echo ' is-clear'; ?>" id="ccat-review" aria-labelledby="ccat-review-title">
        <header><h2 id="ccat-review-title">Needs review <span class="ccat-count"><?php echo (int)$waiting; ?></span></h2><a href="#ccat-log">Skip to full log ↓</a></header>
        <?php if($waiting): ?>
        <p>Flagged replies, unanswered questions and withheld answers across all dates. Open a thread to review the highlighted exchanges. Ignore a reply, suggest an instruction or edit its safe response. Once all are reviewed, the conversation stays in the full log below.</p>
        <?php ccat284_threads($review,$test,true,$pages);
        if($waiting>5): ccat16_pager(add_query_arg('paged',$page,$url).'#ccat-review',$reviewPage,$waiting,5,'review_page'); endif;
        ?>
        <?php else: ?><p>All caught up. No conversations need review.</p><?php endif; ?>
    </section>
    <section class="ccat-section" id="ccat-log" aria-labelledby="ccat-log-title">
    <header><h2 id="ccat-log-title">Full conversation log</h2></header>
    <?php ccat_filters('ccat-inbox',$dates,$q,$test?'':$scope); ?>
    <p>Filters apply to this log only. Times are shown in <?php echo esc_html(ccat_zone()->getName()); ?>. “Shown” means the widget displayed the control. “Clicked” means a click was recorded. Earlier conversations may only have the action type.</p>
    <?php
    $url=add_query_arg('review_page',$reviewPage,$url).'#ccat-log';
    ccat16_pager($url,$page,$total);
    if(!$threads)echo '<p>No conversations found.</p>';
    ccat284_threads($threads,$test,false,$pages);
    if($total>20)ccat16_pager($url,$page,$total);
    ?>
    </section></div><?php ccat16_warning($test?'tests':'chats'); ?></div>
    <?php
}
function ccat284_reason($turn){
    if((int)($turn->attention??0)===1)return 'Flagged';
    if(($turn->guard_event??'')==='output')return 'Reply withheld';
    return match($turn->reason??''){
        'time','limit','provider','length','refusal','content_filter'=>'Incomplete reply',
        'contact'=>'Missing contact route',
        default=>'Information gap',
    };
}
function ccat284_threads($threads,$test,$queue,$pages,$target=0){
    ?>
    <?php foreach ($threads as $turns):
        $first = $turns[0];
        $last = end($turns);
        $count = count($turns);
        $open=array_values(array_filter($turns,'ccat13_needs'));
        $focus=$queue && $open?end($open):$first;
        ?>
        <details<?php if($target)echo ' open'; ?>>
            <summary>
                <span class="ccat-subject"><strong><?php echo esc_html($focus->question); ?></strong>
                <small><?php echo esc_html(get_the_title($first->bot).' · '.ccat_thread_time($queue?$focus->created:$last->created)); ?></small></span>
                <?php $num=count($open);if($queue): ?><span class="ccat-reason"><?php echo esc_html(ccat284_reason($focus)); ?></span><?php endif;if($num): ?><strong class="c13-issue"><?php echo (int)$num; ?> <?php echo $num===1?'needs':'need'; ?> review</strong><?php endif; ?>
                <span class="ccat-count"><?php echo (int)$count; ?> <?php echo $count===1?'exchange':'exchanges'; ?></span>
                <small><?php echo esc_html($test?((json_decode($first->trace_data,true)['origin']??'Private test')):ccat_thread_summary($turns)); ?></small>
            </summary>
            <div class="ccat-thread">
            <?php if($queue && $open && $focus!==$first): ?><a class="ccat-jump" href="#ccat-issue-<?php echo (int)$focus->id; ?>">Jump to latest issue</a><?php endif; ?>
            <?php foreach ($turns as $turn): $selected=$target && (int)$turn->id===$target; ?>
                <div class="ccat-pair<?php if(ccat13_needs($turn))echo ' ccat-needs'; ?>"<?php if($selected)echo ' id="ccat-linked-reply" tabindex="-1"';elseif($queue && $turn===$focus)echo ' id="ccat-issue-'.(int)$turn->id.'" tabindex="-1"'; ?>>
                    <div class="ccat-bubble"><b>Visitor</b><time><?php echo esc_html(ccat_thread_time($turn->created,'M j · g:i a')); ?></time><p><?php echo esc_html($turn->question); ?></p></div>
                    <div class="ccat-bubble ccat-answer"><b>ChattyCat</b><?php
                    $trace=json_decode($turn->trace_data??'',true)?:[];
                    $mode=$trace['mode']??'';
                    if(!empty($turn->gap))echo ' <small class="cat-tag">Information gap</small>';
                    if(isset($trace['output_reason']) && current_user_can('manage_options'))echo '<small class="cat-tag">'.esc_html('Reply withheld · '.ccat283_reason($trace['output_reason'])).'</small> ';
                    if(!empty($turn->preview))echo ' <small class="cat-tag">Admin preview</small>';
                    if($mode==='Core security only')echo ' <small class="cat-tag">Core security only</small>';
                    if($mode==='AI-led')echo ' <small class="cat-tag">AI-led</small>';
                    ?><p><?php echo wp_kses(make_clickable(esc_html($turn->answer)),['a'=>['href'=>true,'rel'=>true]],['https','mailto','tel']); ?></p><?php
                    ccat284_controls($turn,$trace,$test);
                    if(!empty($turn->preview) && !empty($trace['performance']) && current_user_can('manage_options')){
                        echo '<details><summary>Server timing</summary>';
                        echo '<small>'.esc_html(($trace['model']??'').' · '.(ccat211_efforts()[$trace['effort']??'']??'No answer generation')).'</small>';
                        foreach(ccat211_fields($trace['performance']) as $key=>$v)echo '<div>'.esc_html($key.' · '.$v).'</div>';
                        if(!empty($trace['documents']))echo '<div>Google Docs &amp; Sheets · '.esc_html($trace['documents']).'</div>';
                        echo '</details>';
                    }
                    if($test)ccat16_test_details($turn);
                    if(!$target)$suggestion=ccat13_controls($turn); ?></div>
                    <?php if($selected):
                        if((int)$turn->attention===3)echo '<p role="status">Correction added for this reply. <a href="'.esc_url(admin_url('admin.php?page=ccat-corrections')).'">Manage Custom Corrections</a></p>';
                        elseif(ccat_qa_correctable($turn) && ($profile=ccat290_profile_for($turn)))ccat290_form($profile,$turn->id,'',$turn);
                        elseif(ccat_qa_correctable($turn))ccat284_form(ccat284_suggest($turn,$pages),$turn->id,'',$turn);
                        else echo '<p>This exchange is protected and cannot be used to create an instruction.</p>';
                    elseif(!$target && ccat13_needs($turn)):
                        if($profile=ccat290_profile_for($turn))ccat290_form($profile,$turn->id,$suggestion);
                        else ccat284_form(ccat284_suggest($turn,$pages),$turn->id,$suggestion);
                    endif; ?>
                </div>
            <?php endforeach; ?>
            <small>Session <?php echo esc_html($first->session); ?></small>
            </div>
        </details>
    <?php endforeach; ?>
    <?php
}

// Preserve the labels offered with this reply, never reconstruct an old link
// from today's site settings. No clickable destinations are stored in this list.
function ccat284_options($reply,$config){
    $items=[];$words=ccat_words($config);$used=[];
    $add=static function($id,$label,$target='')use(&$items){
        if(!is_string($label) || ccat_sensitive($label,false) || count($items)>=24)return;
        $label=wp_html_excerpt(sanitize_text_field($label),150,'…');
        if($label==='')return;
        $items[$id]=['label'=>$label];
        if($target!=='')$items[$id]['click']=hash('sha256',$target);
    };
    $routes=null;
    foreach(explode('+',$reply['action']??'') as $kind){
        if($kind==='quote' || $kind==='handoff'){
            $add($kind==='quote'?'quote':'contact_team',$words[$kind==='quote'?'quote':'human']);
            continue;
        }
        if($kind==='portal')$group=$reply['portal']??[];
        elseif(in_array($kind,['book','call','human'],true)){
            $routes??=ccat_action_routes($config);
            $group=$routes[$kind]??[];
        }else continue;
        foreach($group as $id=>$r){
            $href=$r['href']??'';
            if($href!=='' && isset($used[$href]))continue;
            $used[$href]=true;
            $label=$kind==='portal'?$r['label']:($words[$r['label']]??'');
            if(!empty($r['number']))$label.=' · '.$r['number'];
            $add($id,$label);
        }
    }
    foreach(array_keys($reply['titles']??[]) as $i=>$url){
        $add('link'.$i,$reply['titles'][$url],preg_split('/[?#]/',$url,2)[0]);
    }
    foreach(array_slice($reply['choices']??[],0,5) as $i=>$label)$add('choice'.$i,$label);
    // Match phone links that the widget builds from approved plain text.
    $body=preg_replace('~https://[^\s]+~i','',$reply['answer']??'');
    preg_match_all('~(?<![\w$€£#.+-])(?:\+\d(?:[ ().-]*\d){6,14}|(?:1[ .-]?)?(?:\(\d{3}\)|\d{3})[ .-]?\d{3}[ .-]?\d{4}|\d{3}[ .-]\d{4})(?!\w)~u',$body,$matches,PREG_OFFSET_CAPTURE);
    $phones=[];
    foreach($matches[0] as [$number,$offset]){
        $href=ccat_dial($number);
        if(!$href || isset($used[$href]) || isset($phones[$href]))continue;
        $before=substr($body,0,$offset);
        if(preg_match('~[$€£#]\s*$~u',$before))continue;
        if(strlen(preg_replace('/\D/','',$number))===7 && !preg_match('~\b(?:call|phone|telephone|tel)(?: us| the team)?(?: at)?\s*[:·]?\s*$~iu',$before))continue;
        $add('dial'.count($phones),$words['phone_button'].' · '.$number,$href);
        $phones[$href]=true;
    }
    return $items;
}

// A receipt is evidence of rendering, not a new click. Accept only the keys
// already offered on that turn, once. No browser-supplied labels, URLs or text.
function ccat284_record_shown($bot,$turn,$session,$keys,$test=false){
    global $wpdb;
    if(!$bot || !$turn || !is_array($keys) || count($keys)>24)return false;
    $table=$test?ccat16_trials():ccat_activity();
    $pk=$test?'id':'turn_id';
    $from=$test?"$table t":ccat_table()." t INNER JOIN $table m ON m.turn_id=t.id";
    $raw=$wpdb->get_var($wpdb->prepare("SELECT trace_data FROM $from WHERE t.id=%d AND t.bot=%d AND t.session=%s",$turn,$bot,$session));
    $trace=json_decode($raw??'',true);
    if(empty($trace['offered_controls']) || isset($trace['rendered_controls']))return false;
    $shown=[];
    foreach($keys as $key){
        if(!is_string($key) || !isset($trace['offered_controls'][$key]))return false;
        $shown[$key]=true;
    }
    $trace['rendered_controls']=array_keys($shown);
    return $wpdb->update($table,['trace_data'=>wp_json_encode($trace)],[$pk=>$turn,'trace_data'=>$raw])===1;
}
add_action('rest_api_init',function(){
    register_rest_route('chattycat/v1','/bots/(?P<bot>[1-9][0-9]*)/shown',[
        'methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($req){
            $data=$req->get_json_params();
            $session=$data['session']??'';$tag=$data['tag']??'';
            $turn=ccat_click_id($tag);
            if(!$turn || !is_string($session) || !wp_is_uuid($session,4) ||
                !hash_equals(ccat_click_tag($turn,$session),$tag) || !ccat_public_bot((int)$req['bot']))return ccat_error('Invalid receipt.',400);
            return ['ok'=>ccat284_record_shown((int)$req['bot'],$turn,$session,$data['keys']??null)];
        }
    ]);
});
add_action('wp_ajax_ccat284_shown',function(){
    ccat_verify_admin();nocache_headers();
    $grant=ccat13_grant();$data=json_decode(wp_unslash($_POST['payload']??''),true);
    if(!$grant || !is_array($data) || $grant['id']!==($data['id']??'') || !is_int($data['turn']??null))wp_send_json_error('Invalid preview.',403);
    $group=ccat284_test_group($grant['id'],'Website preview');
    wp_send_json_success(ccat284_record_shown(ccat_bot_id(),$data['turn'],$group,$data['keys']??null,true));
});

function ccat285_load_controls($rows,$testing=false,$mail=false){
    // Load historic action names and clicks in batches, with no test/visitor ID mixing.
    global $wpdb;
    $ready=get_option('ccat13_schema')==='1';
    $actions=$clicks=[];
    if($testing || !$rows)return;
    foreach(array_chunk($rows,500) as $batch){
        $ids=implode(',',array_map('intval',array_column($batch,'id')));
        if(get_option('ccat_receipt_schema')==='1'){
            foreach($wpdb->get_results("SELECT turn_id,action_name FROM ".ccat_receipts()." WHERE turn_id IN ($ids) AND action_name<>''") as $r)$actions[$r->turn_id]=$r->action_name;
        }
        if($ready){
            foreach($wpdb->get_results("SELECT turn_id,target FROM ".ccat_clicks()." WHERE turn_id IN ($ids)") as $r)$clicks[$r->turn_id][$r->target]=true;
        }
    }
    foreach ($rows as $row) {
        $row->action_name=$actions[$row->id]??'';
        $row->clicked=$clicks[$row->id]??[];
        if($mail){
            $trace=json_decode($row->trace_data??'',true)?:[];
            $row->qa_controls=ccat285_control_groups($row,$trace,false);
            unset($row->trace_data,$row->clicked,$row->action_name);
        }
    }
}

function ccat285_control_groups($turn,$trace,$test){
    $offered=is_array($trace['offered_controls']??null)?$trace['offered_controls']:[];
    $rendered=$trace['rendered_controls']??null;
    $clicks=$turn->clicked??[];
    $hits=[];
    foreach($clicks as $value=>$_)$hits[hash('sha256',$value)]=$value;
    $groups=[];
    foreach($offered as $key=>$item){
        if(!is_string($key) || !is_string($item['label']??null) || !is_string($item['click']??''))continue;
        $hit=isset($clicks[$key])?$key:($hits[$item['click']??'']??'');
        if($hit!=='' && isset($clicks[$hit])){
            $groups['Clicked'][]=$item['label'];
            unset($clicks[$hit]);
        }elseif(is_array($rendered) && in_array($key,$rendered,true)){
            $group=str_starts_with($key,'link')?'Links shown':(str_starts_with($key,'choice')?'Suggestions shown':'Buttons shown');
            $groups[$group][]=$item['label'];
        }elseif($rendered===null)$groups['Offered · display unconfirmed'][]=$item['label'];
        else $groups['Not displayed'][]=$item['label'];
    }
    $legacy=['portal'=>'Customer Portal','call'=>'Call','book'=>'Booking','human'=>'Contact team','handoff'=>'Message a human','quote'=>'Request a Quote'];
    $known=['customer_portal'=>'Customer Portal','call_team'=>'Call','book_online'=>'Book online','book_phone'=>'Call to book','contact_team'=>'Contact team','book_form'=>'Booking form','quote'=>'Request a Quote'];
    if(!$offered && !$test){
        foreach(explode('+',$turn->action_name??'') as $name)if(isset($legacy[$name]))$groups['Action recorded · display unconfirmed'][]=$legacy[$name];
    }
    foreach($clicks as $key=>$_)$groups['Clicked'][]=$known[$key]??(str_starts_with($key,'tel:')?'Phone':'Website link');
    return array_map('array_unique',$groups);
}

function ccat284_controls($turn,$trace,$test){
    foreach(ccat285_control_groups($turn,$trace,$test) as $title=>$labels){
        echo '<div class="ccat-presented"><b>'.esc_html($title).'</b>';
        foreach($labels as $label)echo '<span'.($title==='Clicked'?' class="clicked"':'').'>'.esc_html($label).'</span>';
        echo '</div>';
    }
}
