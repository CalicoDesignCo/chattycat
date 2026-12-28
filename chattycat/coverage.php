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
    $catalog=ccat_public_catalog();$scan=get_option('ccat_discovery',[]);$policy=ccat16_policy();
    $list=[];$selected=array_flip(ccat_pages($bot));$linked=get_post_meta($bot,'_ccat_page_ids',true);
    foreach($catalog as $type=>$g) foreach($g['items'] as $pid=>$row)
        $list[$row['url']]=['title'=>$row['title'],'type'=>$type,'pid'=>$pid];
    $extra=array_diff(array_unique(array_merge($scan['urls']??[],ccat16_all($bot),$policy['extras'])),array_keys($list));
    $archives=ccat262_archives($extra);
    $manual=array_fill_keys(array_map('untrailingslashit',$policy['extras']),true);
    foreach($extra as $url) {
        if(!ccat_valid_source($url,ccat_origin()))continue;
        $source=isset($manual[untrailingslashit($url)])?'Added address':'Sitemap';
        $list[$url]=['title'=>wp_parse_url($url,PHP_URL_PATH),'type'=>$source,'pid'=>0,'archive'=>isset($archives[$url])];
    }
    $counts=array_fill_keys(['Discovered','Selected','Synced','Searchable','Review recommended','Stale','Failed','Empty','Content skipped','Excluded','Pending'],0);
    $age=['daily'=>2,'weekly'=>8,'monthly'=>33,'manual'=>0][ccat_site_config()['sync']]??0;
    foreach($list as $url=>&$row) {
        $expired=ccat18_reason($row['pid']);
        $root=ccat261_branch($row['pid'],$policy);
        $paused=$row['pid']?($root || ccat16_type_excluded($row['pid'],$policy)):(ccat262_urls_off($policy) || (!$policy['archives_on'] && $row['archive']));
        $tags=['Discovered'];$reason=[];$ok=isset($selected[$url]) && !$expired && !$paused;
        $s=(array)get_post_meta($bot,ccat_source_key($url),true);
        $row['public']=get_option('ccat16_blocked',[])[$url]??(ccat16_public_reason($url,$row['pid'],$s,$policy)?:'Verified');
        $row+=['last'=>empty($s['success'])?'Never':ccat_at($s['success']),'sections'=>0,'skip'=>0,'public'=>$s['public_reason']??(!empty($s['allow_public'])?'Eligible for review':'Refresh to check')];
        if(!$ok) {
            $tags[]='Excluded';
            if(isset($policy['quarantine'][$row['pid']?$row['type']:'@urls']))$reason[]='Group in quarantine';
            elseif(!empty($row['archive']) && !$policy['archives_on'])$reason[]='Category, tag or other taxonomy archive skipped automatically';
            elseif(!$row['pid'] && $policy['urls_off'])$reason[]='Additional URLs and sitemap excluded from chat';
            elseif($root)$reason[]=$root===$row['pid']?'This page and all descendants are excluded from chat':'Excluded by parent page #'.$root;
            else $reason[]=$paused?'Post type excluded from chat':($expired?:'Not selected');
        }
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
                        $preview=$rule[2]?'':$lines[$i];
                        $row['review'][$i]=array_merge(array_slice($rule,0,3),[$preview],$index['decisions'][$i]??['','locked']);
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
// Backwards-compatible callback for integrations that render the old screen.
function ccat12_coverage(){ccat_library_page();}
add_action('wp_ajax_ccat12_peek',function(){
    ccat_verify_admin();
    $url=wp_unslash($_POST['url']??'');$id=ccat_bot_id();
    $links=get_post_meta($id,'_ccat_page_ids',true);
    if(!is_string($url) || !in_array($url,ccat_pages($id),true) || (isset($links[$url]) && !ccat_visible_post($links[$url],$url))) wp_send_json_error('Source is unavailable.');
    // Follow the same directory eligibility and complete-page path as the
    // AI's second turn. No provider call, visitor session or outbound fetch.
    [$dest,,,,$rank]=ccat230_directory($id,'',[$url]);
    $key=array_search($url,$dest,true);
    $pages=$key===false?false:ccat230_pages(['bot'=>$id,'dest'=>$dest,'rank'=>$rank],[$key]);
    if(empty($pages['W1']['text']))wp_send_json_error('Unavailable for chat. Check the current page, visibility, event dates and last sync.');
    wp_send_json_success($pages['W1']['text']);
});
function ccat12_performance() {
    ccat_head('Performance & Limits','ccat-limits');
    ccat211_panel();
    $o=get_option('ccat_search_options',[]);$l=ccat12_limits();$c=ccat_site_config();
    ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="cc12-limits">
    <?php wp_nonce_field('ccat12_options'); ?>
    <input type="hidden" name="action" value="ccat12_options">
    <section class="cat-card"><h2>AI-led answers</h2>
    <p>Every question that reaches the model includes the complete eligible directory and synced documents. The model can request complete pages together. Page priority changes their order without excluding other pages.</p>
    <?php ccat_input('seconds','AI time budget (seconds)',$l['seconds'],'number','required min="12" max="45"');
          ccat_toggle('discover','Find an approved booking page when Booking URL is empty',$l); ?>
    <p>The budget covers both model requests. It excludes WordPress startup and the typing animation.</p>
    <p><button class="button button-primary">Save limits</button></p></section></form>
    <section class="cat-card"><h2>Usage and fixed limits</h2>
    <p><?php echo esc_html($c['model'].' · '.$c['limit'].' requests per UTC day'); ?> · <a href="<?php echo esc_url(admin_url('admin.php?page=chattycat')); ?>">Edit daily budget, model and rates</a></p>
    <p>AI-led uses one request for direct replies and two for full-page answers. Both count toward the daily budget. Changed menu images use the same daily budget. Testing shows actual token use and an estimate when rates are saved.</p>
    <?php if(($c['rate_model']??'')===$c['model'] && ($c['rate_in']??'')!=='' && ($c['rate_out']??'')!==''): ?>
    <p><?php echo esc_html(sprintf('Illustrative five-answer conversation at 5,000 input and 200 output tokens per answer · $%.5f before discounts.',5*(5000*(float)$c['rate_in']+200*(float)$c['rate_out'])/1000000)); ?></p><?php endif; ?>
    <ul class="cat-list"><?php foreach([
        'Discovery'=>'12 child sitemaps, 3,000 URLs, 1 MiB per file, roughly 12 seconds. Partial scans are marked.',
        'Refresh'=>'2 MiB per page or document. Website fetch 10 seconds. Static builder verification up to 2 MiB and 16 nested levels. Opt-in live refresh checks one old page every ten minutes.',
        'Search'=>'AI-led sends every eligible title and path, then all approved text for the pages the model requests. No excerpt fallback.',
        'Documents'=>'AI-led sends all eligible synced text. Each synced document can contain up to 256 KiB of plain text. The model must be able to accept the full request.',
        'History'=>'10 recent exchanges or 12,000 bytes. Sensitive turns stop recall. Browser shows up to 100 messages.',
        'Generation'=>'Up to 24 seconds per request within the shared budget. The page answer has a 1,200-token output limit.',
        'Delivery'=>'Questions up to 2,000 bytes, generated answers up to 2,400 bytes, 8 references and 2 visible citations.'
    ] as $name=>$value) echo '<li><b>'.esc_html($name).'</b><span>'.esc_html($value).'</span></li>'; ?></ul></section></div>
    <?php
}
add_action('admin_post_ccat12_options',function(){
    if(!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat12_options');
    $o=get_option('ccat_search_options',[]);
    $seconds=(int)($_POST['seconds']??0);
    if($seconds<12 || $seconds>45)wp_die('Choose an AI time budget of 12 to 45 seconds.');
    $o['ai_seconds']=$seconds;
    $o['discover']=!empty($_POST['discover']);
    update_option('ccat_search_options',$o,false);
    wp_safe_redirect(admin_url('admin.php?page=ccat-limits&saved=1'));exit;
});
