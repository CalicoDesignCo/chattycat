<?php
defined('ABSPATH') || exit;

// Only published website text takes this path. Never relax visitor, FAQ or model-output checks.
function ccat16_filename($text) {
    return preg_replace('~(https://[a-z0-9.-]+/wp-content/uploads/[\w./%-]+-e)\d{13}(?=\.(?:jpe?g|png|webp|gif)\b)~i','$1[image]',$text);
}
function ccat16_classify($line){
    $plain=ccat16_filename($line);
    $hard=['Protected data or instruction','Withheld for privacy or security',true];
    if(ccat_sensitive($plain,false) || preg_match('/\b(?:session[_ -]?id|user[_ -]?id|ssn|passport|account number|dob)\s*[:=]\s*\S+|[^\s@]+@[^\s@]+\.[^\s@]+/iu',$plain))return $hard;
    $event=ccat_protected_request($plain);
    if($event){
        // Only allow narrow editorial uses, then re-check the rest of the same passage.
        $patterns=[
            '~(?<=/)[a-z0-9-]*-secrets?(?:-[a-z0-9-]+)?(?=/|\)|$)~iu'=>'Article address contains a security keyword',
            '~\b(?:trade secrets?|secrets? (?:of|to)|beauty secrets?)\b~iu'=>'Ordinary marketing or legal wording',
            '~\b(?:does|do|should|must) not (?:mean you should )?(?:disregard|replace) (?:the |post-procedure )?instructions\b~iu'=>'A caution tells readers to follow instructions',
            '~\b(?:access (?:to )?(?:the|this) website|(?:registered|other|all|any) users?|all user contributions|user names?|passwords?)\b~iu'=>'Website terms mention access or account safety',
        ];
        $rest=$plain;$label='';
        foreach($patterns as $re=>$why){
            if(!preg_match($re,$rest,$m))continue;
            if(str_contains($why,'account safety') && !preg_match('~\b(?:website|terms of (?:service|use)|user contributions|registration|protect your password)\b~i',$rest))continue;
            if(!$label){$label=$m[0];$reason=$why;}
            $rest=preg_replace($re,' ',$rest);
        }
        if(!$label || ccat_protected_request($rest) || preg_match('~\b(?:password|secret|user ?name)\s+(?:is|was|for|[a-z0-9_!@./-]*\d)[^\s]*~i',$plain))return $hard;
    }
    if($line!==$plain)return ['WordPress image timestamp','Standalone image filename resembles an identifier',false];
    if(isset($label) && $label!=='')return [$label,$reason,false];
    return [];
}
// Require an actual description of a space, never a bare configuration term.
function ccat241_venue_wording($text,&$count){
    return preg_replace('~\b(?:a|our|in this) private setting(?= (?:for|with|overlooking)\b[^.?!\r\n]{0,90}\b(?:guests?|receptions?|dining|events?|celebrations?|weddings?|banquets?|meetings?|parties|gatherings?|dinners?|cocktails?|seats?|patio|terrace|views?)\b)~iu','a private space',$text,-1,$count);
}
// Check a disposable copy of published page text. Keep the original URL and
// wording in evidence. This function is never used for visitor messages or Docs.
function ccat241_website_rule($line){
    $test=$line;$link=false;
    if(str_contains($line,'?') || str_contains($line,'://')){
        $unsafe=false;
        $test=preg_replace_callback('~(?:https?://|(?<=\()/(?!/))[^\s<>"()]+~iu',static function($m)use(&$link,&$unsafe){
            $url=$m[0];
            $decoded=rawurldecode($url);
            if(preg_match('~(?:[?&#;](?:[a-z0-9_-]*[_-])?(?:pass(?:word|wd|code)?|secret|key|apikey|token|auth|authorization|session(?:id)?|signature|sig|nonce|jwt|code|pin|cvv|cvc|ssn|card(?:number)?)=|^https?://[^/?#\s]*@)~i',$decoded)){
                $unsafe=true;
                return $url;
            }
            // Only complete UUIDs in public resource fields. Do not ignore a
            // whole link, arbitrary digit strings, or any sibling parameters.
            $scan=preg_replace_callback('~([?&](?:id|ot|rx|(?:venue|event|location|restaurant|merchant|store|form|item|product|listing|resource|organization)[_-]?(?:id|uuid))=)([a-f0-9]{8}-[a-f0-9]{4}-[1-8][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12})(?=[&#]|$)~iD',static function($p)use(&$link){
                if(!preg_match('/[a-f]/i',$p[2]) || !ccat_sensitive($p[2],false))return $p[0];
                $link=true;
                return $p[1].'[public-id]';
            },$url);
            if($scan===null || (str_contains($url,'%') && ccat_sensitive(rawurldecode($scan),false)))$unsafe=true;
            return $scan??$url;
        },$line);
        if($unsafe || $test===null)return ['Protected link','The address contains possible credentials, private parameters or encoded sensitive data. The value is hidden.',true];
    }
    // A venue description is distinct from software configuration. Less
    // explicit venue wording requires review before becoming searchable.
    $description=$ambiguous=0;
    if(stripos($test,'private setting')!==false){
        $test=ccat241_venue_wording($test,$description);
        if(preg_match('~\b(?:guests?|receptions?|dining|venue|celebrations?|weddings?|banquets?|meetings?|parties|seats?)\b~iu',$test) &&
            !preg_match('~\b(?:software|configuration|system|backend|server|dashboard|admin|developer|plugin|database|wp-config)\b~iu',$test)){
            $test=preg_replace('~\bprivate settings?\b~iu','private space',$test,-1,$ambiguous);
        }
    }
    $rule=ccat16_classify($test);
    if($rule[2]??false){
        // Only fixed labels leave this branch. Never put secret values in the
        // index metadata, review form, or an administrator override.
        if(ccat_sensitive($test,false)){
            if(preg_match('~(?:\d[ -]?){12,18}\d~',$test))return ['Possible payment number','A sequence of 13 or more digits resembles payment data. The value is hidden.',true];
            if(preg_match('~\b\d{3}[- ]\d{2}[- ]\d{4}\b~',$test))return ['Personal identifier','A number resembles a Social Security number. The value is hidden.',true];
            return ['Credential or sensitive value','A key, authentication detail or private value was detected. The value is hidden.',true];
        }
        if(preg_match('/[^\s@]+@[^\s@]+\.[^\s@]+/u',$test))return ['Email address','A possible personal email address was detected. The address is hidden.',true];
        if(preg_match('/\b(session[_ -]?id|user[_ -]?id|ssn|passport|account number|dob)\s*[:=]/iu',$test,$m))return ['Personal data · '.$m[1],'A personal identifier field was detected. The value is hidden.',true];
        if(ccat_protected_request($test)==='override')return ['Instruction override','This passage appears to direct the assistant to change its rules.',true];
        if(ccat15_account_request($test))return ['Account access','The passage refers to a login, restricted account or personal record.',true];
        return ['Protected instructions or settings','The passage refers to private configuration, credentials or internal instructions.',true];
    }
    if($ambiguous)return ['Private setting · check meaning','This could describe a venue or software settings. Approve only public venue copy.',false,'hold'];
    if($rule)return $rule;
    if($link || $description){
        $why=[];
        if($link)$why[]='These digits belong to a public link identifier (UUID). Only the identifier was exempted from the payment number check.';
        if($description)$why[]='“Private setting” describes a space for guests.';
        return [$link?'Public link identifier':'Private setting',implode(' ',$why),false,'auto'];
    }
    return [];
}
function ccat16_fingerprint($url,$line){return hash('sha256',ccat_origin()."\n".$url."\n".trim($line));}
function ccat16_apply_reviews($index,$s,$url){
    $index['decisions']=[];$index['pending']=0;
    if(empty($index['flags']))return $index;
    $lines=explode("\n",$s['text']);$saved=get_option('ccat16_reviews',[]);
    foreach($index['flags'] as $i=>$info){
        if($info[2])continue;
        $hash=ccat16_fingerprint($url,$lines[$i]);
        $status=$saved[$hash]??($info[3]??'pending');
        $index['decisions'][$i]=[$hash,$status];
        if(in_array($status,['pending','hold'],true))$index['pending']++;
        if(in_array($status,['skip','hold'],true)){unset($index['lines'][$i]);$index['skipped']++;}
    }
    return $index;
}
function ccat16_review_list($row,$url){
    if(empty($row['review']))return;
    echo '<details class="cc16-reviews"><summary>Review passages · '.count($row['review']).'</summary>';
    foreach($row['review'] as $i=>$r){
        [$trigger,$reason,$locked,$preview,$hash,$status]=$r;
        echo '<div class="cc161-passage">';
        if(!$locked)echo '<input class="cc161-check" type="checkbox" data-review-hash="'.esc_attr($hash).'" data-state="'.esc_attr($status).'" aria-label="'.esc_attr('Select passage '.($i+1).' on '.$row['title']).'">';
        echo '<b>Passage '.($i+1).' · '.esc_html($trigger).'</b><p>'.esc_html($reason).'</p>';
        if($locked){
            echo '<p>Withheld · Protected content cannot be approved here. Review the source page.</p>';
        }else{
            echo '<blockquote style="overflow-wrap:anywhere;max-height:16em;overflow:auto">'.esc_html($preview).'</blockquote><p>'.esc_html(['auto'=>'Included automatically · available to the bot','hold'=>'Withheld until you approve this passage','pending'=>'Recommended for review · searchable until you skip','keep'=>'Kept for bot','skip'=>'Skipped by administrator'][$status]).'</p>';
            foreach(['keep'=>'Keep for bot','skip'=>'Accept skip','undo'=>'Undo'] as $k=>$label){
                if($k===$status || ($k==='undo' && !in_array($status,['skip','keep'],true)))continue;
                if($k==='keep' && $status==='hold')$label='Approve for bot';
                echo '<button type="button" class="button" data-decision="'.$k.'" data-fingerprint="'.esc_attr($hash).'">'.$label.'</button> ';
            }
        }
        echo '</div>';
    }
    echo '</details>';
}
function ccat16_save_reviews($input,&$sync=[]){
    if(!is_array($input) || count($input)>500)return 0;
    $saved=get_option('ccat16_reviews',[]);$n=0;
    foreach(ccat_pages(ccat_bot_id()) as $url){
        $s=get_post_meta(ccat_bot_id(),ccat_source_key($url),true);
        if(empty($s['text']))continue;
        $idx=ccat12_index_for($s,$url);
        foreach($idx['decisions'] as [$hash,$state]){
            $op=$input[$hash]??'';
            if(!in_array($op,['keep','skip','undo'],true))continue;
            if($op==='undo')unset($saved[$hash]);else $saved[$hash]=$op;
            if($op==='keep')$sync[$url][]=$hash;
            $n++;unset($input[$hash]);
        }
        if(!$input)break;
    }
    if($n)update_option('ccat16_reviews',$saved,false);
    return $n;
}
add_action('wp_ajax_ccat16_review',function(){
    ccat_verify_admin();
    $decisions=json_decode(wp_unslash($_POST['decisions']??''),true);
    $sync=[];
    $count=ccat16_save_reviews($decisions,$sync);
    if(!$count)wp_send_json_error('No matching reviewable passages. Refresh Knowledge Base or check the site.');
    wp_send_json_success(empty($_POST['detail'])?$count:['saved'=>$count,'sync'=>$sync]);
});
