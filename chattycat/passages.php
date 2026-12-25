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
function ccat16_fingerprint($url,$line){return hash('sha256',ccat_origin()."\n".$url."\n".trim($line));}
function ccat16_apply_reviews($index,$s,$url){
    $index['decisions']=[];$index['pending']=0;
    if(empty($index['flags']))return $index;
    $lines=explode("\n",$s['text']);$saved=get_option('ccat16_reviews',[]);
    foreach($index['flags'] as $i=>$info){
        if($info[2])continue;
        $hash=ccat16_fingerprint($url,$lines[$i]);
        $status=$saved[$hash]??'pending';
        $index['decisions'][$i]=[$hash,$status];
        if($status==='pending')$index['pending']++;
        if($status==='skip'){unset($index['lines'][$i]);$index['skipped']++;}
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
        if(!$locked){
            echo '<blockquote>'.esc_html($preview).'</blockquote><p>'.esc_html(['pending'=>'Recommended for review · searchable until you skip','keep'=>'Kept for bot','skip'=>'Skipped by administrator'][$status]).'</p>';
            foreach(['keep'=>'Keep for bot','skip'=>'Accept skip','undo'=>'Undo'] as $k=>$label){
                if($k===$status || ($k==='undo' && $status==='pending'))continue;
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
    if(!$count)wp_send_json_error('No matching reviewable passages. Refresh Coverage or check the site.');
    wp_send_json_success(empty($_POST['detail'])?$count:['saved'=>$count,'sync'=>$sync]);
});
