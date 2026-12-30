<?php
// Disposable WordPress only. qa285.php intercepts mail before transport.
require __DIR__.'/qa285.php';
function correction_screen($target){
    $_GET=['page'=>'ccat-inbox','ccat_reply'=>(string)$target,'paged'=>'99','attention'=>'ignored','q'=>'not-in-this-thread'];
    ob_start();ccat_inbox_page();return ob_get_clean();
}
function correction_token($html){
    preg_match('~name="qa_nonce" value="([^"]+)"~',$html,$match);
    return $match[1]??'';
}
function correction_url($id){return admin_url('admin.php?page=ccat-inbox&ccat_reply='.$id);}
foreach([0=>'after chat',1=>'manual',3=>'scheduled'] as $i=>$mode){
    $html=html_entity_decode($mail[$i]['message'],ENT_QUOTES);
    check260(substr_count($html,'href="'.correction_url($one).'"')===1 && substr_count($html,'href="'.correction_url($two).'"')===1,$mode.' targets two separate replies in one conversation');
    check260(!str_contains($html,'qa_nonce') && str_contains($html,'<a clicktracking=off href="'.correction_url($one).'"') && str_contains($html,'>Correct this reply</a>'),$mode.' admin URL carries no edit credentials or redirect');
}
check260(!str_contains($mail[2]['message'],'ccat_reply=') && str_contains($plain,correction_url($two)),'plain text and report without transcripts');
$visitorThread=wp_generate_uuid4();
$firstQA=logged285('What about Wednesdays?','Earlier answer',[],[],$visitorThread,2);
$secondQA=logged285('Where do I park for a tour?','Answer to improve',[],[],$visitorThread,2);
$thirdQA=logged285('More options?','Later answer',[],['attention'=>1],$visitorThread,2);
$hiddenQA=logged285('Admin preview','Excluded preview',[],['preview'=>1],$visitorThread,2);
$blockedQA=logged285('Protected','No details',[],['guard_event'=>'input'],wp_generate_uuid4(),2);
for($k=0;$k<24;$k++)logged285('Newer conversation','Unrelated answer',[],[],wp_generate_uuid4(),2);
$before=count(ccat13_rules());
$seen=count($mail);
$screen=correction_screen($secondQA);
check260(str_contains($screen,'Earlier answer') && str_contains($screen,'Later answer') && !str_contains($screen,'Unrelated answer') && !str_contains($screen,'Excluded preview'),'opens correct public thread across pages despite unrelated filters');
check260(str_contains($screen,'<details open>') && substr_count($screen,'id="ccat-linked-reply"')===1 && substr_count($screen,'class="ccat-guide"')===1 && str_contains($screen,'data-turn="'.$secondQA.'"'),'only selected reply opens editable draft');
file_put_contents(CCAT_DISPOSABLE_ARTIFACTS.'/target.html',$screen);
$edit=['op'=>'add','turn'=>$secondQA,'question'=>'parking for a tour','answer'=>'Use the approved directions page to explain parking options for visitors.','source'=>''];
$token=correction_token($screen);
check260($token!=='' && count(ccat13_rules())===$before && !ccat13_needs(ccat284_review_row($secondQA,false)),'opening a normal reply never flags or saves');
check260(is_wp_error(ccat284_review($edit)) && is_wp_error(ccat284_review($edit+['qa_nonce'=>'bad'])),'normal reply requires a valid direct editor submission');
wp_set_current_user(0);
check260(!ccat_qa_thread($secondQA) && is_wp_error(ccat284_review($edit+['qa_nonce'=>$token])),'no anonymous access');
wp_set_current_user(1);
check260(!ccat_qa_thread($hiddenQA) && str_contains(correction_screen($hiddenQA),'no longer available'),'preview cannot be opened from QA');
check260(!ccat_qa_correction_link(ccat284_review_row($blockedQA,false)) && !correction_token(correction_screen($blockedQA)),'protected receipt has no correction link or draft');
check260(!correction_token(correction_screen('123x')) && !correction_token(correction_screen('missing')),'invalid IDs have no editor');
check260(is_wp_error(ccat284_review(['turn'=>$firstQA,'qa_nonce'=>$token]+$edit)),'token scoped to one exchange');
check260(!is_wp_error(ccat284_review($edit+['qa_nonce'=>$token])) && count(ccat13_rules())===$before+1,'explicit save on previously unflagged answer creates one site instruction');
check260(is_wp_error(ccat284_review($edit+['qa_nonce'=>$token])) && !correction_token(correction_screen($secondQA)) && str_contains(correction_screen($secondQA),'Manage Custom Corrections'),'reopening and resubmitting a corrected answer cannot duplicate the instruction');
check260($wpdb->get_var($wpdb->prepare('SELECT answer FROM '.ccat_table().' WHERE id=%d',$secondQA))==='Answer to improve' && count($mail)===$seen,'transcript preserved and no email generated');
$flag=correction_token(correction_screen($thirdQA));
check260($flag!=='' && ccat13_needs(ccat284_review_row($thirdQA,false)),'flagged reply still opens without resolving');
check260(!is_wp_error(ccat284_review(['op'=>'ignore','turn'=>$thirdQA])) && is_wp_error(ccat284_review(['turn'=>$thirdQA,'qa_nonce'=>$flag]+$edit)),'competing review makes the draft stale');
$newToken=correction_token(correction_screen($thirdQA));
check260(!is_wp_error(ccat284_review(['turn'=>$thirdQA,'qa_nonce'=>$newToken,'question'=>'other visitor options']+$edit)),'reviewer can deliberately correct an ignored reply');
$wpdb->delete(ccat_table(),['id'=>$secondQA]);
check260(str_contains(correction_screen($secondQA),'no longer available') && !correction_token(correction_screen($secondQA)),'deleted reply shows clear notice');
echo "QA REPLY LINKS PASSED\n";
