<?php
defined('ABSPATH') || exit;

// Only the canonical WordPress home host establishes the business boundary.
// Never derive a registrable domain by taking the last two labels.
function ccat280_domain(){
    $host=strtolower((string)wp_parse_url(ccat_origin(),PHP_URL_HOST));
    $host=preg_replace('/^www\./','',$host);
    return str_contains($host,'.') && filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)
        && !filter_var($host,FILTER_VALIDATE_IP) ? $host : '';
}
function ccat280_url($url,$automatic=true) {
    if(!is_string($url) || strlen($url)>2048 || !preg_match('~^https://([a-z0-9.-]+)([/?#].*)?$~iD',$url,$match))return '';
    $base=ccat280_domain();$host=strtolower($match[1]);
    if(!$base || !str_contains($host,'.') || !filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)
        || str_ends_with($host,'.') || filter_var($host,FILTER_VALIDATE_IP) || preg_match('/\.(?:[0-9]+|0x[\da-f]+|local|internal|localhost)$/iD',$host)
        || $host===wp_parse_url(ccat_origin(),PHP_URL_HOST))return '';
    $official=str_ends_with($host,'.'.$base);
    if(!$official && ($automatic || ($host!==$base && str_contains($host,$base))))return '';
    // Keep path, query and fragment exact. Reject ambiguous browser rewrites and private URLs.
    $tail=$match[2]??'';
    if(!str_starts_with($tail,'/'))$tail='/'.$tail;
    $url='https://'.$host.$tail;
    if(strlen($url)>2048 || !filter_var($url,FILTER_VALIDATE_URL) || preg_match('~[\x00-\x20\x7f<>"\x27\x60\\\\]|%(?![a-f0-9]{2})~i',$tail))return '';
    $decoded=rawurldecode($tail);
    // A public login path can be approved, but never relax the check on query
    // values, admin paths, reset links or credentials. Only exempt whole segments.
    $path=substr($decoded,0,strcspn($decoded,'?#'));
    $screen=preg_replace('~(?<=/)(?:log[ -]?in|sign[ -]?in)(?=/|$)~i','portal',$path).substr($decoded,strlen($path));
    if(preg_match('~[\x00-\x1f\x7f\\\\]|(?:^|/)\.{1,2}(?:/|[?#]|$)|(?:^|/)(?:wp-admin|wp-login\.php|wp-json|wp-includes|logout|reset-password)(?:/|[?#]|$)|[?&#](?:_?wpnonce|nonce|token|access_token|auth|password|signature|session|api_key|key|secret|redirect(?:_uri|_to)?|return_url)=~i',$decoded)
        || ccat_sensitive($decoded) || ccat_protected_request($screen)
        || preg_match('~(?:^|/)(?:admin|staff|administrator|wp-admin|wp-login|backend|cpanel)(?:/|[?#]|$)~i',$decoded)
        || ($screen!==$decoded && preg_match('~(?:^|/)(?:wordpress|employee|internal|management|dashboard)(?:/|[?#]|$)|[?&#](?:code|state|otp|ticket|redirect_url|next|return_to)=~i',$decoded)))return '';
    return $url;
}
function ccat280_label($value){
    $label=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags((string)$value)));
    if(preg_match('~^(?:(?:customer|client|member|patient) )?(?:log[ -]?in|sign[ -]?in)(?: (?:here|now))?$~iD',$label))return $label;
    if($label==='' || strlen($label)>350 || preg_match('~(?:https?://|www\.|[\x00-\x1f\x7f])~i',$label)
        || ccat_sensitive($label) || ccat_protected_request($label) || (ccat16_classify($label)[2]??false))return '';
    return $label;
}
// Read anchors from this HTML response only. No network access or link following.
function ccat280_anchors($xpath) {
    $links=[];
    foreach($xpath->query('//a[@href]') as $a){
        $url=ccat280_url(trim($a->getAttribute('href')));
        if(!$url || $a->hasAttribute('download') || preg_match('/\b(?:ugc|sponsored)\b/i',$a->getAttribute('rel')))continue;
        if($xpath->query('ancestor-or-self::*[@hidden or @inert or @data-nosnippet or @aria-hidden="true" or @aria-disabled="true" or self::template or self::script or self::style or self::noscript or self::form or self::textarea or @id="comments"]',$a)->length)continue;
        for($node=$a;$node instanceof DOMElement;$node=$node->parentNode){
            if(preg_match('/(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*hidden)/i',$node->getAttribute('style'))
                || preg_match('/\b(?:cgr-reviews|comments-area|comment-list|comment-content|wp-block-comments|wp-block-comment-content)\b/i',$node->getAttribute('class')))continue 2;
        }
        $raw=trim($a->textContent) ?: ($a->getAttribute('aria-label') ?: ($a->getAttribute('title') ?: $xpath->evaluate('string(.//img/@alt)',$a)));
        $label=ccat280_label($raw);
        if($raw!=='' && !$label && trim($raw)!==$url)continue;
        // Prefer a text button over a preceding unlabeled thumbnail to the same URL.
        if(empty($links[$url]))$links[$url]=$label;
    }
    return $links;
}
// Categories describe approved destinations. The portal always uses the single
// existing portal setting so its URL stays outside the model's outbound links.
function ccat287_link_types(){
    return [
        'general'=>'General', 'portal'=>'Customer Portal', 'reviews'=>'Reviews',
        'social_media'=>'Social Media', 'reservations'=>'Reservations',
        'gift_cards'=>'Gift Cards', 'online_ordering'=>'Online Ordering',
    ];
}
function ccat287_link_type($rules,$url){
    if(($rules['portal']['url']??'')===$url)return 'portal';
    $type=$rules['items'][$url]['type']??'general';
    return is_string($type) && $type!=='portal' && isset(ccat287_link_types()[$type])?$type:'general';
}
function ccat287_type_field($type,$portalSet,$inactive=false){
    ?>
    <label class="cc287-type">Link Type
        <select name="link_type" required>
            <?php foreach(ccat287_link_types() as $key=>$label): ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($key,$type); ?>
                    <?php disabled($key==='portal' && $type!=='portal' && ($portalSet || $inactive)); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php
}
function ccat280_policy($id){
    $rules=get_post_meta($id,'_ccat280_links',true);
    return (is_array($rules)?$rules:[])+['auto'=>true,'items'=>[]];
}
// Automatic entries live with their source snapshots. Intersect with currently
// selected, readable pages on every use, including after edits and removals.
function ccat280_catalog($id,$pages=null){
    if(!$id || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return [];
    $rules=ccat280_policy($id);
    $rows=[];$ids=(array)get_post_meta($id,'_ccat_page_ids',true);
    foreach(($pages??ccat_pages($id)) as $source){
        $s=get_post_meta($id,ccat_source_key($source),true);
        $pid=(int)($ids[$source]??0);
        if(empty($s['anchors']) || empty($s['allow_public']) || ($s['source_url']??'')!==$source
            || ($pages===null && (!ccat230_readable($id,$source,$pid) || ccat18_reason($pid))))continue;
        foreach($s['anchors'] as $url=>$label){
            if(ccat280_url($url)!==$url)continue;
            $rows[$url]['refs'][$source]=$label;
            if(empty($rows[$url]['label']) && $label!=='')$rows[$url]['label']=$label;
        }
    }
    foreach($rules['items'] as $url=>$rule){
        if(ccat280_url($url,false)!==$url || (!isset($rows[$url]) && empty($rule['manual']) && empty($rule['revoked'])))continue;
        $rows[$url]??=[];
    }
    foreach($rows as $url=>&$row){
        $rule=$rules['items'][$url]??[];
        $row+=['refs'=>[],'label'=>wp_parse_url($url,PHP_URL_HOST).rtrim(wp_parse_url($url,PHP_URL_PATH),'/')];
        $row['label']=$rule['label']??$rule['previous']??$row['label'];
        $row['type']=ccat287_link_type($rules,$url);
        $row['manual']=!empty($rule['manual']);
        $row['status']=!empty($rule['revoked'])?'Revoked':($row['manual']?'Manual':($rules['auto']?'Automatic':'Paused'));
        $row['active']=in_array($row['status'],['Manual','Automatic'],true);
    }
    unset($row);
    return $rows;
}
function ccat280_active($id,$pages=null){
    $out=[];
    foreach(ccat280_catalog($id,$pages) as $url=>$row)if($row['active'])$out[$url]=$row['label'];
    return $out;
}
function ccat280_titles($id,$answer){
    $titles=ccat12_titles($id,$answer);
    foreach(explode("\n",$answer) as $url){
        if(!str_starts_with($url,'https://') || ccat280_url($url,false)!==$url)continue;
        $approved??=ccat280_active($id);
        if(isset($approved[$url]))$titles[$url]=$approved[$url];
    }
    return $titles;
}
// A destination is a reference to the current approval, never a second grant.
// The model sees only the portal action name. Keep the URL out of outbound IDs.
function ccat281_portal($id,$active=null){
    $portal=ccat280_policy($id)['portal']??[];
    $url=$portal['url']??'';
    if(!$url || !isset(($active??ccat280_active($id))[$url]))return [];
    return ['customer_portal'=>['href'=>$url,'label'=>$portal['label']]];
}
function ccat281_widget_routes($id,$config,$active=null,$preview=false){
    $routes=ccat_action_routes($config)+['portal'=>ccat281_portal($id,$active)];
    // The isolated preview removes the parent contact UI to prevent submissions.
    // Offer only the saved public web link directly. Never start a call or email here.
    if($preview && isset($routes['human']['contact_team'])){
        $link=ccat_booking_url(ccat_contact_link($config));
        if(!ccat_form_ready($config) && $link)$routes['human']['contact_team']['href']=$link;
        else $routes['human']['contact_team']['previewOnly']=true;
    }
    return $routes;
}
function ccat281_panel($rows,$portal){
    $selected=$portal['url']??'';
    $available=$selected!=='' && !empty($rows[$selected]['active']);
    ?>
    <section class="cat-card cc280">
        <div class="cat-row"><h2>Customer Portal</h2>
            <strong class="cc280-status <?php echo $available?'is-active':''; ?>"><?php echo $available?'Active':'Contact fallback'; ?></strong>
        </div>
        <p>Choose an approved public sign-in page. Visitors asking where to sign in get this button immediately. Sign-in trouble goes to your contact option. ChattyCat never accesses an account.</p>
        <?php if($selected && !$available): ?>
            <p><strong>Unavailable</strong> · <?php echo esc_html($selected); ?>. Restore its approval, choose a different link or clear the selection.</p>
        <?php endif; ?>
        <?php ccat280_form(); ?>
        <div class="cc280-add">
            <label>Approved link<select name="destination">
                <option value="">None · use the contact option</option>
                <?php foreach($rows as $url=>$row): if(!$row['active'])continue; ?>
                    <option value="<?php echo esc_attr($url); ?>" <?php selected($selected,$url); ?>><?php echo esc_html($row['label'].' · '.$url); ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Button label<input name="label" type="text" maxlength="120" value="<?php echo esc_attr($portal['label']??'Customer Portal'); ?>"></label>
            <button class="button button-primary" name="operation" value="portal">Save portal</button>
        </div></form>
        <p>If your portal isn’t listed, add its exact public HTTPS link above first. Use a permanent address without credentials or session data.</p>
    </section>
    <?php
}
function ccat280_change($id,$op,$url='',$label='',$type=null){
    if($type!==null && (!is_string($type) || !isset(ccat287_link_types()[$type])))return false;
    if(!$id || get_post_meta($id,'_ccat_origin',true)!==ccat_origin())return false;
    $old=get_post_meta($id,'_ccat280_links',true);
    $rules=ccat280_policy($id);
    if(in_array($op,['enable','disable'],true))$rules['auto']=$op==='enable';
    elseif($op==='portal'){
        if($url==='')unset($rules['portal']);
        else{
            $clean=ccat280_label($label);
            if(!$clean || !isset(ccat280_active($id)[$url]))return false;
            unset($rules['items'][$url]['type']);
            $rules['portal']=['url'=>$url,'label'=>$clean];
        }
    }else{
        $url=ccat280_url(trim($url),false);
        if(!$url)return false;
        $row=ccat280_catalog($id)[$url]??null;
        if(!$row && $op!=='add')return false;
        $item=$rules['items'][$url]??[];
        switch($op){
            case 'add':
            case 'edit':
                $clean=ccat280_label($label);
                if(!$clean)return false;
                if($op==='add'){
                    if(!empty($item['revoked']))return false;
                    $item['manual']=true;
                }
                // Old forms may omit the type. Changing a type alone never grants
                // approval, and adding a duplicate must not clear the login route.
                if($type!==null){
                    $portal=$rules['portal']['url']??'';
                    if($type==='portal'){
                        if($portal!=='' && $portal!==$url)return false;
                        if($portal!==$url){
                            if($op==='edit' && !$row['active'])return false;
                            $rules['portal']=['url'=>$url,'label'=>$clean];
                        }elseif($rules['portal']['label']===($row['label']??'')){
                            $rules['portal']['label']=$clean;
                        }
                    }elseif($portal===$url){
                        if($op!=='edit')return false;
                        unset($rules['portal']);
                    }
                    if(in_array($type,['general','portal'],true))unset($item['type']);
                    else $item['type']=$type;
                }
                $item['label']=$clean;
                break;
            case 'revoke':
                $item['revoked']=true;
                $item['previous']=$row['label'];
                break;
            case 'restore':
                unset($item['revoked'],$item['previous']);
                break;
            case 'unpin':
                unset($item['manual']);break;
            default:return false;
        }
        if($item)$rules['items'][$url]=$item;
        else unset($rules['items'][$url]);
    }
    if($old===$rules)return true;
    return $old===''?(bool)add_post_meta($id,'_ccat280_links',wp_slash($rules),true)
        :(bool)update_post_meta($id,'_ccat280_links',wp_slash($rules),$old);
}
add_action('admin_post_ccat280_links',static function(){
    if(!current_user_can('manage_options'))wp_die('Administrator access required.');
    check_admin_referer('ccat280_links');
    $fields=wp_unslash($_POST);
    if(($fields['operation']??'')==='portal' && !isset($fields['destination']))wp_die('Missing portal selection.');
    foreach(['operation','destination','label','link_type'] as $key)if(!is_string($fields[$key]??''))wp_die('Invalid link field.');
    $op=$fields['operation']??'';
    $type=in_array($op,['add','edit'],true)?($fields['link_type']??null):null;
    $ok=ccat280_change(ccat_bot_id(),$op,$fields['destination']??'',$fields['label']??'',$type);
    wp_safe_redirect(admin_url('admin.php?page=ccat-knowledge&view=links&'.($ok?'saved=1':'link_error=1')));
    exit;
});
function ccat280_form($url=''){
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce('ccat280_links')).'">';
    echo '<input type="hidden" name="action" value="ccat280_links">';
    if($url!=='')echo '<input type="hidden" name="destination" value="'.esc_attr($url).'">';
}
function ccat280_nav($links){
    $home=admin_url('admin.php?page=ccat-knowledge');
    echo '<nav class="cc280-nav" aria-label="Knowledge Base"><a '.(!$links?'aria-current="page" ':'').'href="'.esc_url($home).'">Sources</a><a '.($links?'aria-current="page" ':'').'href="'.esc_url($home.'&view=links').'">Approved Links</a></nav>';
}
function ccat280_screen($id){
    $rows=ccat280_catalog($id);
    $policy=ccat280_policy($id);
    $auto=$policy['auto'];
    $portal=$policy['portal']??[];
    $types=ccat287_link_types();
    $counts=array_count_values(array_column($rows,'type'));
    $total=count(array_filter($rows,static fn($row)=>$row['active']));
    $ids=(array)get_post_meta($id,'_ccat_page_ids',true);
    if(isset($_GET['link_error']))echo '<div class="notice notice-error inline"><p>Could not save this link. Use a public HTTPS address outside this site and a short label. Choose a listed type and restore a revoked link before adding it again. Use the Customer Portal panel to switch sign-in links.</p></div>';
    ?>
    <section class="cat-card cc280">
        <div class="cat-row"><h2>Approved Links</h2><strong><?php echo (int)$total; ?> active</strong></div>
        <p>These destinations can appear in replies. ChattyCat never visits or indexes them. Manage ordinary website pages in Sources and Booking and Contact buttons in Settings.</p>
        <?php ccat280_form(); ?>
        <div class="cat-row"><div><strong>Automatic approval is <?php echo $auto?'on':'off'; ?></strong>
        <p>Sync an approved public page to find links to subdomains of <strong><?php echo esc_html(ccat280_domain()); ?></strong>. Each approval covers one exact HTTPS address. Removing the last referring link ends automatic approval.</p></div>
        <button name="operation" class="button" value="<?php echo $auto?'disable':'enable'; ?>"><?php echo $auto?'Pause automatic approval':'Enable automatic approval'; ?></button></div>
        </form>
    </section>
    <section class="cat-card cc280">
        <h2>Add a link manually</h2>
        <p>Choose a type to help ChattyCat match a visitor’s request. For example, add a Reviews link with the label “Leave a Google review” or “Find us on Yelp”. Use a separate link for each site or location.</p>
        <p>Manual approvals stay active across syncs. <?php echo $portal?'To switch sign-in links, use the Customer Portal panel below.':'Choosing Customer Portal sets the sign-in button. You can customize its label below.'; ?></p>
        <?php ccat280_form(); ?>
        <div class="cc280-add"><?php ccat287_type_field('general',!empty($portal)); ?>
        <label>Display label<input type="text" required name="label" maxlength="120" placeholder="Start an application"></label>
        <label>Destination URL<input type="url" required name="destination" maxlength="2048" placeholder="https://apply.example.com/"></label>
        <button class="button button-primary" name="operation" value="add">Add link</button></div>
        </form>
    </section>
    <?php ccat281_panel($rows,$portal); ?>
    <section class="cat-card cc280">
        <div class="cat-row">
            <h2>Destinations</h2>
            <?php if($rows): ?>
            <label class="cc287-filter" hidden>Filter by link type
                <select data-cc287-filter>
                    <option value="">All types (<?php echo count($rows); ?>)</option>
                    <?php foreach($types as $key=>$title): if(empty($counts[$key]))continue; ?>
                        <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($title.' ('.$counts[$key].')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
        </div>
        <p>Revoking a destination keeps it out of new replies across syncs. Editing a label or type leaves the approval status unchanged.</p>
        <?php if(!$rows): ?><p>No links yet. Sync a page under Sources or add a link above.</p><?php endif; ?>
        <?php foreach($rows as $url=>$row): ?>
            <article class="cc280-row" data-cc287-type="<?php echo esc_attr($row['type']); ?>">
            <div class="cat-row"><h3><?php echo esc_html($row['label']); ?></h3>
            <strong class="cc280-status <?php echo $row['active']?'is-active':''; ?>"><?php echo esc_html($row['active']?'Approved · '.$row['status']:$row['status']); ?></strong></div>
            <a href="<?php echo esc_url($url); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html($url); ?> ↗</a>
            <?php if($row['refs']): ?>
            <details <?php if(count($row['refs'])===1)echo 'open'; ?>><summary>Referring pages (<?php echo count($row['refs']); ?>)</summary>
            <ul><?php foreach($row['refs'] as $source=>$anchor):
                $pid=(int)($ids[$source]??0); ?>
                <li><a target="_blank" rel="noopener noreferrer" href="<?php echo esc_url($source); ?>"><?php echo esc_html(($pid?get_the_title($pid):'')?:$source); ?></a><?php echo $anchor?' · '.esc_html($anchor):''; ?></li>
            <?php endforeach; ?></ul></details>
            <?php else: ?><p>No current referring page</p><?php endif; ?>
            <?php ccat280_form($url); ?>
            <div class="cc280-edit">
                <?php ccat287_type_field($row['type'],!empty($portal),!$row['active']); ?>
                <label>Display label<input type="text" name="label" maxlength="120" value="<?php echo esc_attr($row['label']); ?>"></label>
                <button class="button" name="operation" value="edit">Save changes</button>
                <?php if($row['status']==='Revoked'): ?>
                    <button class="button" name="operation" value="restore">Restore</button>
                <?php else: ?>
                    <?php if($row['manual']): ?><button class="button" name="operation" value="unpin">Remove manual approval</button><?php endif; ?>
                    <button class="button cc280-revoke" name="operation" value="revoke">Revoke</button>
                <?php endif; ?>
            </div></form>
            <?php if($row['type']==='portal'): ?><p>This is the Customer Portal. Changing its type removes the sign-in button. Use the Customer Portal panel to switch destinations.</p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section></div>
    <?php
}
