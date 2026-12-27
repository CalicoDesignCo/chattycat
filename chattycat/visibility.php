<?php
defined('ABSPATH') || exit;

// Never use private exports for public output.
function ccat16_public_text($text) {
    $lines=[];
    foreach(explode("\n",$text) as $line){
        $line=preg_replace_callback('~(?:https?://|//|www\.|mailto:|tel:)[^\s<>()]+~iu',static fn($m)=>ccat16_url_ok($m[0])?$m[0]:'',$line);
        $line=trim(preg_replace('/\(\s*\)/','',$line));
        if($line==='' || ccat_sensitive($line,false) || ccat_protected_request($line) ||
           preg_match('~(?:\b[\w.-]+\.(?:com|org|net|io|co|edu|gov|app|ai|dev)\b|[^\s@]+@[^\s@]+|javascript:|data:|<[^>]+>)~iu',str_replace(ccat_origin(),'',$line)))continue;
        $lines[]=$line;
    }
    return implode("\n\n",$lines);
}
function ccat16_public_reason($url,$pid,$s,$policy) {
    if(!get_option('blog_public'))return 'Site indexing disabled';
    if(!ccat16_marked($url,$pid,$policy))return 'Excluded in Knowledge Base';
    if($reason=ccat18_reason($pid))return $reason;
    if(!ccat16_post_ok($pid,$url))return 'Restricted or unpublished';
    if(!empty($s['error']))return 'Sync failed · '.$s['error'];
    if(empty($s['markdown']))return 'Waiting for verified text';
    if($pid && ($s['revision']??'')!==get_post_field('post_modified_gmt',$pid))return 'Changed · waiting for refresh';
    if(!empty($s['static_md']) && !defined('Calico\PageCache\SETTINGS'))return 'Static verification unavailable';
    if(empty($s['allow_public']) && empty($s['static_md']))return $s['public_reason']??'No verified public copy';
    if(!$policy['auto'] && !isset($policy['md'][ccat16_key($url,$pid)]) && !empty($s['static_md']) &&
       (get_option('ccat_visibility',[])['static'][$pid]??'')!==($s['static_hash']??''))return 'Static text changed · review Markdown selection';
    if(!ccat16_public_text($s['static_md']??$s['markdown']) || !ccat16_public_text(wp_strip_all_tags($pid?get_the_title($pid):($s['title']??''))))return 'No eligible title or text after screening';
    return '';
}
function ccat_public_pages($opts,$all=false,$only=null) {
    $id=ccat_bot_id();$list=[];
    if(!$id || !get_option('blog_public') || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return [];
    $linked=get_post_meta($id,'_ccat_page_ids',true);
    $policy=ccat16_policy();
    foreach(ccat16_all($id) as $url){
        $pid=(int)($linked[$url]??0);$key=$pid?:'u'.hash('sha256',$url);
        if($only!==null && (string)$only!==(string)$key)continue;
        $s=get_post_meta($id,ccat_source_key($url),true);
        if(ccat16_public_reason($url,$pid,$s,$policy))continue;
        $s=ccat18_trim_snapshot($s,ccat18_event($pid));
        $title=ccat16_public_text(wp_strip_all_tags($pid?get_the_title($pid):($s['title']??'')));
        $md=ccat16_public_text($s['static_md']??$s['markdown']??'');
        $md=ccat18_clean_lines($md,'public');
        if(!$md || !$title || ccat18_stale($title,'public'))continue;
        $list[$key]=['url'=>$url,'label'=>$title,'static'=>$s['static_hash']??'','markdown'=>ccat_markdown($url,['title'=>$title,'markdown'=>$md])];
    }
    return $list;
}
function ccat_owns_index($opts) {
    if (empty($opts['index']) || !empty($opts['existing']) || empty($opts['checked'])) return false;
    return !is_file(ABSPATH.'llms.txt') && empty(get_option('wpseo',[])['enable_llms_txt']);
}
function ccat_index_markdown($pages,$opts) {
    $body='# '.wp_strip_all_tags(get_bloginfo('name'))."\n\n## Pages\n\n";
    foreach ($pages as $pid=>$row) {
        $label=str_replace(["\r","\n",'[',']'],[' ',' ','',''],$row['label']);
        $body.='- ['.$label.']('.$row['url'].')';
        if (!empty($opts['pages'])) $body.=' · [Markdown]('.add_query_arg('chattycat_markdown',$pid,home_url('/')).')';
        $body.="\n";
    }
    return $body;
}
function ccat_public_output($opts,$pid=0) {
    if ($pid ? empty($opts['pages']) : !ccat_owns_index($opts)) return '';
    $pages=ccat_public_pages($opts,false,$pid?:null);
    if (!$pages) return '';
    return $pid?($pages[$pid]['markdown']??''):ccat_index_markdown($pages,$opts);
}
add_action('wp_head',function(){
    $opts=get_option('ccat_visibility',[]);
    if (empty($opts['pages']) || !is_singular()) return;
    $pid=get_queried_object_id();
    if ($pid && isset(ccat_public_pages($opts,false,$pid)[$pid]))
        echo '<link rel="alternate" type="text/markdown" href="'.esc_url(add_query_arg('chattycat_markdown',$pid,home_url('/'))).'">'."\n";
});
add_action('template_redirect',function(){
    $markdown=isset($_GET['chattycat_markdown']);
    $path=wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
    if (!$markdown && $path!==wp_parse_url(home_url('/llms.txt'),PHP_URL_PATH)) return;
    $opts=get_option('ccat_visibility',[]);
    if (!$markdown && (!ccat_owns_index($opts) || isset($_GET['ccat_index_probe']))) return;
    $pid=$markdown && is_string($_GET['chattycat_markdown']) && preg_match('/^(?:[1-9][0-9]*|u[a-f0-9]{64})$/D',$_GET['chattycat_markdown'])?$_GET['chattycat_markdown']:0;
    $text=$markdown && !$pid?'':ccat_public_output($opts,$pid);
    if (!$text && !$markdown) return;
    nocache_headers();
    if (!$text) {status_header(404);exit;}
    status_header(200);
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: '.($markdown?'text/markdown':'text/plain').'; charset=UTF-8');
    if ($markdown) header('X-Robots-Tag: noindex');
    if ($_SERVER['REQUEST_METHOD']==='HEAD') exit;
    if (!empty($opts['track'])) {
        global $wpdb;
        $key=$markdown?'ccat_md_requests':'ccat_index_requests';
        add_option($key,0,'',false);
        $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=option_value+1 WHERE option_name=%s",$key));
        wp_cache_delete($key,'options');
    }
    echo $text;exit;
},0);
function ccat_fetch_public_file($url) {
    if (!ccat_valid_source($url,ccat_origin())) return [0,''];
    $res=wp_safe_remote_get($url,['timeout'=>4,'redirection'=>0,'limit_response_size'=>1048577,'headers'=>['Cache-Control'=>'no-cache']]);
    if (is_wp_error($res)) return [0,''];
    $body=wp_remote_retrieve_body($res);
    return [(int)wp_remote_retrieve_response_code($res),strlen($body)>1048576?'':$body];
}
function ccat_sitemap_urls($xml) {
    if (!$xml || stripos($xml,'<!DOCTYPE')!==false || !class_exists('DOMDocument')) return [];
    $dom=new DOMDocument();
    if (!@$dom->loadXML($xml,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) return [];
    $kind=$dom->documentElement->localName;
    if (!in_array($kind,['urlset','sitemapindex'],true)) return [];
    $urls=[];
    foreach ($dom->getElementsByTagName('loc') as $item) {
        $u=trim($item->textContent);
        if (ccat_valid_source($u,ccat_origin()) && !wp_parse_url($u,PHP_URL_QUERY) &&
            !preg_match('~/(?:wp-admin|wp-json|wp-login\.php|wp-content|wp-includes)(/|$)~i',$u) && !ccat_sensitive($u,false)
            && in_array($item->parentNode->localName,['sitemap','url'],true) && !$item->prefix) $urls[]=$u;
        if (count($urls)>=3000) break;
    }
    return [$kind,array_values(array_unique($urls))];
}
function ccat_robot_summary($body,$agent) {
    $group=[];$directives=[];$sawRule=false;
    foreach (preg_split('/\R/',(string)$body) as $line) {
        if (!preg_match('/^\s*(user-agent|allow|disallow):\s*([^#\s]*)/i',$line,$m)) continue;
        if (strtolower($m[1])==='user-agent') {
            if ($sawRule) $group=[];
            $group[]=strtolower($m[2]);$sawRule=false;
        } else {
            $sawRule=true;
            foreach ($group as $name) {
                $directives[$name]??=[];
                if ($m[2]!=='') $directives[$name][]=strtolower($m[1]).' '.$m[2];
            }
        }
    }
    $rules=$directives[strtolower($agent)]??$directives['*']??[];
    return !$rules?'No restrictions found':implode(', ',array_slice($rules,0,5));
}
function ccat_visibility_scan($options) {
    $url=home_url('/llms.txt');
    if (!empty($options['index'])) $url=add_query_arg('ccat_index_probe','1',$url);
    [$status,$body]=ccat_fetch_public_file($url);
    $existing=$status!==404 || is_file(ABSPATH.'llms.txt') || !empty(get_option('wpseo',[])['enable_llms_txt']);
    $probe=$status===200?(stripos($body,'Yoast')!==false?'Existing Yoast index':'Existing response') :
        ($status===404?'No index found':'Could not verify ownership');
    [$code,$robots]=ccat_fetch_public_file(home_url('/robots.txt'));
    $reports=[];
    foreach (['OAI-SearchBot','GPTBot','Googlebot','Bingbot'] as $agent)
        $reports[$agent]=$code===200?ccat_robot_summary($robots,$agent):'HTTP '.($code?:'unavailable');
    preg_match_all('/^sitemap:\s*(https:\/\/\S+)/im',$robots,$links);
    $pages=[];$found='';$partial=false;$reason='';$started=microtime(true);
    foreach (array_unique(array_merge(array_slice($links[1],0,2),[home_url('/sitemap_index.xml'),home_url('/wp-sitemap.xml'),home_url('/sitemap.xml')])) as $map) {
        if (!ccat_valid_source($map,ccat_origin()) || !preg_match('~sitemap[^/?]*\.xml$~i',$map) || microtime(true)-$started>10) continue;
        [$rc,$xml]=ccat_fetch_public_file($map);
        $root=$rc===200?ccat_sitemap_urls($xml):[];
        if (!$root) continue;
        $found=$map;
        if ($root[0]==='urlset') $pages=$root[1];
        else foreach ($root[1] as $i=>$child) {
            if ($i>=12 || microtime(true)-$started>12) {$partial=true;$reason=$i>=12?'Child sitemap limit reached.':'Discovery time limit reached.';break;}
            if (!preg_match('~\.xml$~i',$child)) continue;
            [$rc,$xml]=ccat_fetch_public_file($child);
            $part=$rc===200?ccat_sitemap_urls($xml):[];
            if (($part[0]??'')==='urlset') $pages=array_merge($pages,$part[1]);
            else {$partial=true;$reason='A sitemap could not be read or was too large.';}
            if (count($pages)>=3000) {$partial=true;break;}
        }
        break;
    }
    if(count($pages)>=3000){$partial=true;$reason='URL limit reached.';}
    update_option('ccat_discovery',['checked'=>time(),'probe'=>$probe,'existing'=>$existing,'robots'=>$reports,
        'sitemap'=>$found,'urls'=>array_slice(array_unique($pages),0,3000),'partial'=>$partial,'reason'=>$reason],false);
    if ($existing && !empty($options['index'])) {
        $saved=get_option('ccat_visibility',[]);$saved['index']=false;update_option('ccat_visibility',$saved,false);
    }
}
function ccat_visibility_admin() {
    if (!current_user_can('manage_options')) wp_die('Administrator access required.');
    check_admin_referer('ccat_visibility');
    $o=get_option('ccat_visibility',[]);
    $op=sanitize_key($_POST['operation']??'');
    if ($op==='scan') ccat_visibility_scan($o);
    elseif ($op==='save') {
        if (empty($_POST['complete'])) wp_die('Incomplete request. Reduce the selection and try again.');
        if (!empty($_POST['index'])) ccat_visibility_scan($o);
        $check=get_option('ccat_discovery',[]);
        if (!empty($_POST['index']) && ($check['existing']??true)) wp_die('Existing or unverified llms.txt. ChattyCat will not take ownership.');
        $policy=ccat16_policy();
        if(!$policy['auto'] && !empty($_POST['adopt'])){
            $policy['auto']=true;
            update_option('ccat16_policy',$policy,false);
            if(ccat_site_config()['sync']!=='manual' && !wp_next_scheduled('ccat16_scan'))wp_schedule_single_event(time()+5,'ccat16_scan');
        }
        $o['checked']=$check['checked']??0;
        foreach (['index','pages','live','discover','track'] as $key) $o[$key]=!empty($_POST[$key]);
        update_option('ccat_visibility',$o,false);
    } elseif (in_array($op,['public','private'],true)) {
        $pages=ccat_public_pages($o);
        $text=$op==='public'?ccat_index_markdown($pages,$o)."\n".implode("\n\n",array_column($pages,'markdown')):ccat_private_export(ccat_bot_id());
        nocache_headers();header('Content-Type: text/markdown; charset=UTF-8');
        header('Content-Disposition: attachment; filename="chattycat-'.$op.'.md"');
        echo $text;exit;
    } else wp_die('Unknown operation.');
    wp_safe_redirect(admin_url('admin.php?page=ccat-visibility&'.($op==='scan'?'scanned':'saved').'=1'));exit;
}
add_action('admin_post_ccat_visibility','ccat_visibility_admin');

function ccat_visibility_page() {
    ccat_head('AI Visibility','ccat-visibility');
    $o=get_option('ccat_visibility',[]);$scan=get_option('ccat_discovery',[]);
    $pages=ccat_public_pages($o);
    $missing=array_diff($scan['urls']??[],ccat_pages(ccat_bot_id()));
    $form=static function(){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ccat_visibility">';
        wp_nonce_field('ccat_visibility');
    };
    $form();
    ?>
    <section class="cat-card"><div class="cat-row"><h2>Discovery</h2><button class="button" name="operation" value="scan">Check crawlers and sitemap</button></div>
    <p>Checks public files on this site. Robots rules show declared access. They cannot confirm firewall access, indexing or citations.</p>
    <?php if ($scan): ?>
    <p><strong><?php echo esc_html($scan['probe']); ?></strong> · <?php echo esc_html(ccat_at($scan['checked'],'M j, Y H:i')); ?></p>
    <ul class="cat-list"><?php foreach ($scan['robots'] as $agent=>$rules) echo '<li><b>'.esc_html($agent).'</b><span>'.esc_html($rules).'</span></li>'; ?></ul>
    <p><?php echo esc_html($scan['sitemap']?:'No supported sitemap found'); ?> · <?php echo count($scan['urls']); ?> URLs found <?php echo $scan['partial']?'(partial scan)':''; ?></p>
    <details><summary><?php echo count($missing); ?> URLs outside the knowledge base</summary><p>The next sync checks these against access rules and saved exclusions.</p>
    <textarea readonly rows="6" aria-label="Discovered URLs"><?php echo esc_textarea(implode("\n",$missing)); ?></textarea></details>
    <?php endif; ?></section>
    <section class="cat-card"><h2>Downloads</h2><p>Private downloads include approved FAQs and active document text. Keep them internal. Public downloads contain verified website text. Review exclusions in <a href="<?php echo esc_url(admin_url('admin.php?page=ccat-knowledge')); ?>">Knowledge Base</a>.</p>
    <button class="button" name="operation" value="private">Download full knowledge base</button>
    <button class="button" name="operation" value="public" <?php disabled(!$pages); ?>>Download public Markdown (<?php echo count($pages); ?>)</button>
    <?php if(!$pages)echo '<p>No public copies yet. Run Sync Now in Knowledge Base and check Coverage for reasons.</p>'; ?>
    <p>Requests since tracking began · Markdown <?php echo (int)get_option('ccat_md_requests'); ?> · Index <?php echo (int)get_option('ccat_index_requests'); ?>. Includes human readers. No IP addresses stored.</p></section></form>
    <?php $form(); ?>
    <section class="cat-card"><h2>Access and refresh</h2>
    <p>Publishing is independent of chat visibility. Both publishing options start off. Only selected WordPress pages with a current public snapshot are eligible. Website sync refreshes both libraries.</p>
    <?php foreach (['live'=>'Also queue ordinary pages older than a day for background refresh during chat. With automatic sync, events and specials qualify after 15 minutes. One chat-triggered refresh per site every ten minutes.','pages'=>'Serve selected pages as public Markdown with alternate links','index'=>'Publish /llms.txt when no other service owns it','track'=>'Count public Markdown and index requests'] as $k=>$label): ?>
    <label class="cat-toggle"><input type="checkbox" name="<?php echo esc_attr($k); ?>" value="1" <?php checked(!empty($o[$k]) || ($k==='track' && !isset($o[$k]))); disabled($k==='index' && !empty($scan['existing'])); ?>><?php echo esc_html($label); ?></label>
    <?php endforeach; ?></section>
    <section class="cat-card"><h2>Public Markdown · <?php echo count($pages); ?> ready</h2>
    <?php if(!ccat16_policy()['auto']): ?><label class="cat-toggle"><input type="checkbox" name="adopt" value="1"> Automatically include verified public pages, including future additions. This expands the saved selection and any live publication. Explicit exclusions in Knowledge Base stay excluded.</label><?php endif; ?>
    <p>Use the Markdown checkboxes in Knowledge Base to exclude pages. Google Docs, private instructions, conversations and FAQs stay internal.</p>
    <?php foreach ($pages as $pid=>$row): ?>
    <div class="ccat-publish"><b><?php echo esc_html($row['label']); ?></b>
    <details><summary>Preview Markdown</summary><pre><?php echo esc_html($row['markdown']); ?></pre>
    <?php if (isset($pages[$pid]) && !empty($o['pages'])) echo '<a href="'.esc_url(add_query_arg('chattycat_markdown',$pid,home_url('/'))).'">View public copy</a>'; ?></details></div>
    <?php endforeach; ?>
    <details><summary>Preview saved index</summary><pre><?php echo esc_html(ccat_index_markdown($pages,$o)); ?></pre></details>
    <input type="hidden" name="complete" value="1"><p><button type="submit" class="button button-primary" name="operation" value="save">Save visibility settings</button></p>
    </section></form></div>
    <?php
}
