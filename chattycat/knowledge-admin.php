<?php
defined('ABSPATH') || exit;
function ccat_excluded_type($t) {
    if (in_array($t->name,['attachment','elementor_library','wp_template','wp_block','jet-engine','jet-engine-listing','jet-listing','jet-engine-component'],true)) return true;
    $name=strtolower(preg_replace('/[^a-z0-9]/i','',$t->labels->name));
    return in_array($name,['listingitemscomponents','listingitems','listingitemcomponents'],true);
}
function ccat_public_catalog() {
    $catalog=[];
    $origin=ccat_origin();
    foreach (get_post_types(['public'=>true],'objects') as $t) {
        if (ccat_excluded_type($t) || !is_post_type_viewable($t)) continue;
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
function ccat_doc_row($key,$url,$row) {
    ?>
    <div class="cat-doc-row">
        <label>Name <small>(optional)</small><input type="text" data-field="doc_title" name="doc_title[<?php echo esc_attr($key); ?>]" maxlength="100" placeholder="e.g. Events" value="<?php echo esc_attr($row['label']??''); ?>"></label>
        <label>Google Docs link<input type="url" data-field="doc_url" name="doc_url[<?php echo esc_attr($key); ?>]" placeholder="https://docs.google.com/document/d/…" maxlength="2048" required value="<?php echo esc_attr($url); ?>"></label>
        <label class="cat-toggle"><input type="checkbox" data-field="doc_enabled" name="doc_enabled[<?php echo esc_attr($key); ?>]" value="1" <?php checked(!empty($row['enabled'])); ?>> Enabled</label>
        <button type="button" class="button" data-remove-doc>Remove</button>
    </div>
    <?php
}
function ccat_library_page() {
    ccat_head('Knowledge Base','ccat-knowledge');
    $id=ccat_bot_id(); $c=ccat_site_config(); $pages=ccat_pages($id); $selected=array_flip($pages);
    $catalog=ccat_public_catalog();
    $docs=ccat_docs($id,false);
    $active=ccat_docs($id);
    // General settings may store an empty page list before the first library save.
    $initial=!$pages && !metadata_exists('post',$id,'_ccat_page_ids');
    if ($initial) foreach ($catalog as $group) foreach ($group['items'] as $item) $selected[$item['url']]=true;
    $known=[];
    ?>
    <form method="post" id="ccat-library" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat_library'); ?>
    <input type="hidden" name="action" value="ccat_library"><input type="hidden" name="selection" id="cat-selection">
    <section class="cat-card">
    <div class="cat-row"><div><h2>Website content</h2><p><?php echo $initial?'All eligible public pages and posts are preselected. Review them before saving.':'Only saved pages can supply website answers. Select new posts here to include them.'; ?></p></div><button type="button" class="button" id="cat-scan">Scan all pages</button></div>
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
    <section class="cat-card" id="cat-docs">
        <input type="hidden" name="docs_present" value="1">
        <div class="cat-row"><h2>Google Docs</h2><button class="button" id="cat-add-doc" type="button">+ Add Google Doc</button></div>
        <p>Use a published Google Doc or a document shared with anyone with the link as a viewer. Only add information visitors can see. Relevant text may be sent to OpenAI.</p>
        <div id="cat-doc-list"><?php $i=0; foreach ($docs as $url=>$entry) ccat_doc_row($i++,$url,$entry); ?></div>
        <template id="cat-doc-template"><?php ccat_doc_row('new','',['enabled'=>true]); ?></template>
        <p id="cat-doc-help">Add up to 20 documents. Use a single tab with one complete answer per paragraph, including all conditions. Save to apply changes.</p>
        <?php ccat_select('doc_priority','When sources disagree, prefer',get_post_meta($id,'_ccat_doc_priority',true)?:'docs',['docs'=>'Google Docs before website pages','website'=>'Website pages before Google Docs']); ?>
        <p>Approved FAQs always come first. Enabled documents follow the automatic refresh schedule below.</p>
    </section>
    <section class="cat-card"><h2>Answers and instructions</h2>
    <label>Approved FAQs and corrections<textarea name="faq" rows="7"><?php echo esc_textarea(get_post_field('post_content',$id,'raw')); ?></textarea></label>
    <p>Write one complete, conversational answer per line. These take priority over website text.</p>
    <label>Bot instructions<textarea name="ccat_instructions" rows="4"><?php echo esc_textarea(get_post_meta($id,'_ccat_instructions',true)); ?></textarea></label></section>
    <section class="cat-card"><h2>Automatic refresh</h2>
    <?php ccat_clock_fields('sync','sync',['manual'=>'Manual only','daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'],$c); ?>
    <p><?php $next=wp_next_scheduled('ccat_schedule_sources'); echo esc_html($next?'Next refresh · '.ccat_at($next).' · '.ccat_zone()->getName():'Manual refresh only'); ?></p></section>
    <div class="cat-actions"><button class="button button-primary" type="submit">Save knowledge base</button><span>New pages and enabled documents sync after saving.</span></div></form>
    <section class="cat-card"><div class="cat-row"><h2>Saved sources · <?php echo count($pages)+count($active); ?></h2>
    <div><button class="button" type="button" id="ccat-sync">Sync Now</button> <button class="button" type="button" id="ccat-rebuild">Rebuild from scratch</button></div></div>
    <p>Sync Now uses saved selections. Failed website refreshes keep the last copy. A failed Google Doc is excluded until it syncs again. Rebuild clears each copy before fetching it.</p>
    <p id="ccat-progress" role="status"></p><ul id="ccat-source-status">
    <?php foreach ($active as $url=>$row): $state=get_post_meta($id,ccat_doc_key($url),true); ?>
    <li data-doc="1" data-url="<?php echo esc_attr($url); ?>"><div><small>Google Doc</small><br><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($row['label']?:$url); ?></a></div>
    <span><?php echo esc_html(ccat_source_status(is_array($state)?$state:[])); ?></span><button type="button" class="button" data-sync-doc>Sync now</button></li>
    <?php endforeach; ?>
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
    if (isset($d['docs_present'])) {
        $docs=ccat_doc_settings($d);
        if (is_wp_error($docs)) wp_die(esc_html($docs->get_error_message()));
    }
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
    if (isset($docs)) ccat_save_docs($id,$docs,$d['doc_priority']??'docs');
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
    if (!empty($_POST['doc'])) {
        if (!isset(ccat_docs($id)[$url])) wp_send_json_error('Document is not enabled.');
        if (!empty($_POST['rebuild'])) delete_post_meta($id,ccat_doc_key($url));
        wp_send_json_success(ccat_sync_doc($id,$url));
    }
    if (!in_array($url,ccat_pages($id),true)) wp_send_json_error('Page is not selected.');
    if (!empty($_POST['rebuild'])) delete_post_meta($id,ccat_source_key($url));
    wp_send_json_success(ccat_sync_page($id,$url));
});
