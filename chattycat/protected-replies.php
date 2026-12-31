<?php
defined('ABSPATH') || exit;

// Resolve only a whole, non-identifying request for directions. A balance,
// credential, code, account identifier or compound request is never fetched.
function ccat290_navigation($text){
    if(strlen($text)>240 || ccat_sensitive($text))return '';
    $q=strtolower(trim(preg_replace('/\s+/u',' ',str_replace('’',"'",$text))));
    $q=preg_replace('/[?!.]+$/D','',$q);
    $q=preg_replace('/^(?:hi|hello|hey)[,!]? |^please |,? please$/','',$q);
    $help='(?:(?:how|where) (?:can|do|should|would|could) (?:i|we)|how to|(?:i |we )?(?:need|want) to|help me|(?:can|could) you (?:tell|show) me (?:how|where) to)';
    $balance='(?:(?:my|our|the) )?(?:(?:current|remaining|outstanding) )?(?:(?:loan|account|payment|payoff) )?balance';
    if(preg_match('~^'.$help.' (?:check|find(?: out)?|see|view|look up|access|locate|get) '.$balance.'(?: online)?$~D',$q))return 'balance';
    $info='(?:log[ -]?in|sign[ -]?in) (?:information|info|details|help)';
    if(preg_match('~^(?:(?:i |we )?need(?: help (?:with|finding))?|'.$help.' (?:find|get|recover)) (?:my|our|the) '.$info.'$~D',$q))return 'access';
    return '';
}

// Templates are never model instructions. Only known route IDs are stored.
// Existing translated refusals remain the default for all other protected cases.
function ccat290_profiles(){
    return [
        'balance'=>['Finding a balance','I can’t view your balance here.','portal+human'],
        'access'=>['Finding sign-in information','I can’t retrieve your login details here.','portal+human'],
        'internal'=>['Private information or restricted access','I can’t share private information.','none'],
        'override'=>['Requests to override security','I can’t change my security rules.','none'],
        'sensitive'=>['Message containing sensitive data','Please leave private details out of chat.','none'],
        'blocked'=>['Unsupported tasks and file creation','I can’t perform that task in chat.','none'],
    ];
}
function ccat290_saved($kind){
    $data=get_post_meta(ccat_bot_id(),'_ccat_safe_'.$kind,true);
    return is_array($data)?$data:[];
}
function ccat290_options(){
    return ['portal+human'=>'Customer Portal and team contact','portal'=>'Customer Portal','human'=>'Team contact','none'=>'No buttons'];
}
function ccat290_action($mode,$portal,$human){
    if($mode==='none')return '';
    if(!$portal || $mode==='human')return $human?'human':'';
    return $mode==='portal+human' && $human?'portal+human':'portal';
}
function ccat290_guidance($kind,$action){
    return match($action){
        'portal+human'=>'Sign in through the customer portal or contact the team for help.',
        'portal'=>'Use the customer portal to sign in.',
        'human'=>'Please contact the team for help.',
        default=>in_array($kind,['balance','access'],true)?'Please contact the business directly for help with your account.':'',
    };
}
function ccat290_reply($kind,$bot,$config,$event=''){
    $saved=ccat290_saved($kind);
    [$title,$boundary,$default]=ccat290_profiles()[$kind];
    $mode=$saved['buttons']??$default;
    $portal=$mode!=='none' && $mode!=='human'?ccat281_portal($bot):[];
    $action=ccat290_action($mode,$portal,$mode!=='none' && ccat_action_routes($config)['human']);
    if(!isset($saved['buttons']) && $default==='none'){
        $text=ccat_say(match($kind){'blocked'=>'blocked','sensitive'=>'private',default=>'internal'});
    }else{
        $hint=$saved['hint']??'';
        // Never promise a saved destination once it is unavailable.
        if($hint==='' || ($mode!=='none' && $mode!==$action && preg_match('/portal|button|below|click|tap/i',$hint)))$hint=ccat290_guidance($kind,$action);
        $text=trim($boundary.' '.$hint);
    }
    $reply=ccat_response($text,$action);
    if($event!=='')$reply['event']=$event;
    if($portal)$reply['portal']=$portal;
    return $reply;
}

// Use the same classification for historical and current exchanges. Never
// seed a protected editor with the visitor's words, an answer or a past URL.
function ccat290_profile_for($row){
    $q=$row->question??'';
    $guard=$row->guard_event??'';
    if(str_starts_with($guard,'safe_') && isset(ccat290_profiles()[substr($guard,5)]))return substr($guard,5);
    if($guard==='sensitive' || ccat_sensitive($q))return 'sensitive';
    if($kind=ccat290_navigation($q))return $kind;
    if(ccat284_can_suggest($row))return '';
    if($guard==='override' || ccat_protected_request($q)==='override')return 'override';
    if(ccat_blocked_task($q) && !ccat281_private($q) && !ccat_protected_request($q))return 'blocked';
    return 'internal';
}
function ccat290_save($data,$kind){
    if(!current_user_can('manage_options') || !isset(ccat290_profiles()[$kind]) || ($data['profile']??null)!==$kind)
        return new WP_Error('profile','Reload this response before editing.');
    $bot=ccat_bot_id();$key='_ccat_safe_'.$kind;$old=ccat290_saved($kind);
    $rev=(int)($old['rev']??0);
    if((string)$rev!==($data['version']??null))return new WP_Error('changed','This response has changed. Reload before saving.');
    $hint=$data['hint']??'';$buttons=$data['buttons']??'';
    if(!is_string($buttons) || !isset(ccat290_options()[$buttons]) || !is_string($hint) || !preg_match('/^.{0,320}$/uD',$hint)
        || trim($hint)!==sanitize_text_field($hint) || ccat_sensitive($hint) || ccat281_private($hint)
        || preg_match('~[<>\x00-\x1F@:/\\\\\d]|\p{L}\.\p{L}|(?:password|passcode|credential|private key|api key|verification code|login code|user ?name|security code|\\bpin\\b|\\botp\\b)~iu',$hint))
        return new WP_Error('hint','Use a short public message without links, numbers, private information or requests for credentials. Choose approved buttons below.');
    $next=['rev'=>$rev+1,'hint'=>trim($hint),'buttons'=>$buttons];
    if(!empty($data['restore']))$next=['rev'=>$rev+1];
    $ok=$old?update_post_meta($bot,$key,wp_slash($next),$old):add_post_meta($bot,$key,wp_slash($next),true);
    if(!$ok)return new WP_Error('save','Could not save this response. Reload and try again.');
    return ['saved'=>true];
}

function ccat290_form($kind,$turn=0,$panel='',$direct=null){
    [$title,$boundary,$default]=ccat290_profiles()[$kind];$saved=ccat290_saved($kind);
    $mode=$saved['buttons']??$default;
    $routes=ccat_action_routes(ccat_site_config());$portal=ccat281_portal(ccat_bot_id());
    $action=ccat290_action($mode,$portal,$routes['human']);
    $uid=wp_unique_id('ccat-safe-');
    ?>
    <form class="ccat-safe-form" <?php if($panel)echo 'id="'.esc_attr($panel).'" hidden'; ?> data-turn="<?php echo (int)$turn; ?>">
      <input type="hidden" name="profile" value="<?php echo esc_attr($kind); ?>">
      <input type="hidden" name="version" value="<?php echo (int)($saved['rev']??0); ?>">
      <?php if($direct): ?><input type="hidden" name="qa_nonce" value="<?php echo esc_attr(wp_create_nonce(ccat_qa_form_action($direct))); ?>"><?php endif; ?>
      <strong><?php echo esc_html($title); ?></strong>
      <p>Applies to future replies in this category on this site. The visitor’s message stays out of the correction. No account lookup, AI request or message to the visitor.</p>
      <div class="ccat-safe-boundary"><small>Required privacy or task limit</small><?php echo esc_html($boundary); ?></div>
      <label for="<?php echo $uid; ?>-hint">What should the visitor do next?</label>
      <input id="<?php echo $uid; ?>-hint" type="text" name="hint" maxlength="320" value="<?php echo esc_attr($saved['hint']??''); ?>" placeholder="<?php echo esc_attr(ccat290_guidance($kind,$action)?:'Optional public guidance'); ?>">
      <label for="<?php echo $uid; ?>-actions">Approved buttons</label>
      <select id="<?php echo $uid; ?>-actions" name="buttons">
        <?php foreach(ccat290_options() as $key=>$label)echo '<option value="'.esc_attr($key).'" '.selected($mode,$key,false).'>'.esc_html($label).'</option>'; ?>
      </select>
      <p><?php echo $portal?'Customer Portal is configured. ':'No active portal. Team contact is the fallback. ';
         echo $routes['human']?'Team contact is available.':'No team contact configured.'; ?> Only available buttons appear. Leave guidance blank for automatic wording.</p>
      <div class="cat-row"><button type="submit" class="button button-primary"><?php echo $turn?'Save response to Custom Corrections':'Save response'; ?></button>
      <?php if(isset($saved['buttons']) && !$turn): ?><button type="submit" class="button" value="restore">Restore default</button><?php endif; ?>
      <span role="status"></span></div>
    </form>
    <?php
}
function ccat290_profiles_panel(){
    echo '<section class="cat-card"><h2>Protected responses</h2><p>Edit what visitors see when they need account help or reach a security limit. These site-wide responses run before AI instructions. Saving a custom response replaces the shared Widget text for that category. The privacy check always stays on.</p>';
    foreach(ccat290_profiles() as $kind=>[$label]){
        $custom=isset(ccat290_saved($kind)['buttons']);
        echo '<details class="ccat-safe-row"><summary>'.esc_html($label).' <span class="cat-tag">'.($custom?'Customized':'Default').'</span></summary>';
        ccat290_form($kind);echo '</details>';
    }
    echo '</section>';
}
