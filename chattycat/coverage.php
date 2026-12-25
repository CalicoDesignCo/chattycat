<?php
defined('ABSPATH') || exit;

// Private responses are never exported. Select only text that exists in both a static
// published WordPress source and anonymous visible content, verified independently of the cache status.
function ccat12_editor_blocks($nodes,$depth=0) {
    if(!is_array($nodes) || $depth>16) return '';
    $html='';
    foreach($nodes as $node) {
        if(!is_array($node)) continue;
        $settings=$node['settings']??[];
        if(!is_array($settings) || !empty($settings['__dynamic__']) || !empty($settings['display_conditions']) ||
            !empty($settings['_elementor_display_conditions']) || !empty($settings['visibility'])) continue;
        $key=match($node['widgetType']??'') {'heading'=>'title','text-editor'=>'editor',default=>''};
        if($key && is_string($settings[$key]??null)) $html.='<div>'.$settings[$key].'</div>';
        if(!empty($node['elements'])) $html.=ccat12_editor_blocks($node['elements'],$depth+1);
    }
    return $html;
}
function ccat12_public_snapshot($response,$visible,$pid,&$s) {
    unset($s['static_md'],$s['static_hash']);
    $headers=static fn($k)=>implode(', ',(array)wp_remote_retrieve_header($response,$k));
    $robots=$headers('x-robots-tag');
    $private=preg_match('/\b(?:private|no-store)\b/i',$headers('cache-control'));
    $s['allow_public']=false;$s['public_reason']='Visibility restrictions';
    if(!$visible || preg_match('/\b(?:noindex|none|nosnippet)\b/i',$robots)) return;
    if(!$private) {$s['allow_public']=true;$s['public_reason']='Verified public copy';return;}
    $s['public_reason']='Private response';
    if(!$pid || !defined('Calico\\PageCache\\SETTINGS') ||
        !get_option('blog_public') || get_post_meta($pid,'_yoast_wpseo_meta-robots-noindex',true)==='1') return;
    $s['public_reason']='No matching public editor text';
    $raw=(string)get_post_field('post_content',$pid,'raw');
    $builder=get_post_meta($pid,'_elementor_data',true);
    if(is_string($builder) && $builder!=='' && strlen($builder)<=2097152) {
        // Do not execute widgets, shortcodes or dynamic tags. Use only literal editor text present on both sides.
        $raw=ccat12_editor_blocks(json_decode($builder,true));
    }
    if(!trim($raw)) return;
    $raw=preg_replace('~<!--.*?-->~s','',$raw);
    $raw=strip_shortcodes($raw);
    try {[$ignore,$md]=ccat_clean_html('<html><body><main>'.$raw.'</main></body></html>');}
    catch(Throwable $e) {return;}
    $allow=[];
    foreach(explode("\n",$md) as $line) {
        $plain=trim(preg_replace('/^#{1,6}\s+/','',trim($line)));
        if(strlen($plain)<4 || strlen($plain)>1900 || ccat_sensitive($plain) || ccat_protected_request($plain)
            || preg_match('~(?:https?:|mailto:|tel:|\[|\]|\{|\}|<|>|@|nonce|session|password|cookie|_fbp)~i',$plain)) continue;
        $allow[$plain]=true;
    }
    $out=[];
    foreach(explode("\n",$s['markdown']) as $line) {
        $plain=trim(preg_replace('/^#{1,6}\s+/','',trim($line)));
        if(isset($allow[$plain])) $out[$plain]=$plain;
    }
    if(!$out) return;
    $s['static_md']=implode("\n\n",$out);
    $s['static_hash']=hash('sha256',$pid.'|'.get_post_field('post_title',$pid,'raw').'|'.$s['static_md']);
    $s['public_reason']='Calico · verified static text';
}
function ccat12_inventory($bot) {
    $catalog=ccat_public_catalog();$scan=get_option('ccat_discovery',[]);
    $list=[];$selected=array_flip(ccat_pages($bot));$linked=get_post_meta($bot,'_ccat_page_ids',true);
    foreach($catalog as $type=>$g) foreach($g['items'] as $pid=>$row)
        $list[$row['url']]=['title'=>$row['title'],'type'=>$type,'pid'=>$pid];
    foreach(array_merge($scan['urls']??[],ccat16_all($bot)) as $url) {
        if(!ccat_valid_source($url,ccat_origin())) continue;
        $list[$url]??=['title'=>wp_parse_url($url,PHP_URL_PATH),'type'=>isset($selected[$url])?'Additional URL':'Sitemap','pid'=>0];
    }
    $counts=array_fill_keys(['Discovered','Selected','Synced','Searchable','Review recommended','Stale','Failed','Empty','Content skipped','Excluded','Pending'],0);
    $age=['daily'=>2,'weekly'=>8,'monthly'=>33,'manual'=>0][ccat_site_config()['sync']]??0;
    foreach($list as $url=>&$row) {
        $tags=['Discovered'];$reason=[];$ok=isset($selected[$url]);
        $s=(array)get_post_meta($bot,ccat_source_key($url),true);
        $row['public']=get_option('ccat16_blocked',[])[$url]??(ccat16_public_reason($url,$row['pid'],$s,ccat16_policy())?:'Verified');
        $row+=['last'=>empty($s['success'])?'Never':ccat_at($s['success']),'sections'=>0,'skip'=>0,'public'=>$s['public_reason']??(!empty($s['allow_public'])?'Eligible for review':'Refresh to check')];
        if(!$ok) {$tags[]='Excluded';$reason[]='Not selected';}
        else {
            $tags[]='Selected';
            if(!empty($s['error'])) {$tags[]='Failed';$reason[]=$s['error'];}
            elseif(!empty($s['success'])) $tags[]='Synced';
            elseif(empty($s['text'])) {$tags[]='Pending';$reason[]='Waiting for first sync';}
            $pid=$linked[$url]??0;
            if(($pid && !ccat_visible_post($pid,$url)) || ccat_sensitive($url,false)) {
                $tags[]='Content skipped';$reason[]='Removed, restricted or changed address';
            } elseif(!empty($s['text'])) {
                $index=ccat12_index_for($s,$url);
                if($index['pending'])$tags[]='Review recommended';
                if($index['flags']){
                    $lines=explode("\n",$s['text']);
                    foreach($index['flags'] as $i=>$rule){
                        $preview=$rule[2]?'':wp_html_excerpt(ccat16_filename($lines[$i]),550,'…');
                        $row['review'][$i]=array_merge($rule,[$preview],$index['decisions'][$i]??['','locked']);
                    }
                }
                $row['sections']=count($index['lines']);$row['skip']=$index['skipped'];
                if($row['sections']) $tags[]='Searchable';
                if(!$row['sections'] || $row['skip']) {
                    $tags[]='Content skipped';
                    $reason[]='Some text was withheld or skipped';
                }
                if(!empty($s['error']) || ($age && ($s['success']??0)<time()-$age*DAY_IN_SECONDS) ||
                    ($pid && ($s['revision']??'')!==get_post_field('post_modified_gmt',$pid))) {
                    $tags[]='Stale';$reason[]='Using the last available copy';
                }
                if(empty($s['index'])) $reason[]='Previous copy indexed on demand';
            } elseif(!in_array('Pending',$tags,true)) {$tags[]='Empty';$reason[]='No readable text';}
        }
        $row['tags']=$tags;$row['reason']=implode(' · ',$reason);
        foreach($tags as $tag) $counts[$tag]++;
    }
    unset($row);
    return [$list,$counts,$catalog,$scan];
}
function ccat12_coverage() {
    ccat_head('Knowledge coverage','ccat-coverage');
    $id=ccat_bot_id();[$list,$counts,$catalog,$scan]=ccat12_inventory($id);
    $options=get_option('ccat_search_options',[]);
    $choices=[0=>'Normal',1=>'High',-1=>'Low'];
    ?>
    <section class="cat-card">
    <div class="cat-row"><h2>What can the assistant find?</h2><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ccat-knowledge')); ?>">Select or sync pages</a></div>
    <p>Counts overlap. Searchable means at least one usable passage, including any last good copy. Public Markdown is a separate choice.</p>
    <details><summary>Import site-specific review decisions</summary><p>Only matching website passages can change. This does not publish Markdown.</p>
    <input type="file" id="cc16-import" accept=".json"><button type="button" class="button" id="cc16-apply">Apply matching decisions</button></details>
    <div class="cc12-counts"><?php foreach($counts as $k=>$v) echo '<button type="button" data-count="'.esc_attr($k).'" aria-pressed="'.($k==='Discovered'?'true':'false').'"><strong>'.(int)$v.'</strong>'.esc_html($k).'</button>'; ?></div>
    <p><?php echo esc_html(empty($scan['sitemap'])?'Sitemap not verified. Run discovery under AI Visibility.':('Sitemap · '.count($scan['urls']).' URLs'.(!empty($scan['partial'])?' · Partial scan. '.($scan['reason']??'A time, file or URL limit was reached.'):' · Checked '.ccat_at($scan['checked'])))); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ccat-visibility')); ?>">AI Visibility</a></p>
    <p><?php echo count(array_filter(explode("\n",get_post_field('post_content',$id,'raw')))); ?> FAQ lines · <?php echo count(ccat_docs($id)); ?> active Google Docs. Review their sync details in Knowledge Base. Stale flags use the modified date, failed refreshes or the scheduled interval plus a grace period.</p>
    </section>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('ccat12_weights'); ?>
    <input type="hidden" name="action" value="ccat12_weights">
    <section class="cat-card"><div class="cat-row"><h2>Page priorities</h2><button type="submit" class="button button-primary">Save priorities</button></div>
    <p>Adjust the order of relevant sources. Low priority pages remain searchable.</p>
    <details><summary>Set priorities by post type or topic</summary><div class="cat-grid">
    <?php foreach($catalog as $type=>$group) ccat_select('types['.$type.']',$group['label'],$options['types'][$type]??0,$choices); ?>
    </div><label>Topics · one topic and preferred path prefix per line<textarea name="topics" rows="3" maxlength="3000" placeholder="reservations | /book-online/"><?php echo esc_textarea($options['topics']??''); ?></textarea></label></details>
    <div class="cat-row cc12-filter"><input type="search" id="cc12-filter" placeholder="Find a title, path or type" aria-label="Filter coverage"><span id="cc12-shown" role="status"></span></div>
    <div class="cc161-tools" id="cc161-tools" hidden>
        <label><input type="checkbox" id="cc161-all"> Select all in view</label>
        <span id="cc161-selected" role="status"></span>
        <button class="button" type="button" data-batch="skip" disabled>Save and skip selected</button>
        <button class="button button-primary" type="button" data-batch="keep" disabled>Save and add selected for bot</button>
        <small>Adding passages refreshes each affected page. Only visible selections are saved.</small>
    </div>
    <div id="cc161-result" class="cc161-notice" role="status" hidden></div>
    <div id="cc12-pages">
    <?php foreach($list as $url=>$row):$hash=md5($url);$selected=in_array('Selected',$row['tags'],true); ?>
    <div class="cc12-page" data-flags="<?php echo esc_attr(implode('|',$row['tags'])); ?>" data-url="<?php echo esc_attr($url); ?>">
    <div class="cc161-source"><?php if(!empty($row['review']) && array_filter($row['review'],static fn($r)=>!$r[2])): ?>
    <input class="cc161-check" type="checkbox" data-review-page aria-label="<?php echo esc_attr('Select reviewable passages on '.$row['title']); ?>">
    <?php endif; ?><b><?php echo esc_html($row['title']); ?></b><small><?php echo esc_html($row['type'].' · '.$url); ?></small>
    <small><?php echo esc_html(implode(' · ',array_slice($row['tags'],1)).' · '.$row['sections'].' passages · '.$row['skip'].' skipped'); ?></small>
    <small><?php echo esc_html('Last success · '.$row['last'].' · Markdown · '.$row['public']); ?></small>
    <?php if($row['reason']) echo '<small class="cc12-note">'.esc_html($row['reason']).'</small>'; ?>
    <?php ccat16_review_list($row,$url); ?><div class="cc12-preview" role="status"></div></div>
    <?php if($selected): ccat_select('weights['.$hash.']','Priority',$options['weights'][$hash]??0,$choices); ?>
    <div><?php if(in_array('Searchable',$row['tags'],true)): ?><button type="button" class="button" data-peek>Preview</button> <?php endif; ?><button type="button" class="button" data-again>Sync page</button></div>
    <?php else: ?><a href="<?php echo esc_url(admin_url('admin.php?page=ccat-knowledge')); ?>">Review selection</a><?php endif; ?>
    </div><?php endforeach; ?></div><input type="hidden" name="complete" value="1">
    <p><button class="button button-primary">Save priorities</button></p></section></form></div>
    <?php
}
add_action('wp_ajax_ccat12_peek',function(){
    ccat_verify_admin();
    $url=wp_unslash($_POST['url']??'');$id=ccat_bot_id();
    $links=get_post_meta($id,'_ccat_page_ids',true);
    if(!is_string($url) || !in_array($url,ccat_pages($id),true) || (isset($links[$url]) && !ccat_visible_post($links[$url],$url))) wp_send_json_error('Source is unavailable.');
    $s=(array)get_post_meta($id,ccat_source_key($url),true);
    $lines=explode("\n",$s['text']??'');
    wp_send_json_success(ccat16_filename(implode("\n\n",array_intersect_key($lines,ccat12_index_for($s,$url)['lines']))));
});
add_action('admin_post_ccat12_weights',function(){
    if(!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat12_weights');
    if(empty($_POST['complete'])) wp_die('Form incomplete. No priorities saved.');
    $o=get_option('ccat_search_options',[]);
    foreach(['types','weights'] as $key) {
        $o[$key]=[];
        foreach((array)($_POST[$key]??[]) as $k=>$v) if(in_array($v,['-1','1'],true)) $o[$key][sanitize_key($k)]=(int)$v;
    }
    $o['topics']=wp_html_excerpt(sanitize_textarea_field(wp_unslash($_POST['topics']??'')),3000);
    update_option('ccat_search_options',$o,false);
    wp_safe_redirect(admin_url('admin.php?page=ccat-coverage&saved=1'));exit;
});

function ccat12_performance() {
    ccat_head('Performance & Limits','ccat-limits');
    $o=get_option('ccat_search_options',[]);$l=ccat12_limits();$c=ccat_site_config();
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="cc12-limits">
    <?php wp_nonce_field('ccat12_options'); ?>
    <input type="hidden" name="action" value="ccat12_options">
    <section class="cat-card"><h2>Search the full library</h2>
    <p>Every mode ranks all eligible pages. Larger evidence windows can increase response time and token cost. Balanced is the default.</p>
    <div class="cc12-modes"><?php foreach(['economy'=>'Economy','balanced'=>'Balanced','thorough'=>'Thorough','custom'=>'Custom'] as $k=>$label): ?>
    <label><input type="radio" name="preset" value="<?php echo $k; ?>" data-budget="<?php echo esc_attr(wp_json_encode(ccat12_presets()[$k]??[])); ?>" <?php checked($l['preset'],$k); ?>><?php echo $label; ?></label>
    <?php endforeach; ?></div>
    <div class="cat-grid">
    <?php foreach(['passages'=>['Excerpts per search',4,50],'bytes'=>['Website evidence per search (bytes)',4000,60000],'directory'=>['Suggested page titles',5,200],'pages'=>['Extra page requests in one lookup',1,8],'seconds'=>['AI time budget (seconds)',12,45]] as $k=>$row)
        ccat_input($k,$row[0],$l[$k],'number','required data-window min="'.$row[1].'" max="'.$row[2].'"'); ?>
    </div>
    <?php ccat_toggle('retry','Allow one extra search across the whole library when the first result is weak',$l);
          ccat_toggle('discover','Find an approved booking page when Booking URL is empty',$l); ?>
    <p>Large numbers increase context, not coverage. An extra lookup can add a second evidence window. Its single request can read several suggested pages or issue a new search. A time or daily budget can prevent verification, in which case an unchecked draft is withheld.</p>
    <label>Related terms · one group per line<textarea name="aliases" rows="5" maxlength="4000" placeholder="group dining | private event | party room"><?php echo esc_textarea($o['aliases']??''); ?></textarea></label>
    <p><button class="button button-primary">Save search limits</button></p></section></form>
    <section class="cat-card"><h2>Usage and fixed limits</h2>
    <p><?php echo esc_html($c['model'].' · '.$c['limit'].' requests per UTC day'); ?> · <a href="<?php echo esc_url(admin_url('admin.php?page=chattycat')); ?>">Edit daily budget, model and rates</a></p>
    <p>Local actions use zero requests. A generated answer can use up to four, including a second search and review after an unsupported draft. Only one additional search is allowed. Testing a comparison can add up to two more. The Testing page shows actual input and output tokens plus a cost estimate when model rates are saved.</p>
    <?php if(($c['rate_model']??'')===$c['model'] && ($c['rate_in']??'')!=='' && ($c['rate_out']??'')!==''): ?>
    <p><?php echo esc_html(sprintf('Illustrative five-answer conversation at 5,000 input and 200 output tokens per answer · $%.5f before discounts.',5*(5000*(float)$c['rate_in']+200*(float)$c['rate_out'])/1000000)); ?></p><?php endif; ?>
    <ul class="cat-list"><?php foreach([
        'Discovery'=>'12 child sitemaps, 3,000 URLs, 1 MiB per file, roughly 12 seconds. Partial scans are marked.',
        'Refresh'=>'2 MiB per page or document. Website fetch 10 seconds. Static builder verification up to 2 MiB and 16 nested levels. Opt-in live refresh checks one old page every ten minutes.',
        'Search'=>'All usable pages. Long passages use the best matching excerpt near 1,400 bytes. FAQ text up to 32 KB.',
        'Documents'=>'8 matching passages across active documents, first 32 terms. Lines over 1,000 bytes or restricted text are omitted.',
        'History'=>'10 recent exchanges or 12,000 bytes. Sensitive turns stop recall. Browser shows up to 100 messages.',
        'Generation'=>'1,200 output tokens per draft. First request up to 24 seconds, additional search up to 18 seconds. Review up to 600 tokens and 12 seconds within the AI budget.',
        'Delivery'=>'Questions up to 2,000 bytes, generated answers up to 2,400 bytes, 8 references and 2 visible citations.'
    ] as $name=>$value) echo '<li><b>'.esc_html($name).'</b><span>'.esc_html($value).'</span></li>'; ?></ul></section></div>
    <?php
}
add_action('admin_post_ccat12_options',function(){
    if(!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat12_options');
    $o=get_option('ccat_search_options',[]);
    $preset=sanitize_key($_POST['preset']??'');
    if(!in_array($preset,['custom','economy','balanced','thorough'],true)) wp_die('Select a search mode.');
    $o['preset']=$preset;
    foreach(['passages','bytes','directory','pages','seconds'] as $k) $o[$k]=absint($_POST[$k]??0);
    foreach(['retry','discover'] as $k) $o[$k]=!empty($_POST[$k]);
    $o['aliases']=wp_html_excerpt(sanitize_textarea_field(wp_unslash($_POST['aliases']??'')),4000);
    if(ccat_sensitive($o['aliases'])) wp_die('Remove private information from related terms.');
    update_option('ccat_search_options',$o,false);
    wp_safe_redirect(admin_url('admin.php?page=ccat-limits&saved=1'));exit;
});
