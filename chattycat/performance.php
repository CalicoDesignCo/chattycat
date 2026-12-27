<?php
defined('ABSPATH') || exit;

// Only send the common Chat Completions effort levels supported by these models.
// Unrecognized IDs and older installations continue to omit the optional parameter.
const CCAT211_MODEL_PATTERN='^gpt-(?:5\.4-(?:mini|nano)|5\.6-(?:terra|luna)|6-luna|6\.1-terra)(?:-[0-9]{4}-[0-9]{2}-[0-9]{2})?$';
function ccat211_efforts(){
    return ['default'=>'Model default','none'=>'None','low'=>'Low','medium'=>'Medium','high'=>'High'];
}
function ccat211_effort($config){
    $v=$config['reasoning_effort']??'default';
    return is_string($v) && isset(ccat211_efforts()[$v]) && preg_match('~'.CCAT211_MODEL_PATTERN.'~D',$config['model']??'') ? $v : 'default';
}
function ccat211_add($key,$seconds){
    if(!isset($GLOBALS['ccat_trace110']['perf']))return;
    $p=&$GLOBALS['ccat_trace110']['perf'];
    $p[$key]=($p[$key]??0)+max(0,$seconds*1000);
}
// The PHP clock cannot see time queued at a proxy or waiting for a worker.
// Never turn on SQL logging. Only read numeric durations if the site already collected them.
function ccat211_server($entry,$queries,$started){
    global $wpdb;
    $t=$GLOBALS['ccat_trace110'];
    $now=microtime(true);
    $p=$t['perf'];
    $p['handler']=($now-$entry)*1000;
    $p['validation']=($started-$entry)*1000;
    $request=$_SERVER['REQUEST_TIME_FLOAT']??null;
    if(is_numeric($request) && $request>0 && $request<=$entry && !(defined('WP_CLI') && WP_CLI)){
        $p['startup']=($entry-$request)*1000;
    }
    $p['queries']=max(0,(int)$wpdb->num_queries-$queries);
    $p['before_queries']=$queries;
    if(defined('SAVEQUERIES') && SAVEQUERIES && isset($wpdb->queries) && is_array($wpdb->queries) && count($wpdb->queries)===(int)$wpdb->num_queries){
        $p['sql']=0;
        for($i=$queries;$i<$wpdb->num_queries;$i++)$p['sql']+=1000*(float)($wpdb->queries[$i][1]??0);
    }
    $p['calls']=(int)$t['calls'];
    return array_map(static fn($n)=>max(0,(int)round($n)),$p);
}
function ccat211_fields($p){
    $ms=static fn($key)=>isset($p[$key])?(int)$p[$key].' ms':'Unavailable';
    return [
        'PHP start to chat handler'=>$ms('startup'),
        'Chat handler to snapshot'=>$ms('handler'),
        'Request validation'=>$ms('validation'),
        'Knowledge lookup'=>$ms('lookup'),
        'OpenAI round trips'=>$ms('api').' · '.(int)$p['calls'].((int)$p['calls']===1?' request':' requests'),
        'Save conversation row'=>$ms('save'),
        'Prepare saved trace'=>$ms('trace'),
        'Database queries'=>(int)$p['before_queries'].' before handler · '.(int)$p['queries'].' in handler',
        'SQL time within handler'=>isset($p['sql'])?$ms('sql').' · overlaps phases':'Unavailable · query logging is off or incomplete'
    ];
}
function ccat211_panel(){
    global $wpdb;
    if(!current_user_can('manage_options') || get_option('ccat13_schema')!=='1')return;
    $rows=$wpdb->get_col('SELECT trace_data FROM '.ccat_activity().' WHERE preview=1 ORDER BY turn_id DESC LIMIT 50');
    $samples=[];
    foreach($rows as $raw){
        $row=json_decode((string)$raw,true);
        if(isset($row['performance']['handler']))$samples[]=$row['performance'];
    }
    echo '<section class="cat-card"><h2>Private preview timing <small>Median · '.count($samples).' measured replies in the last 50 previews</small></h2>';
    if($samples){
        echo '<div class="cat-grid">';
        foreach(['startup'=>'PHP start to chat handler','handler'=>'Chat handler to snapshot','lookup'=>'Knowledge lookup','api'=>'OpenAI round trips','save'=>'Save conversation row','trace'=>'Prepare saved trace','queries'=>'Queries in handler','sql'=>'SQL time within handler'] as $key=>$title){
            $values=array_column($samples,$key);
            if(!$values)continue;
            sort($values,SORT_NUMERIC);
            $n=count($values);
            $median=((int)$values[intdiv($n,2)]+(int)$values[intdiv($n-1,2)])/2;
            echo '<div><small>'.esc_html($title).'</small><br><strong>'.esc_html(number_format_i18n($median,$median==floor($median)?0:1).($key==='queries'?'':' ms')).'</strong></div>';
        }
        echo '</div>';
    }
    echo '<p>Open the website as an administrator and ask a question in private preview. Expand Answer diagnostics for browser, server and model timings. Browser measurements stay in that tab. Saved server timings follow conversation retention.</p>';
    echo '<p>Handler time includes validation, lookup, model calls and saving the conversation through the diagnostic snapshot. SQL overlaps these phases and appears only if the server already measures it. The browser wait can also include network, server queue and response delivery. Local replies include zero model time. Earlier versions and protected turns without a trace are excluded.</p></section>';
}
