<?php
defined('ABSPATH') || exit;

function ccat18_valid_key($key) {
    return is_string($key) && preg_match('/^[a-zA-Z0-9_.:-]{1,120}$/D',$key)
        && !preg_match('/(?:password|secret|nonce|session|token|api.?key|credential|^_ccat_|^_wp_)/i',$key);
}
function ccat18_suggestions($type,$items) {
    $fields=[];
    if(function_exists('jet_engine')){
        $engine=jet_engine();
        if(isset($engine->meta_boxes) && is_callable([$engine->meta_boxes,'get_fields_for_context'])){
            try{$defs=(array)$engine->meta_boxes->get_fields_for_context('post_type',$type);}
            catch(Throwable $e){$defs=[];} // Fall back to published samples on other JetEngine versions.
            $visit=static function($rows,$depth=0)use(&$visit,&$fields){
                if($depth>5)return;
                foreach($rows as $k=>$v){
                    if(!is_array($v))continue;
                    if(!isset($v['type'])){$visit($v,$depth+1);continue;}
                    $name=$v['name']??$v['id']??$k;
                    if(ccat18_valid_key($name) && preg_match('/date|time|number|text|hidden/',$v['type']))$fields[$name]=true;
                }
            };
            $visit($defs);
        }
    }
    foreach(array_slice(array_keys($items),0,12) as $pid)
        foreach(get_post_custom_keys($pid)?:[] as $k)if(ccat18_valid_key($k) && preg_match('/date|time|starts?|ends?|clock|when|recurr|config/i',$k))$fields[$k]=true;
    ksort($fields);
    return array_keys($fields);
}
function ccat18_validate($type,$data) {
    $error=static fn($m)=>new WP_Error('event_dates',$m);
    if(!is_string($type) || !isset(ccat18_types()[$type]) || !is_array($data))return $error('Choose a public post type.');
    $map=['on'=>!empty($data['on'])];
    foreach(ccat18_keys() as $k=>$label){
        $v=$data[$k]??'auto';
        if($v==='custom')$v=$data[$k.'_key']??'';
        if($v==='none')$v='';
        if(($v!=='' || $k==='start') && !ccat18_valid_key($v))return $error('Check the field for '.$label.'.');
        $map[$k]=$v;
    }
    foreach(['format'=>ccat18_formats(),'storage'=>ccat18_storage()] as $k=>$choices){
        $v=$data[$k]??'auto';
        if(!is_string($v)||!isset($choices[$v]))return $error('Choose a valid date format and clock.');
        $map[$k]=$v;
    }
    $zone=$data['zone']??'site';
    if(!is_string($zone) || ($zone!=='site' && !in_array($zone,timezone_identifiers_list(),true)))return $error('Choose a valid timezone.');
    $map['zone']=$zone;
    return $map;
}
function ccat18_preview_rows($type,$map,$items){
    $rows=[];$totals=['Upcoming'=>0,'In progress'=>0,'Recent'=>0,'Expired'=>0,'Needs review'=>0,'Manually excluded'=>0];
    $expired=0;$policy=ccat16_policy();
    if(!$map['on'])return ['note'=>'Event rules are off for this post type. Pages follow the ordinary sync settings.','rows'=>[]];
    ccat18_prime(array_keys($items));
    foreach($items as $pid=>$item){
        $ev=ccat18_event($pid,$map);
        if(!$ev)continue;
        $state=isset($policy['bot'][ccat16_key($item['url'],$pid)])?'Manually excluded':$ev['status'];
        $totals[$state]++;
        $expired+=$ev['old'];
        if(count($rows)>=5)continue;
        $sample=null;
        foreach($ev['rows'] as $candidate)if($candidate['status']===$ev['status']){
            $sample=$candidate;
            if($candidate['status']!=='Recent')break;
        }
        $when=$sample?ccat18_stamp($sample,$ev['zone']):($ev['old']?'Outside the 48-hour window':'Check date fields');
        if(count($ev['rows'])>1)$when.=' · '.count($ev['rows']).' dates';
        $rows[]=[$item['title'],$when,$state];
    }
    $labels=[];
    foreach($totals as $name=>$n)if($n)$labels[]=$n.' '.strtolower($name);
    $labels[]=$expired.' expired occurrences skipped';
    return ['note'=>implode(' · ',$labels).' · '.ccat18_zone($map)->getName(),'rows'=>$rows,'totals'=>$totals];
}
function ccat18_preview_html($data) {
    echo '<p class="cc18-count">'.esc_html($data['note']).'</p>';
    if(!empty($data['totals']['Needs review']))echo '<p class="cc181-alert">Check the date fields. Events with unreadable dates stay out of answers and public Markdown. Review the mapping before clearing any saved copies.</p>';
    if(!$data['rows'])return;
    echo '<div class="cc18-list"><table class="widefat striped"><thead><tr><th>Event sample</th><th>Local date</th><th>Status</th></tr></thead><tbody>';
    foreach($data['rows'] as [$name,$date,$state])echo '<tr><td>'.esc_html($name).'</td><td>'.esc_html($date).'</td><td>'.esc_html($state).'</td></tr>';
    echo '</tbody></table></div>';
}
function ccat18_totals(){
    $stats=get_option('ccat18_cleanup',[]);
    echo '<p id="cc18-totals">Automatic cleanup · '.(int)($stats['removed']??0).' saved sources removed · '.esc_html(size_format($stats['bytes']??0,1)?:'0 B').' of snapshot data reclaimed</p>';
}
function ccat18_panel($catalog) {
    $choices=[];$active=[];
    foreach(ccat18_types() as $type=>$label){
        if(in_array($type,['page','post'],true) && empty($catalog[$type]))continue;
        $choices[$type]=$label.' ('.$type.')';
        if(ccat18_map($type)['on'])$active[$type]=$choices[$type];
    }
    if(!$choices)return;
    $choices=$active+$choices;
    $key=is_string($_GET['events']??null) && isset($choices[$_GET['events']])?$_GET['events']:array_key_first($choices);
    ?>
    <section class="cat-card" id="cc18-events">
    <details <?php if(isset($_GET['events']))echo 'open'; ?>>
    <summary><strong>Event settings</strong> <span><?php echo $active?esc_html(implode(' · ',array_values($active))):'Set up an event post type'; ?></span></summary>
    <p>Use saved event dates. A separate hourly check clears expired copies even on manual sync. Recent events stay available for follow-up questions for 48 hours after the end or, if missing, the start. Date-only entries use local midnight on the final date.</p>
    <?php ccat_select('cc18-type','Post type',$key,$choices); ?>
    <?php foreach($choices as $type=>$label):
        $map=ccat18_map($type);$items=$catalog[$type]['items']??[];
        $keys=ccat18_suggestions($type,$items);
        $guess=ccat18_fields(array_fill_keys(array_keys(ccat18_keys()),'auto'),$keys);
        ?>
        <form data-event-type="<?php echo esc_attr($type); ?>" <?php if($type!==$key)echo 'hidden'; ?> action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <?php wp_nonce_field('ccat18_map_'.$type,'cc18_nonce_'.$type,false); ?>
        <input type="hidden" name="action" value="ccat18_map"><input type="hidden" name="type" value="<?php echo esc_attr($type); ?>">
        <?php ccat_toggle('on','Automatically manage events for this post type',$map); ?>
        <p>Auto checks the saved fields on each event. Use Custom key for a different field. Repeated dates are read from individual rows or lists. Keep start and end dates in the same order. Select the Events page and event posts below, then use Sync Now to refresh calendar answers.</p>
        <div class="cat-grid">
        <?php foreach(ccat18_keys() as $k=>$caption){
            $custom=$map[$k]!=='' && $map[$k]!=='auto' && !in_array($map[$k],$keys,true);
            $options=['auto'=>'Auto'.($guess[$k]?' · '.$guess[$k]:'')]+($k==='start'?[]:['none'=>'None'])+array_combine($keys,$keys)+['custom'=>'Custom key'];
            echo '<div data-cc18-key>';
            ccat_select($k,$caption,$custom?'custom':($map[$k]?:'none'),$options);
            ccat_input($k.'_key',$caption.' meta key',$custom?$map[$k]:'','text','maxlength="120"');
            echo '</div>';
        }
        ccat_select('format','Date format',$map['format'],ccat18_formats());
        ccat_select('storage','Timestamp interpretation',$map['storage'],ccat18_storage());
        ccat_input('zone','Timezone · site or region',$map['zone'],'text','list="cc18-zones" required');
        ?></div>
        <div class="cc18-preview" aria-live="polite"><?php ccat18_preview_html(ccat18_preview_rows($type,$map,$items)); ?></div>
        <?php $pending=ccat181_pending(ccat_bot_id(),$type);if($pending): ?>
        <div class="cc181-alert" data-cc181-confirm>
        <strong><?php echo count($pending); ?> saved event copies on hold</strong>
        <p>Save any mapping changes first. Corrected dates return on sync. Leave this box clear to keep the remaining copies for review.</p>
        <label><input type="checkbox" name="confirm_hold" value="1"> I verified the saved date mapping. Clear the remaining <?php echo count($pending); ?> held copies when I save. WordPress posts stay intact.</label>
        <?php wp_nonce_field('ccat181_confirm_'.$type.'_'.md5(serialize([$pending,$map])),'held_token',false); ?>
        </div>
        <?php endif; ?>
        <div class="cat-row"><button type="button" class="button" data-cc18-preview>Preview dates</button>
        <button class="button button-primary" type="submit">Save event settings</button></div>
        </form>
    <?php endforeach; ?>
    <datalist id="cc18-zones"><option value="site"><?php echo esc_html(wp_timezone_string()); ?></option>
        <?php foreach(timezone_identifiers_list() as $z)echo '<option value="'.esc_attr($z).'"></option>'; ?>
    </datalist>
    <p>Save event settings separately from page selections. Preview dates checks the current mapping without saving. The full list below shows saved statuses.</p>
    </details>
    <?php ccat18_totals(); ?>
    </section>
    <?php
}
add_action('wp_ajax_ccat18_preview',static function(){
    ccat_verify_admin();
    $type=$_POST['type']??'';
    $map=ccat18_validate($type,wp_unslash($_POST));
    if(is_wp_error($map))wp_send_json_error($map->get_error_message());
    $data=ccat18_preview_rows($type,$map,ccat_public_catalog()[$type]['items']??[]);
    ob_start();ccat18_preview_html($data);wp_send_json_success(ob_get_clean());
});
add_action('admin_post_ccat18_map',static function(){
    if(!current_user_can('manage_options'))wp_die('Administrator access required.');
    $type=sanitize_key($_POST['type']??'');
    check_admin_referer('ccat18_map_'.$type,'cc18_nonce_'.$type);
    $map=ccat18_validate($type,wp_unslash($_POST));
    if(is_wp_error($map))wp_die(esc_html($map->get_error_message()));
    if(!empty($_POST['confirm_hold'])){
        $current=ccat18_map($type);
        if($map!=$current || !ccat181_confirm(ccat_bot_id(),$type,sanitize_text_field(wp_unslash($_POST['held_token']??''))))
            wp_die('The mapping or held events changed. Save the mapping separately and review the latest list before clearing copies.');
    }
    $maps=get_option('ccat18_maps',[]);$maps[$type]=$map;
    update_option('ccat18_maps',$maps,false);
    ccat18_cron();
    ccat16_scan(false);
    wp_safe_redirect(add_query_arg(['page'=>'ccat-knowledge','events'=>$type,'saved'=>1],admin_url('admin.php')).'#cc18-events');
    exit;
});

function ccat181_filters($catalog){
    $counts=array_fill_keys(['Upcoming','In progress','Recent','Expired','Needs review','Manually excluded'],0);
    $policy=ccat16_policy();$warnings=[];
    foreach($catalog as $type=>$group){
        if(!ccat18_map($type)['on'])continue;
        $before=$counts['Needs review'];
        foreach($group['items'] as $pid=>$item){
            $badge=isset($policy['bot'][ccat16_key($item['url'],$pid)])?'Manually excluded':ccat18_event($pid)['status'];
            $counts[$badge]++;
        }
        if($before<$counts['Needs review'])$warnings[$type]=$group['label'];
    }
    if(!array_sum($counts))return;
    ?>
    <div id="cc181-filters">
    <?php if($warnings): ?>
      <div class="cc181-alert"><strong><?php echo $counts['Needs review']; ?> events need date review.</strong>
      Unverified events are hidden from chat and public Markdown. Existing copies are held until you confirm their removal or correct the dates.
      <?php foreach($warnings as $type=>$label): ?>
      <a href="<?php echo esc_url(add_query_arg(['page'=>'ccat-knowledge','events'=>$type],admin_url('admin.php')).'#cc18-events'); ?>">Review <?php echo esc_html($label); ?> settings</a>
      <?php endforeach; ?></div>
    <?php endif; ?>
    <div role="group" aria-label="Filter events" class="cc181-chips" hidden>
    <button type="button" data-cc181-filter="" aria-pressed="true">All content</button>
    <?php foreach($counts as $label=>$n): ?>
    <button type="button" data-cc181-filter="<?php echo esc_attr($label); ?>" aria-pressed="false"><?php echo esc_html($label); ?> <b><?php echo (int)$n; ?></b></button>
    <?php endforeach; ?>
    <span role="status" class="cc181-count"></span>
    </div></div>
    <?php
}
