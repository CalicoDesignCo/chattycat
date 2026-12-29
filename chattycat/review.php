<?php
defined('ABSPATH') || exit;

// History belongs in Stats. Decisions are made per reply in Conversations.
function ccat285_gap_stats($stats,$dates,$scope){
    $counts=[];
    foreach($stats['gaps'] as $group){
        $key=strtolower(trim($group['question']," ?!.\t\n"));
        $counts[$key]??=['label'=>$group['question'],'count'=>0];
        $counts[$key]['count']+=$group['n'];
    }
    $total=array_sum(array_column($counts,'count'));
    $rate=$stats['messages']?number_format_i18n(100*$total/$stats['messages'],1).'%':'—';
    $url=add_query_arg(['page'=>'ccat-inbox','attention'=>'gaps','scope'=>$scope,'from'=>$dates['from']->format('Y-m-d'),'to'=>$dates['to']->format('Y-m-d')],admin_url('admin.php')).'#ccat-log';
    echo '<section class="cat-card"><div class="cat-row"><h2>Information gaps</h2><a class="button" href="'.esc_url($url).'">View in Conversations</a></div>';
    if(!$stats['messages'])echo '<p>No replies in this period.</p>';
    else echo '<p><strong>'.esc_html($rate).'</strong> of replies had an information gap ('.number_format_i18n($total).' of '.number_format_i18n($stats['messages']).'). Totals include reviewed and ignored replies.</p>';
    $repeats=array_filter($counts,static fn($g)=>$g['count']>1);
    if($repeats){
        usort($repeats,static fn($a,$b)=>$b['count']<=>$a['count']);
        echo '<h3>Most repeated questions</h3><ul class="cat-list">';
        foreach(array_slice($repeats,0,10) as $g)echo '<li><span>'.esc_html($g['label']).'</span><b>'.number_format_i18n($g['count']).'×</b></li>';
        echo '</ul>';
    }elseif($total)echo '<p>No repeated questions in this period.</p>';
    echo '</section>';
}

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
