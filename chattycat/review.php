<?php
defined('ABSPATH') || exit;

// The two flags belong to the actual unanswered turns. New occurrences always start open.
function ccat_review_group($state) {
    return $state & 2 ? 'hidden' : ($state & 1 ? 'complete' : 'open');
}
function ccat_gap_panel($gaps,$dates,$scope,$view='open') {
    $groups=['open'=>[],'complete'=>[],'hidden'=>[]];
    foreach ($gaps as $hash=>$gap) $groups[ccat_review_group($gap['review'])][$hash]=$gap;
    ?>
    <section id="cat-review" class="cat-card" data-from="<?php echo esc_attr($dates['from']->format('Y-m-d')); ?>" data-to="<?php echo esc_attr($dates['to']->format('Y-m-d')); ?>" data-scope="<?php echo esc_attr($scope); ?>">
        <div class="cat-row"><h2>Information gaps</h2><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ccat-knowledge')); ?>">Edit knowledge base</a></div>
        <p>Review questions in the current filters. Completed and hidden items leave the list of suggested fixes. A new unanswered occurrence reopens the question. Historical totals stay the same.</p>
        <div class="cat-tabs" role="group" aria-label="Gap status">
        <?php foreach (['open'=>'Open','complete'=>'Completed','hidden'=>'Hidden'] as $name=>$label): ?>
            <button type="button" data-gap-view="<?php echo $name; ?>" aria-pressed="<?php echo $name===$view?'true':'false'; ?>"><?php echo $label.' · '.count($groups[$name]); ?></button>
        <?php endforeach; ?></div>
        <div role="status" id="cat-review-status" tabindex="-1"></div>
        <?php foreach ($groups as $name=>$items): ?>
            <div class="cat-gap-list" data-gap-group="<?php echo $name; ?>" <?php echo $view===$name?'':'hidden'; ?>>
            <?php if (!$items) echo '<p>No '.($name==='complete'?'completed':$name).' questions in this view.</p>'; ?>
            <?php foreach ($items as $hash=>$g): ?>
                <div class="cat-gap" data-gap="<?php echo esc_attr($hash); ?>" data-last="<?php echo (int)$g['last']; ?>">
                    <strong><?php echo esc_html($g['question']); ?></strong> · <?php echo (int)$g['n']; ?>
                    <?php if(($g['impact']??0)===3) echo '<b class="cc12-note">High impact</b>'; ?>
                    <?php foreach(($g['reasons']??[''=>1]) as $code=>$count) {
                        $item=ccat12_remedy($code,$g['fix']);
                        echo '<p>'.(int)$count.' × '.esc_html($item[0]).' · <a href="'.esc_url(admin_url('admin.php?page='.$item[1])).'">'.esc_html($item[2]).'</a></p>';
                    } ?>
                    <div class="cat-row"><div class="cat-gap-actions">
                    <label><input type="checkbox" data-review="complete" <?php checked($g['review']&1,1); ?>> Complete</label>
                    <button class="button" type="button" data-review="hide"><?php echo ($g['review']&2)?'Restore':'Hide'; ?></button> <button type="button" class="button-link-delete" data-review="delete">Delete</button></div>
                    <a href="<?php echo esc_url(add_query_arg(['page'=>'ccat-inbox','q'=>rawurlencode($g['question'])],admin_url('admin.php'))); ?>">Find conversations</a></div>
                </div>
            <?php endforeach; ?></div>
        <?php endforeach; ?>
    </section>
    <?php
}
function ccat_set_gap($data) {
    global $wpdb;
    $scope=$data['scope']??'';
    $op=$data['op']??'';
    if (!in_array($scope,['public','preview','all'],true) || !in_array($op,['complete','hide','delete'],true)) return new WP_Error('review','Invalid operation.');
    foreach (['from','to'] as $k) {
        $value=sanitize_text_field($data[$k]??'');
        $d[$k]=DateTimeImmutable::createFromFormat('!Y-m-d',$value,ccat_zone());
        if (!$d[$k] || $d[$k]->format('Y-m-d')!==$value) return new WP_Error('date','Choose valid dates.');
    }
    if ($d['from']>$d['to'] || $d['from']->diff($d['to'])->days>365) return new WP_Error('range','Check the date range.');
    $start=$d['from']->getTimestamp(); $end=$d['to']->modify('+1 day')->getTimestamp();
    $stats=ccat_summary($start,$end,$scope,'',false,true);
    $group=$stats['gaps'][sanitize_key($data['hash']??'')]??null;
    if (!$group || $group['last']!==(int)($data['last']??0)) return new WP_Error('stale','This group changed. Reload Information Gaps before reviewing it.');
    $old=$group['review']; $new=$old ^ ($op==='complete'?1:2);
    $ids=implode(',',array_map('intval',$group['ids']));
    if($op==='delete'){
        if(($data['confirm']??'')!=='1')return new WP_Error('confirm','Confirm deletion first.');
        $updated=$wpdb->query($wpdb->prepare('UPDATE '.ccat_activity()." SET gap='',review=0 WHERE review=%d AND turn_id IN ($ids)",$old));
    }else $updated=$wpdb->query($wpdb->prepare('UPDATE '.ccat_activity()." SET review=%d WHERE review=%d AND turn_id IN ($ids)",$new,$old));
    if ($updated!==count($group['ids'])) return new WP_Error('conflict','Reload Information Gaps to see the latest changes.');
    $fresh=ccat_summary($start,$end,$scope);
    ob_start();
    ccat_gap_panel($fresh['gaps'],$d,$scope,ccat_review_group($old));
    return ['html'=>ob_get_clean(),'message'=>$op==='delete'?'Gap deleted.':($op==='hide'?($new&2?'Question hidden.':'Question restored.'):($new&1?'Marked complete.':'Question reopened.'))];
}
add_action('wp_ajax_ccat_review_gap',function(){
    ccat_verify_admin();
    $result=ccat_set_gap(wp_unslash($_POST));
    if (is_wp_error($result)) wp_send_json_error($result->get_error_message());
    wp_send_json_success($result);
});

function ccat_keywords_panel($s) {
    echo '<section class="cat-card"><h2>Top keywords</h2>';
    $total=$s['keyword_total'];
    if (!$total) {echo '<p>No keywords in this period.</p></section>'; return;}
    $colors=['#0c796a','#4865ba','#d98226','#a44370','#4baabb','#8160ad','#a3b4be'];
    $slices=array_slice($s['keywords'],0,6,true);
    $other=$total-array_sum($slices);
    if ($other) $slices['All other words']=$other;
    $running=0; $legend=''; $stops=[]; $i=0;
    foreach ($slices as $word=>$n) {
        $color=$colors[$i++];
        $start=$running;
        $running+=100*$n/$total;
        $stops[]=sprintf('%s %.5F%% %.5F%%',$color,$start,$running);
        $percent=100*$n/$total;
        $legend.='<li><i aria-hidden="true" style="background:'.$color.'"></i><span>'.esc_html($word).'</span><b>'.(int)$n.'</b><small>'.($percent<0.1?'&lt;0.1':number_format_i18n($percent,1)).'%</small></li>';
    }
    echo '<p>Share of '.number_format_i18n($total).' keyword mentions in visitor questions.</p><div class="cat-keywords"><div aria-hidden="true" class="cat-pie" style="background:conic-gradient('.esc_attr(implode(',',$stops)).')"></div><ul aria-label="Keyword counts and percentages">'.$legend.'</ul></div>';
    if ($other) {
        echo '<details><summary>See top '.count($s['keywords']).' keywords</summary><ul class="cat-list">';
        foreach ($s['keywords'] as $word=>$n) echo '<li>'.esc_html($word).'<b>'.(int)$n.'</b></li>';
        echo '</ul></details>';
    }
    echo '</section>';
}
