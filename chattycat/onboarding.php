<?php
defined('ABSPATH') || exit;

function ccat261_switch($pid,$title,$checked,$missing=false){
    $label='Exclude this page and all descendants';
    ?>
    <label class="cat-type-rule cc261-switch"><input type="checkbox" role="switch" data-exclude-branch value="<?php echo (int)$pid; ?>" aria-label="<?php echo esc_attr($label.' · '.$title); ?>" <?php checked($checked); ?>>
    <?php echo esc_html($missing?$title.' · '.$label:$label); ?></label>
    <?php
}
function ccat261_validate_changes($raw,$groups,$policy){
    $changes=is_string($raw)?json_decode($raw,true):null;
    if(!is_array($changes))wp_die('Reload the library before saving parent rules.');
    foreach($changes as $pid=>$exclude){
        if(!is_int($pid) || $pid<1 || !is_bool($exclude))wp_die('Invalid parent page selection.');
        if(!$exclude && isset($policy['branches'][$pid]))continue;
        $type=get_post_type($pid);
        if(!$type || !isset($groups[$type]['items'][$pid]) || !is_post_type_hierarchical($type))
            wp_die('The parent pages changed. Reload the library before saving.');
    }
    return $changes;
}

// Suggest individual WordPress pages only. Never infer a rule for a whole
// business post type, an arbitrary URL prefix or a matching word in body text.
function ccat261_match($pid,$row) {
    $slug=str_replace('_','-',trim((string)get_post_field('post_name',$pid,'raw'),'_-'));
    $title=sanitize_title(str_replace('_',' ',$row['title']));
    if(in_array($slug,['contact','contact-us','get-in-touch'],true) || in_array($title,['contact','contact-us','get-in-touch'],true))return '';
    if((int)get_option('wp_page_for_privacy_policy')===$pid)return 'Privacy policy';
    static $groups=[
        'Legal'=>['legal','legal-pages','legal-information'],
        'Privacy or terms'=>['privacy','privacy-policy','privacy-notice','cookie-policy','cookie-notice','terms','terms-of-service','terms-of-use','terms-and-conditions','visitor-identification-and-email-marketing-policy'],
        'Accessibility statement'=>['accessibility','accessibility-statement','website-accessibility-statement'],
        'Error page'=>['404','404-page','404-not-found','404-page-not-found','page-not-found','page-not-found-404','error-404'],
        'Form confirmation'=>['contact-success','contact-us-success','contact-thank-you','contact-us-thank-you','thank-you','thanks','thank-you-for-your-submission','form-confirmation','form-success','submission-confirmation','contact-confirmation','message-sent'],
        'Visitor reviews'=>['reviews','customer-reviews','guest-reviews','google-reviews'],
        'Previous chat page'=>['ask-away','ask-anything','ask-a-question','ask-the-bot','chat','chatbot','live-chat','virtual-assistant'],
        'Past event archive'=>['past-events','past','previous-events','events-archive','event-archive','expired-events'],
        'Site map'=>['site-map','sitemap','html-sitemap'],
        'Test page'=>['test','test-page','test-form','contact-test','contact-us-test','test-contact','test-contact-form']
    ];
    foreach($groups as $why=>$names)if(in_array($slug,$names,true) || in_array($title,$names,true))return $why;
    if(preg_match('/^ask-[a-z]+$/D',$slug))return 'Possible previous chat page';
    return '';
}
function ccat261_proposals($catalog,$policy){
    $items=$catalog['page']['items']??[];
    $skip=[(int)get_option('page_on_front'),(int)get_option('page_for_posts')];
    $matches=[];
    foreach($items as $pid=>$row){
        if(in_array($pid,$skip,true) || ccat261_paused($pid,$policy) || !ccat16_post_ok($pid,$row['url']))continue;
        $why=ccat261_match($pid,$row);
        if(!$why || ($why!=='Legal' && isset($policy['bot'][ccat16_key($row['url'],$pid)])))continue;
        $matches[$pid]=$row+['why'=>$why,'children'=>[]];
    }
    foreach($items as $pid=>$row)foreach(get_post_ancestors($pid) as $parent){
        if(($matches[$parent]['why']??'')==='Legal')$matches[$parent]['children'][$pid]=$row['title'];
    }
    uasort($matches,static fn($a,$b)=>($b['why']==='Legal')<=>($a['why']==='Legal'));
    return $matches;
}
function ccat261_review($bot,$catalog,$policy){
    $matches=ccat261_proposals($catalog,$policy);
    $setup=get_post_meta($bot,'_ccat261_setup',true);
    $result=$_GET['ccat_review']??'';
    if($result==='applied' || $result==='skipped')
        echo '<div class="notice notice-success inline"><p>'.($result==='applied'?'Selected chat exclusions saved.':'Onboarding review skipped. Your selections are unchanged.').'</p></div>';
    ?>
    <details id="cc261-review" class="cat-card" <?php if($setup && $matches)echo 'open'; ?>>
    <summary>Onboarding defaults <span class="cat-count"><?php echo count($matches); ?> suggestions</span></summary>
    <?php if(!$matches): ?>
        <p>No additional pages match the suggested exclusions. You can still change individual pages and parent rules below.</p>
    <?php else: ?>
    <p>Review these pages before excluding them from chat. Uncheck anything you want to keep. Only the button in this panel applies the suggestions. WordPress content and public Markdown stay unchanged.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="cc261-form">
        <input type="hidden" name="action" value="ccat261_review"><?php wp_nonce_field('ccat261_review','cc261_nonce'); ?>
        <div class="cc261-options">
        <?php foreach($matches as $pid=>$row):
            $legal=$row['why']==='Legal';$key=(int)$pid;
            $parents=array_keys(array_filter($matches,static fn($m)=>isset($m['children'][$pid])));
            ?>
            <div class="cc261-choice" data-parents="<?php echo esc_attr(implode(' ',$parents)); ?>">
                <label><input type="checkbox" data-proposal name="pick[]" value="<?php echo $key; ?>" <?php checked($row['why']!=='Possible previous chat page'); ?>>
                <span><?php echo esc_html($row['title']); ?><small><?php echo esc_html(wp_parse_url($row['url'],PHP_URL_PATH)); ?></small></span></label>
                <span><?php echo esc_html($row['why']); ?></span>
                <?php if($legal): ?>
                <label><input type="checkbox" name="tree[]" value="<?php echo $key; ?>" data-tree checked> Include all current and future children</label>
                <?php if($row['children']): ?><details><summary><?php echo count($row['children']); ?> current descendants</summary>
                    <ul><?php foreach($row['children'] as $title)echo '<li>'.esc_html($title).'</li>'; ?></ul></details><?php endif; ?>
                <?php endif; ?>
                <?php if($parents): ?><small data-covered hidden>Included by a Legal parent. Turn off its children option to choose separately.</small><?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
        <div class="cat-row"><button type="submit" name="review" value="apply" class="button button-primary">Apply selected exclusions</button>
        <button type="submit" name="review" value="skip" class="button">Skip without changes</button><span role="status" id="cc261-total"></span></div>
    </form>
    <?php endif; ?>
    </details>
    <?php
}
// Separate, narrowly scoped submission. Never replace the full page selection,
// sync schedule, FAQ, documents or Markdown when approving recommendations.
add_action('admin_post_ccat261_review',function(){
    if(!current_user_can('manage_options'))wp_die('Administrator access required.');
    check_admin_referer('ccat261_review','cc261_nonce');
    $id=ccat_bot_id();
    $op=$_POST['review']??'';
    if(!$id || !in_array($op,['apply','skip'],true))wp_die('Reload the Knowledge Base before reviewing exclusions.');
    if($op==='apply'){
        $policy=ccat16_policy();
        $matches=ccat261_proposals(ccat_public_catalog(),$policy);
        $ids=[];
        foreach(['pick','tree'] as $field){
            $values=$_POST[$field]??[];
            if(!is_array($values))wp_die('Invalid review choices.');
            foreach($values as $value){
                if(!is_string($value) || !ctype_digit($value) || !isset($matches[$value]) ||
                    ($field==='tree' && $matches[$value]['why']!=='Legal'))wp_die('The suggested pages changed. Reload and review them again.');
                $ids[$field][(int)$value]=true;
            }
        }
        if(empty($ids['pick']))wp_die('Choose a page or skip the review without changes.');
        $branches=array_intersect_key($ids['tree']??[],$ids['pick']);
        $policy['branches']+=$branches;
        foreach($ids['pick'] as $pid=>$_){
            // An inherited choice must disappear when the parent is restored.
            if(!ccat261_paused($pid,$policy))$policy['bot'][ccat16_key($matches[$pid]['url'],$pid)]=true;
        }
        if(!update_option('ccat16_policy',$policy,false) && ccat16_policy()!=$policy)
            wp_die('Unable to save chat exclusions. Check the database and retry.');
        ccat16_scan(false);
    }
    delete_post_meta($id,'_ccat261_setup');
    wp_safe_redirect(admin_url('admin.php?page=ccat-knowledge&ccat_review='.($op==='apply'?'applied':'skipped')));
    exit;
});
