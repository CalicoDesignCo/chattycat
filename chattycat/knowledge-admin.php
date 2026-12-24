<?php
defined('ABSPATH') || exit;
function ccat_public_catalog() {
    $catalog=[];
    $origin=ccat_origin();
    foreach (get_post_types(['public'=>true],'objects') as $t) {
        if (in_array($t->name,['attachment','elementor_library','wp_template','wp_block'],true) || !is_post_type_viewable($t)) continue;
        $posts=get_posts(['post_type'=>$t->name,'post_status'=>'publish','numberposts'=>-1,'has_password'=>false,'orderby'=>'menu_order title','order'=>'ASC','suppress_filters'=>false,'update_post_term_cache'=>false,'update_post_meta_cache'=>false]);
        if (!$posts) continue;
        $items=[];
        foreach ($posts as $post) {
            $url=get_permalink($post);
            if (!$url || !ccat_valid_source($url,$origin) || $post->post_password) continue;
            $items[$post->ID]=['url'=>$url,'title'=>wp_strip_all_tags(get_the_title($post))?:$url,'parent'=>$t->hierarchical?(int)$post->post_parent:0];
        }
        if ($items) $catalog[$t->name]=['label'=>$t->name==='post'?'Blog posts':$t->labels->name,'items'=>$items];
    }
    return $catalog;
}
function ccat_catalog_rows($items,$children,$parent,$depth,&$seen,$selected) {
    foreach ($children[$parent]??[] as $pid) {
        if (isset($seen[$pid])) continue;
        $seen[$pid]=true;
        $row=$items[$pid]; $url=$row['url'];
        printf('<label class="cat-page" style="--level:%d"><input type="checkbox" data-page value="%s" %s><span>%s%s</span><small>%s</small></label>',min(8,$depth),esc_attr($url),checked(isset($selected[$url]),true,false),$depth?'↳ ':'',esc_html($row['title']),esc_html(wp_parse_url($url,PHP_URL_PATH)));
        ccat_catalog_rows($items,$children,$pid,$depth+1,$seen,$selected);
    }
}
function ccat_library_page() {
    ccat_head('Knowledge Base','ccat-knowledge');
    $id=ccat_bot_id(); $c=ccat_site_config(); $pages=ccat_pages($id); $selected=array_flip($pages);
    $catalog=ccat_public_catalog();
    $known=[];
    ?>
    <form method="post" id="ccat-library" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat_library'); ?>
    <input type="hidden" name="action" value="ccat_library"><input type="hidden" name="selection" id="cat-selection">
    <section class="cat-card">
    <div class="cat-row"><div><h2>Website content</h2><p>Only checked pages can supply answers. Review new posts before including them.</p></div><button type="button" class="button" id="cat-scan">Scan all pages</button></div>
    <div class="cat-row cat-tools"><input type="search" id="cat-search" aria-label="Filter available pages" placeholder="Find a page by title or path"><label><input type="checkbox" id="cat-all"> Select all</label><b id="cat-total" aria-live="polite"></b></div>
    <div id="cat-catalog">
    <?php foreach ($catalog as $key=>$group):
        $items=$group['items']; $children=$seen=[];
        foreach ($items as $pid=>$item) {
            $children[isset($items[$item['parent']])?$item['parent']:0][]=$pid;
            $known[$item['url']]=$pid;
        }
        ?>
        <details class="cat-type" <?php echo $key==='page'?'open':''; ?>>
            <summary><?php echo esc_html($group['label']); ?> <small><?php echo count($items); ?></small></summary>
            <label class="cat-select"><input type="checkbox" data-group> Select all <?php echo esc_html(strtolower($group['label'])); ?></label>
            <?php ccat_catalog_rows($items,$children,0,0,$seen,$selected); ?>
        </details>
    <?php endforeach; ?>
    </div>
    <p class="cat-help">Select all applies to the current search results. Selections include the pages listed today.</p>
    <details><summary>Additional URLs on this website</summary><p>Use one public HTTPS address per line for pages outside the WordPress list.</p>
    <textarea rows="3" name="extra" aria-label="Additional URLs"><?php echo esc_textarea(implode("\n",array_diff($pages,array_keys($known)))); ?></textarea></details>
    </section>
    <section class="cat-card"><h2>Answers and instructions</h2>
    <label>Approved FAQs and corrections<textarea name="faq" rows="7"><?php echo esc_textarea(get_post_field('post_content',$id,'raw')); ?></textarea></label>
    <p>Write one complete, conversational answer per line. These take priority over website text.</p>
    <label>Bot instructions<textarea name="ccat_instructions" rows="4"><?php echo esc_textarea(get_post_meta($id,'_ccat_instructions',true)); ?></textarea></label></section>
    <section class="cat-card"><h2>Automatic refresh</h2>
    <?php ccat_clock_fields('sync','sync',['manual'=>'Manual only','daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'],$c); ?>
    <p><?php $next=wp_next_scheduled('ccat_schedule_sources'); echo esc_html($next?'Next refresh · '.ccat_at($next).' · '.ccat_zone()->getName():'Manual refresh only'); ?></p></section>
    <div class="cat-actions"><button class="button button-primary" type="submit">Save knowledge base</button><span>New pages sync after saving.</span></div></form>
    <section class="cat-card"><div class="cat-row"><h2>Saved sources · <?php echo count($pages); ?></h2>
    <div><button class="button" type="button" id="ccat-sync">Sync Now</button> <button class="button" type="button" id="ccat-rebuild">Rebuild from scratch</button></div></div>
    <p>Sync Now keeps the last good copy if a page fails. Rebuild clears old copies first. Both use saved selections.</p>
    <p id="ccat-progress" role="status"></p><ul id="ccat-source-status">
    <?php foreach ($pages as $url): $state=get_post_meta($id,ccat_source_key($url),true); ?>
    <li data-url="<?php echo esc_attr($url); ?>"><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php echo esc_html($url); ?></a><span><?php echo esc_html(ccat_source_status(is_array($state)?$state:[])); ?></span></li>
    <?php endforeach; ?></ul></section></div>
    <?php
}
add_action('admin_post_ccat_library',function(){
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat_library');
    $d=wp_unslash($_POST);
    $id=ccat_bot_id();
    $urls=json_decode($d['selection']??'',true);
    if (!$id || !is_array($urls)) wp_die('Reload the library to scan the website before saving.');
    $known=[];
    foreach (ccat_public_catalog() as $group) foreach ($group['items'] as $pid=>$row) $known[$row['url']]=$pid;
    foreach ($urls as $url) if (!is_string($url) || !isset($known[$url])) wp_die('The website changed. Scan the pages again.');
    foreach (preg_split('/\R/',$d['extra']??'') as $line) if ($url=trim($line)) $urls[]=$url;
    $urls=array_values(array_unique($urls));
    foreach ($urls as $url) {
        if (!ccat_valid_source($url,ccat_origin())) wp_die('Use public HTTPS pages on this website.');
        if (!isset($known[$url]) && url_to_postid($url) && !ccat_visible_post(url_to_postid($url),$url)) wp_die('A saved URL is no longer public. Remove it before saving.');
    }
    $old=ccat_pages($id);
    $c=$prior=ccat_site_config();
    $c['sync']=in_array($d['sync']??'',['manual','daily','weekly','monthly'],true)?$d['sync']:'daily';
    $valid=ccat_save_clock($c,$d,'sync');
    if (is_wp_error($valid)) wp_die(esc_html($valid->get_error_message()));
    $faq=sanitize_textarea_field($d['faq']??'');
    if (strlen($faq)>32000) wp_die('Shorten the FAQs to 32 KB or less.');
    $ok=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$faq]),true);
    if (is_wp_error($ok)) wp_die(esc_html($ok->get_error_message()));
    update_post_meta($id,'_ccat_instructions',wp_slash(sanitize_textarea_field($d['ccat_instructions']??'')));
    update_post_meta($id,'_ccat_pages',wp_slash($urls));
    update_post_meta($id,'_ccat_page_ids',array_intersect_key($known,array_flip($urls)));
    foreach (array_diff($old,$urls) as $url) {
        delete_post_meta($id,ccat_source_key($url));
        wp_clear_scheduled_hook('ccat_sync_source',[$id,$url]);
    }
    $when=time();
    foreach (array_diff($urls,$old) as $url) {
        wp_schedule_single_event($when,'ccat_sync_source',[$id,$url]);
        $when+=3;
    }
    update_option('ccat_local_config',$c,false);
    ccat_plan_changes($prior,$c);
    wp_safe_redirect(admin_url('admin.php?page=ccat-knowledge&saved=1'));
    exit;
});
add_action('wp_ajax_ccat_sync_page',function(){
    ccat_verify_admin();
    $url=trim(wp_unslash($_POST['url']??''));
    $id=ccat_bot_id();
    if (!in_array($url,ccat_pages($id),true)) wp_send_json_error('Page is not selected.');
    if (!empty($_POST['rebuild'])) delete_post_meta($id,ccat_source_key($url));
    wp_send_json_success(ccat_sync_page($id,$url));
});
