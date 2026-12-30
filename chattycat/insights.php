<?php
defined('ABSPATH') || exit;
function ccat_activity(){global $wpdb;return $wpdb->prefix.'ccat_metrics';}
function ccat_clicks(){global $wpdb;return $wpdb->prefix.'ccat_clicks';}
add_action('init',function(){
    global $wpdb;
    if (get_option('ccat_metric_schema')==='4' && get_option('ccat_reason_schema')==='1' && get_option('ccat13_schema')==='1') return;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $activity=ccat_activity(); $clicks=ccat_clicks(); $charset=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $activity (
        turn_id bigint unsigned NOT NULL,
        gap varchar(20) NOT NULL DEFAULT '',
        preview tinyint NOT NULL DEFAULT 0,
        review tinyint NOT NULL DEFAULT 0,
        attention tinyint NOT NULL DEFAULT 0,
        trace_data text,
        reason varchar(24) NOT NULL DEFAULT '',
        dialogue varchar(16) NOT NULL DEFAULT '',
        guard_event varchar(20) NOT NULL DEFAULT '',
        KEY guard_recent (guard_event,turn_id),
        PRIMARY KEY  (turn_id)
    ) $charset;");
    dbDelta("CREATE TABLE $clicks (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        turn_id bigint unsigned NOT NULL,
        target varchar(512) NOT NULL,
        created datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY by_turn (turn_id),
        KEY by_time (created)
    ) $charset;");
    foreach ([$activity,$clicks] as $table) if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))!==$table) return;
    if ($wpdb->get_var("SHOW COLUMNS FROM $activity LIKE 'trace_data'") && $wpdb->get_var("SHOW COLUMNS FROM $activity LIKE 'attention'"))update_option('ccat13_schema','1',false);
    if ($wpdb->get_var("SHOW COLUMNS FROM $activity LIKE 'reason'")) update_option('ccat_reason_schema','1',false);
    if ($wpdb->get_var("SHOW COLUMNS FROM $activity LIKE 'review'") && $wpdb->get_var("SHOW COLUMNS FROM $activity LIKE 'guard_event'") && $wpdb->get_var("SHOW COLUMNS FROM $activity LIKE 'dialogue'")) update_option('ccat_metric_schema','4',false);
});
function ccat_click_tag($turn,$session) {
    return $turn.'.'.hash_hmac('sha256',$turn.'|'.$session,wp_salt('nonce'));
}
add_action('rest_api_init',function(){
    register_rest_route('chattycat/v1','/bots/(?P<bot>[1-9][0-9]*)/click',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>'ccat_record_click']);
});
function ccat_click_id($tag) {
    if (!is_string($tag) || !preg_match('/^([1-9][0-9]*)\.[a-f0-9]{64}$/D',$tag,$matches)) return 0;
    return (int)$matches[1];
}
function ccat_record_click($req) {
    global $wpdb;
    $bot=ccat_public_bot((int)$req['bot']);
    $data=$req->get_json_params();
    $session=$data['session']??''; $token=$data['tag']??''; $target=$data['target']??'';
    $turn=ccat_click_id($token);
    if (!$bot || !$turn || !is_string($token) || !is_string($session) || !is_string($target) || !wp_is_uuid($session,4) || strlen($target)>512 || !$target || !hash_equals(ccat_click_tag($turn,$session),$token)) return ccat_error('Invalid click.',400);
    $table=ccat_table(); $receipts=ccat_receipts(); $clicks=ccat_clicks();
    $row=$wpdb->get_row($wpdb->prepare("SELECT t.answer,r.action_name FROM $table t JOIN $receipts r ON r.turn_id=t.id WHERE t.id=%d AND t.session=%s AND t.bot=%d",$turn,$session,$bot->ID));
    if (!$row) return ccat_error('No matching reply.',404);
    $valid=$target==='quote' && $row->action_name==='quote';
    $actions=explode('+',$row->action_name);
    if (in_array('portal',$actions,true) && $target==='customer_portal') $valid=(bool)ccat281_portal($bot->ID);
    if ($row->action_name==='handoff' && $target==='contact_team') {
        $valid=isset(ccat_action_routes(ccat_site_config())['human']['contact_team']);
    }
    if (!$valid && ($choices=array_intersect($actions,['book','call','human']))) {
        $routes=ccat_action_routes(ccat_site_config());
        foreach($choices as $kind)if(isset($routes[$kind][$target])){$valid=true;break;}
    }
    if (preg_match('/^tel:\+1(\d{10})$/D',$target,$m)) $valid=str_contains(preg_replace('/\D/','',$row->answer),$m[1]);
    if(ccat280_url($target,false)===$target && in_array($target,explode("\n",$row->answer),true)
        && isset(ccat280_active($bot->ID)[$target])){
        $valid=true;
        $target=preg_split('/[?#]/',$target,2)[0];
    }
    if (ccat_valid_source($target,ccat_origin()) && str_contains($row->answer,$target)) {
        $valid=true;
        $target=explode('?',$target)[0];
    }
    if (!$valid) return ccat_error('Unknown destination.',400);
    if ((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $clicks WHERE turn_id=%d",$turn))>=30) return ccat_error('Limit reached.',429);
    $wpdb->insert($clicks,['turn_id'=>$turn,'target'=>$target,'created'=>gmdate('Y-m-d H:i:s')]);
    return ['ok'=>true];
}
function ccat_dates($days=30) {
    $now=new DateTimeImmutable('today',ccat_zone());
    $dates=[];
    foreach (['from','to'] as $k) {
        $x=sanitize_text_field(wp_unslash($_GET[$k]??''));
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$x,ccat_zone());
        $dates[$k]=$d && $d->format('Y-m-d')===$x?$d:($days?($k==='to'?$now:$now->modify('-'.($days-1).' days')):null);
    }
    return $dates;
}
function ccat_filters($page,$dates,$q=null,$scope='') {
    echo '<form method="get" class="cat-filters"><input name="page" type="hidden" value="'.esc_attr($page).'">';
    if($page==='ccat-inbox' && !empty($_GET['review_page']))echo '<input type="hidden" name="review_page" value="'.absint($_GET['review_page']).'">';
    if($page==='ccat-inbox' && ($_GET['view']??'')==='test')echo '<input type="hidden" name="view" value="test">';
    if($page==='ccat-inbox')ccat_select('attention','Review status',sanitize_key($_GET['attention']??'all'),['all'=>'All conversations','open'=>'Needs review','gaps'=>'Information gaps','resolved'=>'Reviewed','ignored'=>'Ignored','corrected'=>'Correction added']);
    if ($q!==null) ccat_input('q','Search messages and replies',$q,'search','placeholder="Any word or phrase"');
    foreach (['from'=>'From','to'=>'Through'] as $k=>$label) ccat_input($k,$label,$dates[$k]?$dates[$k]->format('Y-m-d'):'','date');
    if ($scope) ccat_select('scope','Include',$scope,['all'=>'All sessions','public'=>'Public only','preview'=>'Preview only']);
    echo '<button class="button button-primary">Apply filters</button><a href="'.esc_url(admin_url('admin.php?page='.$page.(($page==='ccat-inbox' && ($_GET['view']??'')==='test')?'&view=test':''))).'">Clear</a></form>';
}
function ccat_fix($q,$type) {
    if ($type==='price'||preg_match('/cost|price|fee|rate|fare/i',$q)) return 'Add a pricing FAQ with published rates or explain how to request an estimate.';
    if (preg_match('/available|reserve|booking|booked|reservation/i',$q)) return 'Explain the availability check and who confirms a reservation.';
    if (preg_match('/time|hours|open|closed|when/i',$q)) return 'Add current hours, exceptions and the local time zone to the approved page.';
    if (preg_match('/how many|capacity|seat|passenger|size/i',$q)) return 'Confirm capacity and any limits, then add them to the relevant service FAQ.';
    if (preg_match('/where|area|location|address/i',$q)) return 'List the specific locations or service boundaries on an approved page.';
    return 'Check the relevant page is selected and synced. Add a direct FAQ answer if the detail is missing.';
}
function ccat_summary($from,$to,$scope='all',$recipient='',$logs=false,$track_ids=false,$client=false) {
    global $wpdb;
    $table=ccat_table();$a=ccat_activity();$clicks=ccat_clicks();
    $zone=ccat_zone();
    $pending=[];$stats=['asked'=>0,'resolved'=>0,'escalated'=>0,'unresolved'=>0];
    $stats+=['chats'=>0,'messages'=>0,'daily'=>[],'clicks'=>[],'keywords'=>[],'gaps'=>[],'logs'=>[]];
    if ($client) $stats+=['topics'=>[],'needs'=>[],'followups'=>0,'flags'=>0,'open'=>0];
    $day=(new DateTimeImmutable('@'.$from))->setTimezone($zone)->setTime(0,0);
    while ($day->getTimestamp()<$to && count($stats['daily'])<367) {
        $stats['daily'][$day->format('Y-m-d')]=[];
        $day=$day->modify('+1 day');
    }
    $scopeSql=$scope==='public'?' AND m.preview=0':($scope==='preview'?' AND m.preview=1':'');
    if ($recipient!=='') {
        $ids=array_values(array_filter((array)$recipient));
        $scopeSql.=$ids?$wpdb->prepare(" AND t.recipient IN (".implode(',',array_fill(0,count($ids),'%s')).")",$ids):" AND 1=0";
    }
    $bounds=[gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)];
    $extra=($logs?',t.answer':'').(get_option('ccat_metric_schema')==='4'?',m.dialogue':",'' AS dialogue");
    if(get_option('ccat_reason_schema')==='1') $extra.=',m.reason';
    if(get_option('ccat13_schema')==='1')$extra.=',m.attention'.($logs && !$client?',m.trace_data,m.preview,m.guard_event':'');
    $stop=array_flip(explode(' ','the and how what why who are can you your have has had with for does did where from there that about them when could would this please want need any get into which will more some our they not was were per one now let yes like should tell know thank thanks help hello much also may just really very those these their yours his she him her its out but all then than been being through here other'));
    $sessions=[];$cursor=0;
    do {
        $rows=$wpdb->get_results($wpdb->prepare("SELECT t.id,t.bot,t.session,t.created,t.question,m.gap,m.review $extra FROM $table t LEFT JOIN $a m ON t.id=m.turn_id WHERE t.created >= %s AND t.created < %s AND t.id>%d $scopeSql ORDER BY t.id LIMIT 500",$bounds[0],$bounds[1],$cursor));
        if ($client && $wpdb->last_error) throw new RuntimeException('Chat totals could not be loaded.');
        if($logs && !$client)ccat285_load_controls($rows,false,true);
        foreach ($rows as $row) {
            // A conversation decision supersedes any old gap status. Keep every occurrence in totals.
            if($row->gap && !empty($row->attention))$row->review=match((int)$row->attention){1=>0,4=>2,default=>1};
            $cursor=(int)$row->id;
            $day=ccat_at(strtotime($row->created.' UTC'),'Y-m-d');
            $id=$row->bot.'|'.$row->session;
            $sessions[$id]=($sessions[$id]??0)+1;
            $stats['daily'][$day][$id]=true;
            $stats['messages']++;
            if ($client) {
                if ($sessions[$id]===2) $stats['followups']++;
                ccat_client_classify($stats,$row,$id);
                continue;
            }
            if ($row->dialogue==='ask') {
                if (empty($pending[$id])) $stats['asked']++;
                $pending[$id]=true;
            } else {
                if (isset($pending[$id]) && $row->dialogue==='answered' && !$row->gap) $stats['resolved']++;
                if ($row->dialogue==='escalated') $stats['escalated']++;
                unset($pending[$id]);
            }
            if ($row->gap) $stats['unresolved']++;
            $row->question=ccat_mask($row->question);
            if ($logs) {
                $row->answer=ccat_mask($row->answer,false);
                $stats['logs'][$id][]=$row;
            }
            $q=trim($row->question);
            if ($q===ccat_guard_rules()['marker']) continue;
            $clean=preg_replace('~https?://\S+|\S+@\S+~iu','',$q);
            preg_match_all('/\b\p{L}{3,30}\b/u',strtolower($clean),$tokens);
            foreach ($tokens[0] as $word) if (!isset($stop[$word])) $stats['keywords'][$word]=($stats['keywords'][$word]??0)+1;
            if ($row->gap) {
                $hash=strtolower(trim($q," ?!.\t\n"));
                $review=(int)$row->review;
                $hash=hash('sha256',$hash.'|'.$review);
                $stats['gaps'][$hash]??=['question'=>$q,'fix'=>ccat_fix($q,$row->gap),'n'=>0,'review'=>$review];
                $stats['gaps'][$hash]['n']++;
                $code=$row->reason??'';
                $stats['gaps'][$hash]['reasons'][$code]=1+($stats['gaps'][$hash]['reasons'][$code]??0);
                $stats['gaps'][$hash]['impact']=preg_match('/\b(book|pay|cancel|call|price|contact|reserve|appointment|hours|directions|availability|reservation)\w*/i',$q)?3:1;
                $stats['gaps'][$hash]['last']=$cursor;
                if ($track_ids) $stats['gaps'][$hash]['ids'][]=$cursor;
            }
        }
    } while (count($rows)===500);
    $stats['daily']=array_map('count',$stats['daily']); $stats['chats']=count($sessions);
    if ($client) {
        $stats['topics']=array_map('count',$stats['topics']);
        arsort($stats['topics']);
        arsort($stats['needs']);
        $stats['hits']=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $clicks k JOIN $table t ON t.id=k.turn_id LEFT JOIN $a m ON t.id=m.turn_id WHERE k.created >= %s AND k.created < %s $scopeSql",$bounds));
        if ($wpdb->last_error) throw new RuntimeException('Click totals could not be loaded.');
        return $stats;
    }
    $stats['keyword_total']=array_sum($stats['keywords']);
    arsort($stats['keywords']);$stats['keywords']=array_slice($stats['keywords'],0,15,true);
    uasort($stats['gaps'],function($a,$b){return $b['n']*$b['impact']<=>$a['n']*$a['impact'];});
    $links=$wpdb->get_results($wpdb->prepare("SELECT k.target,COUNT(*) AS hits FROM $clicks k JOIN $table t ON t.id=k.turn_id LEFT JOIN $a m ON t.id=m.turn_id WHERE k.created >= %s AND k.created < %s $scopeSql GROUP BY k.target ORDER BY hits DESC",$bounds));
    $names=['quote'=>'Request a Quote','book_online'=>'Book online','book_phone'=>'Booking phone','book_form'=>'Booking form','call_team'=>'Call team','contact_team'=>'Contact team','customer_portal'=>'Customer Portal'];
    foreach ($links as $l) if (!ccat_sensitive($l->target,false)) $stats['clicks'][$names[$l->target]??$l->target]=(int)$l->hits;
    return $stats;
}
function ccat_stat_labels($s) {
    return ['Unique chats'=>$s['chats'],'Replies'=>$s['messages'],'Information gaps'=>array_sum(array_column($s['gaps'],'n')),'Link clicks'=>array_sum($s['clicks'])];
}
function ccat_stats_page() {
    ccat_head('Stats','ccat-stats');
    $d=ccat_dates();$scope=in_array($_GET['scope']??'',['public','preview'],true)?$_GET['scope']:'all';
    ccat_client_panel($d);
    ccat_filters('ccat-stats',$d,null,$scope);
    if ($d['from']>$d['to'] || $d['from']->diff($d['to'])->days>365) {echo '<p>Choose an ordered range of up to 366 days.</p></div>';return;}
    $s=ccat_summary($d['from']->getTimestamp(),$d['to']->modify('+1 day')->getTimestamp(),$scope);
    echo '<p>'.esc_html(ccat_zone()->getName()).' · Each session counts once per day and once in the period total. Earlier chats without a preview label appear only in All sessions. Gap and click tracking begins with version 0.6.</p><div class="cat-kpis">';
    foreach (ccat_stat_labels($s) as $label=>$value) echo '<div class="cat-kpi">'.$label.'<b>'.number_format_i18n($value).'</b></div>';
    echo '</div><section class="cat-card"><h2>Unique chats by day</h2><div class="cat-chart" tabindex="0" role="list" aria-label="Daily unique conversations">';
    $max=max(1,max($s['daily']?:[0]));
    foreach ($s['daily'] as $day=>$n) printf('<div role="listitem" title="%s" aria-label="%s"><b>%d</b><i style="height:%dpx;opacity:%s"></i><small>%s</small></div>',esc_attr($day.' · '.$n),esc_attr($day.' · '.$n.' chats'),$n,round(138*$n/$max),$n?'1':'.2',esc_html(substr($day,5)));
    echo '</div></section>';
    echo '<section class="cat-card"><h2>Clarifications</h2><p>Since 1.1.0 · Consecutive questions count as one clarification. A resolution is an answer or route after clarification in this period. This measures bot behavior, not visitor satisfaction.</p><div class="cat-kpis">';
    foreach (['asked'=>'Clarifications','resolved'=>'Answered after asking','escalated'=>'Escalated','unresolved'=>'Unresolved questions'] as $key=>$label) echo '<div class="cat-kpi">'.$label.'<b>'.number_format_i18n($s[$key]).'</b></div>';
    echo '</div></section>';
    ccat285_gap_stats($s,$d,$scope);
    echo '<div class="cat-halves">';
    ccat_keywords_panel($s);
    echo '<section class="cat-card"><h2>Links clicked</h2><ul class="cat-list">';
    if (!$s['clicks']) echo '<li>No activity yet.</li>';
    foreach ($s['clicks'] as $label=>$n) echo '<li><span>'.esc_html($label).'</span><b>'.(int)$n.'</b></li>';
    echo '</ul></section></div></div>';
}
