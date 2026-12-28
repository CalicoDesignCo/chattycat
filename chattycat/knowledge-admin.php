<?php
defined('ABSPATH') || exit;
function ccat_excluded_type($t) {
    if (in_array($t->name,['attachment','elementor_library','wp_template','wp_block','jet-engine','jet-engine-listing','jet-listing','jet-engine-component'],true)) return true;
    $name=strtolower(preg_replace('/[^a-z0-9]/i','',$t->labels->name));
    return in_array($name,['listingitemscomponents','listingitems','listingitemcomponents'],true);
}
// A hint only. Neither the name nor the slug can put a group in quarantine.
function ccat262_utility($type){
    return in_array($type,[
        'elementor_font','elementor_icons','elementor_snippet','e-floating-buttons',
        'jupiterx-popups','jupiterx-snippets','jet-popup','jet-engine-booking','wp_font_family','wp_font_face'
    ],true);
}
function ccat_public_catalog() {
    $catalog=[];
    $origin=ccat_origin();
    foreach (get_post_types(['public'=>true],'objects') as $t) {
        if (ccat_excluded_type($t) || !is_post_type_viewable($t)) continue;
        $posts=get_posts(['post_type'=>$t->name,'post_status'=>'publish','numberposts'=>-1,'has_password'=>false,'orderby'=>'menu_order title','order'=>'ASC','suppress_filters'=>false,'update_post_term_cache'=>false,'update_post_meta_cache'=>false]);
        $items=[];
        foreach ($posts as $post) {
            $url=get_permalink($post);
            if (!$url || !ccat_valid_source($url,$origin) || $post->post_password) continue;
            $items[$post->ID]=['url'=>$url,'title'=>wp_strip_all_tags(get_the_title($post))?:$url,'parent'=>$t->hierarchical?(int)$post->post_parent:0];
        }
        // Keep the chat rule editable even before the first post is published.
        $catalog[$t->name]=['label'=>$t->name==='post'?'Blog posts':$t->labels->name,'items'=>$items];
    }
    return $catalog;
}
function ccat13_lamp() {
    return '<span class="c13-dot" tabindex="0" role="img" aria-label="Checking availability"></span>';
}
function ccat250_status($row){
    $tags=$row['tags'];
    foreach(['Failed'=>'Failed','Pending'=>'Pending','Empty'=>'Empty','Review recommended'=>'Needs review','Stale'=>'Stale','Excluded'=>'Excluded'] as $tag=>$label)
        if(in_array($tag,$tags,true))return $label;
    return in_array('Searchable',$tags,true)?'Searchable':'Unavailable';
}
function ccat250_attention($row){
    return in_array(ccat250_status($row),['Failed','Pending','Empty','Needs review','Stale','Unavailable'],true);
}
function ccat_catalog_rows($items,$children,$parent,$depth,&$seen,$selected,$states=[],$ancestors=[]) {
    $priority=get_option('ccat_search_options',[])['weights']??[];
    $bot=ccat_bot_id();
    $policy=ccat16_policy();
    foreach ($children[$parent]??[] as $key) {
        if (isset($seen[$key])) continue;
        $seen[$key]=true;
        $row=$items[$key]; $url=$row['url'];$pid=(int)$key;
        $hierarchical=$pid && is_post_type_hierarchical(get_post_type($pid));
        $chain=$hierarchical?get_post_ancestors($pid):$ancestors;
        $branch=isset($policy['branches'][$pid]);
        $st=$states[$url];$tags=$st['tags'];
        $ev=$pid?ccat18_event($pid):null;
        $badge=$ev?(isset(ccat16_policy()['bot'][ccat16_key($url,$pid)])?'Manually excluded':$ev['status']):'';
        $on=in_array('Searchable',$tags,true);
        $msg=($on?'Available':'Unavailable').(empty($st['reason'])?'':' · '.$st['reason']);
        $status=ccat250_status($st);
        if(ccat250_attention($st))$tags[]='Needs attention';
        $menu=$pid && !$ev && ccat16_post_ok($pid,$url);
        $enabled=$menu && !empty(get_post_meta($bot,ccat20_image_key($url),true)['on']);
        if($enabled)$tags[]='Menu images';
        $choices=[0=>'Normal',1=>'High',-1=>'Low'];
        $hash=md5($url);
        ?>
        <div class="c13-row cc250-row" data-url="<?php echo esc_attr($url); ?>" data-id="<?php echo esc_attr($key); ?>" data-chain="<?php echo esc_attr(implode(' ',$chain)); ?>" data-ready="<?php echo (int)$on; ?>" data-why="<?php echo esc_attr($msg); ?>" data-flags="<?php echo esc_attr(implode('|',$tags)); ?>" style="--level:<?php echo min(8,$depth); ?>">
        <?php echo ccat13_lamp(); ?><label class="cat-page"><input type="checkbox" data-page <?php if(!$pid)echo 'data-extra'; ?> <?php if(!empty($st['archive']))echo 'data-archive disabled'; ?> value="<?php echo esc_attr($url); ?>" <?php checked(isset($selected[$url])); ?>><span><?php echo $depth?'↳ ':'';echo esc_html($row['title']); ?><?php if($badge): ?> <em class="cc18-badge" data-status="<?php echo esc_attr($badge); ?>"><?php echo esc_html($badge); ?></em><?php endif; ?><small><?php echo esc_html($pid?wp_parse_url($url,PHP_URL_PATH):$st['type'].(!empty($st['archive'])?' · Taxonomy archive':'')); ?></small></span></label>
        <span class="cc250-pill" data-status="<?php echo esc_attr($status); ?>"><?php echo esc_html($status); ?></span>
        <label class="cc16-md"><input type="checkbox" data-md value="<?php echo esc_attr($url); ?>" <?php checked(ccat16_marked($url,$pid)); ?>> Markdown</label>
        <?php if($menu): ?><label class="cc16-md"><input type="checkbox" data-menu value="<?php echo esc_attr($url); ?>" <?php checked($enabled); ?>> Menu images</label><?php endif; ?>
        <div class="cc250-buttons">
        <?php if($on): ?><button type="button" class="button" data-peek>Preview</button><?php endif; ?>
        <?php if(empty($st['new']) && (in_array('Selected',$tags,true) || isset(get_option('ccat16_sources',[])[$url]))): ?><button type="button" class="button" data-again><?php echo $status==='Failed'?'Retry':(in_array('Selected',$tags,true)?'Sync page':'Sync Markdown'); ?></button><?php endif; ?>
        <button type="button" class="button" aria-expanded="false" data-expand><?php echo empty($st['review'])?'Details':'Review'; ?></button></div>
        <?php if($hierarchical): ?><small class="cc261-inherited" data-branch-note hidden></small><?php endif; ?>
        <?php if(!empty($children[$key]) || $branch): ?><span class="c13-kids">
            <?php ccat261_switch($pid,$row['title'],$branch); ?>
            <?php if(!empty($children[$key])): ?><button type="button" data-bulk="1">Select all children</button><button type="button" data-bulk="0">Clear all children</button><?php endif; ?>
        </span><?php endif; ?>
        <div class="cc12-preview" role="status"></div>
        <div class="cc250-detail" hidden>
        <?php if($hierarchical && empty($children[$key]) && !$branch)ccat261_switch($pid,$row['title'],false); ?>
        <div class="cat-row"><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($url); ?></a>
        <?php if($enabled): ?><a href="#menu-<?php echo $hash; ?>">Review menu images</a><?php endif; ?></div>
        <p><?php echo esc_html(implode(' · ',array_slice($st['tags'],1)).' · '.$st['sections'].' passages · '.$st['skip'].' skipped'); ?></p>
        <?php if($st['reason']): ?><p class="cc12-note"><?php echo esc_html($st['reason']); ?></p><?php endif; ?>
        <p><?php echo esc_html('Last success · '.$st['last'].' · Markdown · '.$st['public']); ?></p>
        <?php if(!empty($st['review']) && array_filter($st['review'],static fn($r)=>!$r[2])): ?>
        <label class="cat-toggle"><input type="checkbox" data-review-page> Select reviewable passages on this page</label>
        <?php endif; ccat16_review_list($st,$url); ?>
        <details><summary>Advanced · Page priority</summary>
        <label>Priority <select data-priority="<?php echo $hash; ?>"><?php foreach($choices as $v=>$label)echo '<option value="'.$v.'" '.selected($priority[$hash]??0,$v,false).'>'.$label.'</option>'; ?></select></label>
        </details></div></div>
        <?php
        ccat_catalog_rows($items,$children,$key,$depth+1,$seen,$selected,$states,array_merge($ancestors,[$key]));
    }
}
function ccat_doc_row($key,$url,$row) {
    ?>
    <div class="cat-doc-row">
        <label>Name <small>(optional)</small><input type="text" data-field="doc_title" name="doc_title[<?php echo esc_attr($key); ?>]" maxlength="100" placeholder="e.g. Events" value="<?php echo esc_attr($row['label']??''); ?>"></label>
        <label>Google Docs or Sheets link<input type="url" data-field="doc_url" name="doc_url[<?php echo esc_attr($key); ?>]" placeholder="Paste a sharing or published link" maxlength="2048" required value="<?php echo esc_attr($url); ?>"></label>
        <label class="cat-toggle"><input type="checkbox" data-field="doc_enabled" name="doc_enabled[<?php echo esc_attr($key); ?>]" value="1" <?php checked(!empty($row['enabled'])); ?>> Enabled</label>
        <button type="button" class="button" data-remove-doc>Remove</button>
        <?php $book=ccat_sheet_link($url); ?>
        <div class="cc270-picker" <?php if(!$book)echo 'hidden'; ?>>
            <input type="hidden" data-field="doc_tabs" name="doc_tabs[<?php echo esc_attr($key); ?>]" value="">
            <button type="button" class="button" data-sheet-tabs>Choose tabs</button>
            <span role="status" data-sheet-notice><?php if($book){
                $saved=get_post_meta(ccat_bot_id(),ccat_doc_key($url),true);
                echo esc_html(($saved['tab']??'Sheet').' · Tab ID '.$book['gid']);
            } ?></span>
            <div class="cc270-tabs" role="group" aria-label="Sheet tabs to sync" hidden></div>
        </div>
    </div>
    <?php
}
function ccat_library_page() {
    ccat_head('Knowledge Base','ccat-knowledge');
    $links=($_GET['view']??'')==='links';
    ccat280_nav($links);
    if($links){ccat280_screen(ccat_bot_id());return;}
    $id=ccat_bot_id(); $c=ccat_site_config(); $pages=ccat_pages($id); $selected=array_flip($pages);
    [$states,$counts,$catalog,$scan]=ccat12_inventory($id);
    $docs=ccat_docs($id,false);$active=ccat_docs($id);
    $initial=!$pages && !metadata_exists('post',$id,'_ccat_page_ids');
    $policy=ccat16_policy();$options=get_option('ccat_search_options',[]);
    $choices=[0=>'Normal',1=>'High',-1=>'Low'];
    $counts['Menu images']=0;
    $groups=$catalog;$known=[];
    $groups['@urls']=['label'=>'Additional URLs and sitemap','items'=>[]];
    foreach($states as $url=>$row){
        $pid=$row['pid'];$known[$url]=$pid;
        if($pid){
            if(!empty(get_post_meta($id,ccat20_image_key($url),true)['on']))$counts['Menu images']++;
            // Display the saved individual choices under a type override without
            // counting these pages as selected, pending or searchable.
            if(ccat261_paused($pid,$policy)){
                if(!isset($policy['bot'][ccat16_key($url,$pid)]))$selected[$url]=true;
                continue;
            }
            // Newly discovered pages are preselected until the first save or sync.
            // Report these as pending only in the editor. They are not chat evidence yet.
            if(!isset($selected[$url]) && !isset($policy['bot'][ccat16_key($url,$pid)])){
                $selected[$url]=true;
                if(!ccat18_reason($pid) && ccat16_post_ok($pid,$url)){
                    $states[$url]['tags']=['Discovered','Selected','Pending'];
                    $states[$url]['reason']='New page · Save changes or run Sync Now';
                    $counts['Excluded']--;$counts['Pending']++;
                }else{
                    // Retain the selection rule for held events and restricted posts.
                    // Selecting a page never bypasses the actual visibility checks.
                    $states[$url]['tags'][]='Selected';
                    $states[$url]['reason']=ccat18_reason($pid)?:'Unavailable until page access allows a refresh';
                }
                $states[$url]['new']=true;
                $counts['Selected']++;
            }
        }else{
            if(!isset($policy['bot'][ccat16_key($url)]) && ccat16_url_ok($url))$selected[$url]=true;
            $groups['@urls']['items']['u'.md5($url)]=['url'=>$url,'title'=>$row['title']?:$url,'parent'=>0];
        }
    }
    $counts['Needs attention']=count(array_filter($states,'ccat250_attention'));
    ccat261_review($id,$catalog,$policy);
    ?>
    <section class="cat-card cc250-top">
    <div class="cat-row"><h2>Website content</h2><div><button class="button" type="button" id="ccat-rebuild">Rebuild from scratch</button> <button class="button button-primary" type="button" id="ccat-sync">Sync Now</button></div></div>
    <div id="cc161-summary">
    <div class="cc12-counts"><?php foreach(['Discovered','Selected','Searchable','Pending','Failed','Needs attention'] as $k) echo '<button type="button" data-count="'.esc_attr($k).'" aria-pressed="'.($k==='Discovered'?'true':'false').'"><strong>'.(int)$counts[$k].'</strong>'.esc_html($k==='Discovered'?'All pages':$k).'</button>'; ?></div>
    <?php $last=get_option('ccat16_refresh',[]);if($last): ?>
    <p><?php echo esc_html('Last scan · '.ccat_at($last['at']).' · '.$last['new'].' new · '.$last['updated'].' updates queued · '.$last['removed'].' removed'); ?></p>
    <?php endif; ?></div>
    <details><summary>How status and syncing work</summary>
    <p>Counts can overlap. New preselected pages appear as pending until the first sync. Searchable means at least one usable passage, including the last good copy. Needs attention includes pending, stale, empty, failed, unavailable and reviewable pages. Preview shows what the bot can read. Protected values stay hidden.</p>
    <p>Sync Now checks new content and refreshes saved sources. Save selection changes first. Failed website refreshes keep the last copy. A failed Google Doc or sheet tab is excluded until it syncs again. Rebuild clears each copy before fetching it.</p>
    <p><?php echo esc_html(empty($scan['sitemap'])?'Sitemap not verified.':('Sitemap · '.count($scan['urls']).' URLs'.(!empty($scan['partial'])?' · Partial scan. '.($scan['reason']??'A scan limit was reached.'):' · Checked '.ccat_at($scan['checked'])))); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=chattycat&section=advanced')); ?>">Crawler diagnostics</a></p></details>
        <div id="cc161-progress" class="cc161-notice" hidden>
        <div class="cat-row"><strong id="ccat-progress" role="status"></strong><span id="cc161-percent"></span></div>
        <progress id="cc161-meter" aria-label="Source refresh progress"></progress>
        <details id="cc161-failures" hidden><summary>Sources needing attention</summary><ul></ul></details>
    </div>
    </section>
    <form method="post" id="ccat-library" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat_library'); ?>
    <input type="hidden" name="action" value="ccat_library"><input type="hidden" name="selection" id="cat-selection">
    <input type="hidden" name="type_changes" id="cat-type-changes">
    <input type="hidden" name="branch_changes" id="cat-branch-changes">
    <input type="hidden" name="md_selection" id="cc16-selection"><input type="hidden" name="row_changes" id="cc250-changes"><input type="hidden" name="extra_choices" id="cc250-extra">
    <section class="cat-card">
    <div class="cat-row"><h2>Pages and posts</h2><div><button type="button" class="button" id="cat-scan">Scan all pages</button> <button type="submit" class="button button-primary">Save changes</button></div></div>
    <p><?php echo $initial?'Eligible public pages and posts start selected. Review them before saving.':'The first checkbox controls chatbot access. Lights show saved availability.'; ?> Markdown controls public eligibility. <a href="<?php echo esc_url(admin_url('admin.php?page=chattycat&section=advanced')); ?>">Publishing settings</a></p>
    <div class="cat-row cat-tools"><input type="search" id="cat-search" aria-label="Filter available pages" placeholder="Find a page by title or path">
    <select id="cc250-filter" aria-label="Filter by saved status"><?php foreach($counts as $k=>$n)echo '<option value="'.esc_attr($k).'">'.esc_html($k==='Discovered'?'All statuses':$k).'</option>'; ?></select>
    <b id="cat-total" aria-live="polite"></b></div>
    <div class="cat-row cc250-tools"><label><?php echo ccat13_lamp(); ?> <input type="checkbox" id="cat-all"> Select all</label><button type="button" class="button" data-bulk="0">Clear all</button><button type="button" class="button" id="c13-undo" disabled>Undo</button>
    <button type="button" class="button" data-md-bulk="1">Select all Markdown</button><button type="button" class="button" data-md-bulk="0">Clear Markdown</button></div>
    <p class="cat-help">Select all and Clear all skip excluded groups and branches. Use the switch below a parent to exclude its whole branch, including future children. For a page with no children, open Details. Saved page choices and Markdown stay in place.</p>
    <p class="cat-help">Menu image recognition uses up to eight paid requests per page for new or changed images. Recognized names stay private.</p>
    <p id="c13-dirty" role="status"></p>
        <div class="cc161-tools" id="cc161-tools" hidden>
        <label><input type="checkbox" id="cc161-all"> Select all matching passages</label>
        <span id="cc161-selected" role="status"></span>
        <button class="button" type="button" data-batch="skip" disabled>Save and skip selected</button>
        <button class="button button-primary" type="button" data-batch="keep" disabled>Save and add selected for bot</button>
        <small>Adding passages refreshes each affected page. Only selected matching passages are saved.</small>
    </div>
    <div id="cc161-result" class="cc161-notice" role="status" hidden></div>
    <div id="cat-catalog">
    <?php foreach(array_diff(array_keys($policy['branches']),array_values($known)) as $missing)
        ccat261_switch((int)$missing,'Unavailable parent #'.(int)$missing,true,true); ?>
    <?php ccat181_filters($catalog); ?>
    <p id="cc250-empty" hidden>No pages match. Try another status or search term.</p>
        <?php foreach ($groups as $key=>$group):
        $items=$group['items']; $children=$seen=[];$archives=[];
        foreach ($items as $pid=>$item) {
            if(!empty($states[$item['url']]['archive'])){$archives[]=$pid;$known[$item['url']]=$pid;continue;}
            $children[isset($items[$item['parent']])?$item['parent']:0][]=$pid;
            $known[$item['url']]=$pid;
        }
        ?>
        <?php $held=isset($policy['quarantine'][$key]); ?>
        <details class="cat-type" data-type="<?php echo esc_attr($key); ?>" <?php echo $key==='page'?'open':''; ?>>
            <summary><?php echo esc_html($group['label']); ?> <small><?php echo count($items); ?></small> <span class="c13-group"><?php echo ccat13_lamp(); ?><span data-tally></span> <button type="button" data-bulk="1">Select all</button><button type="button" data-bulk="0">Clear all</button>
                <button type="button" data-move-group data-label="<?php echo esc_attr($group['label']); ?>"><?php echo $held?'Restore':'Move to quarantine'; ?></button></span>
                <?php if(ccat262_utility($key)): ?><span class="cc262-hint">Suggested for quarantine</span><?php endif; ?>
            </summary>
            <input type="checkbox" data-quarantine hidden value="<?php echo esc_attr('@hold:'.$key); ?>" <?php checked($held); ?>>
            <div class="c13-row c13-parent">
                <?php if($key==='@urls'): ?>
                <label class="cat-type-rule"><input type="checkbox" role="switch" data-exclude-urls value="@urls" <?php checked($policy['urls_off']); ?>> Exclude additional URLs and sitemap from chat</label>
                <?php else: ?>
                <label class="cat-type-rule"><input type="checkbox" role="switch" data-exclude-type value="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr('Exclude this post type from chat · '.$group['label']); ?>" <?php checked(isset($policy['excluded_types'][$key])); ?>> Exclude this post type from chat</label>
                <?php endif; ?>
                <?php echo ccat13_lamp(); ?><label class="cat-select"><input type="checkbox" data-group> Select all <?php echo esc_html(strtolower($group['label'])); ?></label>
                <?php if($key!=='@urls'): ?><small class="cat-help">WordPress type <code><?php echo esc_html($key); ?></code></small><?php endif; ?>
                <?php if(!$items): ?><span class="cat-help"><?php echo $key==='@urls'?'No additional URLs yet.':'No published posts yet.'; ?></span><?php endif; ?>
            </div>
            <?php if($key==='@urls'): ?><p class="cat-help">This switch covers current and future extra addresses, including ones you add. WordPress pages, posts, events and Markdown have separate controls.</p><?php endif; ?>
            <?php ccat_catalog_rows($items,$children,0,0,$seen,$selected,$states); ?>
            <?php if($key==='@urls'): ?>
            <details data-archives><summary>Category and tag archives (<?php echo count($archives); ?>) <span data-archive-status></span></summary>
            <label class="cat-type-rule"><input type="checkbox" role="switch" data-exclude-urls value="@archives" <?php checked(!$policy['archives_on']); ?>> Exclude category and tag archives from chat</label>
            <p class="cat-help">This includes custom taxonomy archives. Individual events and posts stay in their own groups.</p>
            <?php ccat_catalog_rows($items,[0=>$archives],0,0,$seen,$selected,$states); ?>
            </details>
            <?php endif; ?>
        </details>
    <?php endforeach; ?>
    <details data-quarantine-list>
        <summary>Quarantine <span class="cat-count" data-quarantine-count></span></summary>
        <p class="cat-help">Only groups you move here are quarantined. Current and future items stay out of chat. Restore brings back the previous rules and selections. Save changes to apply. Markdown and WordPress content stay separate.</p>
    </details>
    </div>
    <details><summary>Add a website address</summary><p>Use one public HTTPS address per line for new pages outside the WordPress list.</p>
    <textarea rows="3" id="c13-extra" name="extra" aria-label="Additional URLs"></textarea>
    <?php foreach(array_diff((array)get_post_meta($id,'_ccat_removed_extras',true),$pages,array_keys($known)) as $oldurl): ?><p><button type="button" class="button" data-restore="<?php echo esc_attr($oldurl); ?>">Restore URL</button> <?php echo esc_html($oldurl); ?></p><?php endforeach; ?></details>
    <details><summary>Advanced · Page priorities</summary>
    <p>Set a page's priority under Details or Review. Low priority pages remain searchable. Save changes to apply these preferences.</p>
    <div class="cat-grid"><?php foreach($catalog as $type=>$group)ccat_select('types['.$type.']',$group['label'],$options['types'][$type]??0,$choices); ?></div>
    <label>Topics · one topic and preferred path prefix per line<textarea name="topics" rows="3" maxlength="3000" placeholder="reservations | /book-online/"><?php echo esc_textarea($options['topics']??''); ?></textarea></label></details>
        <details><summary>Import site-specific review decisions</summary><p>Only matching website passages can change. This does not publish Markdown.</p>
    <input type="file" id="cc16-import" accept=".json"><button type="button" class="button" id="cc16-apply">Apply matching decisions</button></details>
    <input type="hidden" name="cc250_priorities" value="1">
    </section>
    <section class="cat-card" id="cat-docs">
        <input type="hidden" name="docs_present" value="1">
        <div class="cat-row"><h2>Google Docs &amp; Sheets</h2><button class="button" id="cat-add-doc" type="button">+ Add Doc or Sheet</button></div>
        <p>Paste a published link or a file shared with anyone with the link as a viewer. For Sheets, use <strong>Choose tabs</strong> or paste a link to a specific tab. Each checked tab becomes a separate source after saving. Use column headings in the first nonempty row.</p>
        <p><strong>Visitor-safe information only.</strong> Every chat request can send the full eligible text to OpenAI. Hidden rows and columns may be exported. Use a separate visitor-safe tab or file. ChattyCat has read-only access and keeps Docs and Sheets out of public Markdown.</p>
        <p id="ccat-doc-coverage" role="status"><strong>Saved coverage</strong> · <?php echo esc_html(ccat220_summary(ccat220_library($id,true))); ?></p>
        <p id="ccat-google-count" role="status" aria-live="polite"></p>
        <div id="cat-doc-list" data-tab-limit="<?php echo CCAT_MAX_SHEET_TABS; ?>" data-doc-limit="<?php echo CCAT_MAX_GOOGLE_DOCS; ?>"><?php $i=0; foreach ($docs as $url=>$entry) ccat_doc_row($i++,$url,$entry); ?></div>
        <template id="cat-doc-template"><?php ccat_doc_row('new','',['enabled'=>true]); ?></template>
        <p id="cat-doc-help">Save up to <?php echo CCAT_MAX_SHEET_TABS; ?> tabs across all spreadsheets and <?php echo CCAT_MAX_GOOGLE_DOCS; ?> Google Docs separately. Disabled sources still count until removed. Each allows 2 MiB downloaded and 256 KiB of text including column labels. Oversized sources are flagged and excluded. Larger inputs can increase costs or exceed model capacity. Start FAQ pairs with Q: and A: in Docs.</p>
        <?php ccat_select('doc_priority','When sources disagree, prefer',get_post_meta($id,'_ccat_doc_priority',true)?:'docs',['docs'=>'Google Docs & Sheets before website pages','website'=>'Website pages before Google Docs & Sheets']); ?>
        <p>Approved FAQs come first. Save your changes, then use Sync now or the automatic refresh schedule below. Preview shows the saved text available to chat.</p>
    <ul id="ccat-source-status">
    <?php foreach ($active as $url=>$row): $state=get_post_meta($id,ccat_doc_key($url),true); ?>
    <?php $book=ccat_sheet_link($url); ?>
    <li data-doc="1" data-url="<?php echo esc_attr($url); ?>"><div><small><?php echo esc_html($book?'Google Sheets · Tab ID '.$book['gid']:'Google Doc'); ?></small><br><a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($book?($row['label']?$row['label'].' · ':'').($state['tab']??'Open tab'):($row['label']?:$url)); ?></a></div>
    <span><?php echo esc_html(ccat_source_status(is_array($state)?$state:[])); ?></span>
    <button type="button" class="button" data-doc-preview aria-expanded="false">Preview</button>
    <button type="button" class="button" data-sync-doc>Sync now</button>
    <pre class="cc270-preview" tabindex="0" hidden></pre></li>
    <?php endforeach; ?></ul>
    </section>
    <section class="cat-card"><h2>Answers and instructions</h2>
    <p><a href="<?php echo esc_url(admin_url('admin.php?page=ccat-corrections')); ?>">Custom Corrections</a> · Review answers saved for this site.</p>
    <label>Approved FAQs and corrections<textarea name="faq" rows="7"><?php echo esc_textarea(get_post_field('post_content',$id,'raw')); ?></textarea></label>
    <p>Write one complete, conversational answer per line. These take priority over website text.</p>
    <label>Bot instructions<textarea name="ccat_instructions" rows="4"><?php echo esc_textarea(get_post_meta($id,'_ccat_instructions',true)); ?></textarea></label></section>
    <section class="cat-card"><h2>Automatic refresh</h2>
    <?php ccat_clock_fields('sync','sync',['manual'=>'Manual only','daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'],$c); ?>
    <p><?php $next=wp_next_scheduled('ccat_schedule_sources'); echo esc_html($next?'Next refresh · '.ccat_at($next).' · '.ccat_zone()->getName():'Manual refresh only'); ?></p></section>
    <div class="cat-actions"><button class="button button-primary" type="submit">Save knowledge base</button><span>New pages and enabled documents sync after saving.</span></div></form>
    <?php ccat20_menu_panel($id,$pages);ccat18_panel($catalog); ?>
    <section class="cat-card" id="cc250-downloads"><h2>Downloads</h2>
    <p>The private knowledge base includes FAQs and active document text. Keep it internal. Public Markdown includes verified website text and any approved business summary.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat_visibility'); ?><input type="hidden" name="action" value="ccat_visibility">
    <button type="submit" class="button" name="operation" value="private">Download private knowledge base</button>
    <button type="submit" class="button" name="operation" value="public">Download public Markdown</button>
    </form></section></div>
    <?php
}
// Row deltas fit in one JSON field even on large sites.
function ccat250_apply_changes($id,$changes,$data,$known,$groups){
    $options=get_option('ccat_search_options',[]);
    if(!empty($data['cc250_priorities'])){
        foreach((array)($data['types']??[]) as $type=>$v){
            if(!isset($groups[$type]))continue;
            if(in_array($v,['1','-1'],true))$options['types'][$type]=(int)$v;
            elseif($v==='0')unset($options['types'][$type]);
        }
        $options['topics']=wp_html_excerpt(sanitize_textarea_field($data['topics']??''),3000);
    }
    $queue=[];
    foreach($changes as $url=>$change){
        if(!is_array($change) || !is_string($url) || !ccat_valid_source($url,ccat_origin()))continue;
        if(isset($change['priority'])){
            if(in_array($change['priority'],['1','-1'],true))$options['weights'][md5($url)]=(int)$change['priority'];
            elseif($change['priority']==='0')unset($options['weights'][md5($url)]);
        }
        if(!isset($change['menu'],$known[$url]))continue;
        $key=ccat20_image_key($url);$record=get_post_meta($id,$key,true);
        if($change['menu']===false){
            foreach(array_keys($record['images']??[]) as $src)wp_clear_scheduled_hook('ccat20_read_image',[$id,$url,$src]);
            delete_post_meta($id,$key);
        }elseif($change['menu']===true && empty($record['on']) && ccat20_images_ok($id,$url)){
            update_post_meta($id,$key,['on'=>true,'images'=>[]]);
            $queue[]=$url;
        }
    }
    if($queue)ccat16_schedule($id,$queue);
    update_option('ccat_search_options',$options,false);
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
    $changes=json_decode($d['row_changes']??'{}',true);
    if(!is_array($changes))wp_die('Reload the library before saving page changes.');
    $groups=ccat_public_catalog();
    // Apply only the type switches actually changed in this editor. An absent
    // group (e.g. a plugin temporarily disabled) must keep its saved rule.
    $typeChanges=is_string($d['type_changes']??'')?json_decode($d['type_changes']??'{}',true):null;
    if(!is_array($typeChanges))wp_die('Reload the library before saving post types.');
    foreach($typeChanges as $type=>$exclude){
        if(is_string($type) && str_starts_with($type,'@hold:') && is_bool($exclude)){
            $slug=substr($type,6);
            if($slug==='@urls' || isset($groups[$slug]))continue;
        }
        if(!is_bool($exclude) || (!in_array($type,['@urls','@archives'],true) && !isset($groups[$type])))wp_die('Post types changed. Reload the library before saving.');
    }
    $branchChanges=ccat261_validate_changes($d['branch_changes']??'{}',$groups,ccat16_policy());
    foreach ($groups as $group) foreach ($group['items'] as $pid=>$row) $known[$row['url']]=$pid;
    foreach ($urls as $url) if (!is_string($url) || !isset($known[$url])) wp_die('The website changed. Scan the pages again.');
    $extraChoices=json_decode($d['extra_choices']??'[]',true);
    if(!is_array($extraChoices))wp_die('Reload the page before saving URL choices.');
    foreach($extraChoices as $url)if(is_string($url))$urls[]=$url;
    $entered=[];
    foreach (preg_split('/\R/',$d['extra']??'') as $line) if ($url=trim($line)) {
        $urls[]=$url;
        if(!isset($known[$url]) && !url_to_postid($url))$entered[]=$url;
    }
    $urls=array_values(array_unique($urls));
    foreach ($urls as $url) {
        if (!ccat_valid_source($url,ccat_origin())) wp_die('Use public HTTPS pages on this website.');
        if (!isset($known[$url]) && url_to_postid($url) && !ccat_visible_post(url_to_postid($url),$url)) wp_die('A saved URL is no longer public. Remove it before saving.');
    }
    $old=ccat_pages($id);
    $md=json_decode($d['md_selection']??'',true);
    if(isset($d['md_selection']) && !is_array($md))wp_die('Reload the library before saving Markdown choices.');
    $removedExtras=array_diff(array_merge((array)get_post_meta($id,'_ccat_removed_extras',true),array_diff($old,array_keys((array)get_post_meta($id,'_ccat_page_ids',true)))),$urls,array_keys($known),['']);
    $c=$prior=ccat_site_config();
    $c['sync']=in_array($d['sync']??'',['manual','daily','weekly','monthly'],true)?$d['sync']:'daily';
    $valid=ccat_save_clock($c,$d,'sync');
    if (is_wp_error($valid)) wp_die(esc_html($valid->get_error_message()));
    $faq=sanitize_textarea_field($d['faq']??'');
    if (strlen($faq)>32000) wp_die('Shorten the FAQs to 32 KB or less.');
    $ok=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$faq]),true);
    if (is_wp_error($ok)) wp_die(esc_html($ok->get_error_message()));
    update_post_meta($id,'_ccat_instructions',wp_slash(sanitize_textarea_field($d['ccat_instructions']??'')));
    update_post_meta($id,'_ccat_removed_extras',wp_slash(array_values(array_unique($removedExtras))));
    $policy=ccat16_policy();
    foreach($typeChanges as $type=>$exclude){
        if($type==='@urls'){$policy['urls_off']=$exclude;continue;}
        if($type==='@archives'){$policy['archives_on']=!$exclude;continue;}
        if(str_starts_with((string)$type,'@hold:')){
            $slug=substr($type,6);
            if($exclude)$policy['quarantine'][$slug]=true;
            else unset($policy['quarantine'][$slug]);
            continue;
        }
        if($exclude)$policy['excluded_types'][$type]=true;
        else unset($policy['excluded_types'][$type]);
    }
    foreach($branchChanges as $pid=>$exclude){
        if($exclude)$policy['branches'][$pid]=true;
        else unset($policy['branches'][$pid]);
    }
    $scanned=get_option('ccat_discovery',[])['urls']??[];
    // A sitemap checkbox never turns a discovered URL into a manual exception.
    // Keep manual addresses even with the whole group and Markdown both off.
    $priorExtras=$policy['extras'];
    $kept=ccat262_urls_off($policy)?$priorExtras:array_intersect($priorExtras,array_merge($urls,array_keys(array_filter((array)$md))));
    $policy['extras']=array_values(array_unique(array_merge($kept,$entered)));
    $extra=array_unique(array_merge(array_keys(get_option('ccat16_sources',[])),$old,$policy['extras'],array_intersect($scanned,array_keys((array)$md))));
    $archives=$policy['archives_on']?[]:ccat262_archives(array_diff($extra,array_keys($known)));
    foreach($known+array_fill_keys($extra,0) as $url=>$pid){
        $key=ccat16_key($url,$pid);
        // Ignore bulk edits to paused groups, and posts published between
        // loading and saving the form. The Markdown map covers all shown rows.
        $paused=$pid?ccat261_paused($pid,$policy):(ccat262_urls_off($policy) || isset($archives[$url]));
        if(!$paused && (!is_array($md) || isset($md[$url]) || in_array($url,$entered,true))){
            if(in_array($url,$urls,true))unset($policy['bot'][$key]);else $policy['bot'][$key]=true;
        }
        if(is_array($md) && isset($md[$url]) && (bool)$md[$url]!==ccat16_marked($url,$pid,$policy))$policy['md'][$key]=(bool)$md[$url];
    }
    if(!update_option('ccat16_policy',$policy,false) && ccat16_policy()!=$policy)
        wp_die('Unable to save chat selections. Check the database and retry.');
    if (isset($docs)) {
        ccat_save_docs($id,$docs,$d['doc_priority']??get_post_meta($id,'_ccat_doc_priority',true));
    }
    update_option('ccat_local_config',$c,false);
    ccat16_scan(false);
    ccat250_apply_changes($id,$changes,$d,$known,$groups);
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
        $message=ccat_sync_doc($id,$url,$ok);
    }else{
        if (!ccat16_wanted($id,$url)) wp_send_json_error('Page is not selected.');
        if (!empty($_POST['rebuild'])) delete_post_meta($id,ccat_source_key($url));
        $message=ccat_sync_page($id,$url,10,$ok);
    }
    if(empty($_POST['detail']))wp_send_json_success($message);
    $changed=0;
    if($ok && empty($_POST['doc']) && isset($_POST['kept'])){
        $kept=json_decode(wp_unslash($_POST['kept']),true);
        $state=get_post_meta($id,ccat_source_key($url),true);
        $current=ccat12_index_for((array)$state,$url);
        $confirmed=array_column(array_filter($current['decisions'],static fn($d)=>$d[1]==='keep'),0);
        if(is_array($kept))$changed=count(array_diff(array_filter($kept,'is_string'),$confirmed));
    }
    wp_send_json_success(['ok'=>$ok,'message'=>$message,'changed'=>$changed]);
});
