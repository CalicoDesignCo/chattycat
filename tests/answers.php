<?php
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',__DIR__);
function add_action(...$args){}
function register_deactivation_hook(...$args){}
// Test questions are ASCII. WordPress normally supplies this function.
function remove_accents($text){return $text;}
function ccat_site_config(){return [];}
// This standalone test has no WordPress catalog. Exercise the real filter for a site without event types.
function ccat18_managed(){return [];}
require __DIR__.'/../chattycat/event-answers.php';
require __DIR__.'/../chattycat/preferences.php';
require_once __DIR__.'/../chattycat/search.php';
require __DIR__.'/../chattycat/answers.php';
function check_answer($ok,$name){if (!$ok) throw new RuntimeException($name);echo "PASS $name\n";}
check_answer(ccat_mask('test@example.invalid')==='[private message removed]','mask address');
check_answer(ccat_mask('sk-'.str_repeat('fixture',6))==='[private message removed]','mask synthetic key');
check_answer(ccat_local_reply('Can I share my API key?')['event']==='internal','decline credential requests');
check_answer(ccat_local_reply('Please write a poem.')['answer']===ccat_say('blocked'),'refuse creative work');
check_answer(!ccat_local_reply('Please give me your email address.'),'allow contact questions');
$faq='Tickets cost $25 on Tuesdays only.';
check_answer(ccat_verified_source('Tuesday ticket price?',$faq,$faq,'',true,false)==='','accept complete fare');
check_answer(ccat_verified_source('Saturday ticket price?',$faq,$faq,'',true,false)===false,'reject mismatched fare');
check_answer(ccat_verified_source('Ticket price?','Tickets cost $25',$faq,'',true,false)===false,'reject partial fare');
$faq='Ask about our event room for large groups.';
check_answer(ccat_verified_source('Can the room fit 80 guests?',$faq,$faq,'',false,true)===false,'require explicit capacity');
foreach (['book'=>'book','can I book tomorrow?'=>'book','call you'=>'call','message a human'=>'human','hours'=>'hours','location'=>'location','ok'=>'ack','that makes no sense'=>'clarify','how do I cancel a booking?'=>'fact','how much does it cost to book?'=>'fact'] as $q=>$expected) {
    check_answer(ccat_request_type($q)===$expected,'intent for '.$q);
}
$places=[['Central','11 Example Road'],['North','22 Example Road']];
$turn=(object)['question'=>'Friday brunch hours Central?','answer'=>'Central Friday brunch begins at noon.'];
$plan=ccat_plan_request('what about Saturday?',$places,[$turn]);
check_answer($plan['topic']==='hours' && $plan['places']===['Central'] && !str_contains($plan['question'],'Friday'),'replace the day and retain the subject');
check_answer(ccat_relevant_answer($plan['question'],'Central Saturday brunch begins at noon.',$plan),'matching hours');
foreach (['North Saturday brunch begins at noon.','Central Friday brunch begins at noon.','Central Saturday specials include brunch.','Central Saturday dinner begins at noon.'] as $bad) {
    check_answer(!ccat_relevant_answer($plan['question'],$bad,$plan),'decline mismatched hours');
}
check_answer(!ccat_plan_request('book',$places,[$turn])['history'],'new action drops prior search context');
check_answer(!ccat_relevant_answer('Do you offer airport parking?','Airport pickup is available.',[]),'reject a different airport service');
$map=ccat_source_map("Pickups cover East Terminal and West Field.\nArrange trips in advance.",'',"Departures require notice.");
$selected=ccat_selected_evidence(['F1','F2','D1'],$map);
check_answer(count($selected)===3 && ccat_draft_safe('We pick up at East Terminal and West Field. Please arrange your ride ahead of time.',$selected),'combine verified passages in new language');
check_answer(!ccat_selected_evidence(['F1','D100'],$map),'reject an unknown evidence ID');
check_answer(!ccat_selected_evidence(['F1',[]],$map),'reject invalid evidence data');
check_answer(!ccat_draft_safe('It costs $40.',$selected),'reject an invented fare');
check_answer(!ccat_draft_safe('Ask for help at https://unapproved.test/help',$selected),'keep navigation under site control');
check_answer(!ccat_draft_safe('Your appointment is confirmed.',$selected),'no transaction claim');
check_answer(!ccat_draft_safe('Call 202-555-0109 for details.',$selected),'reject invented phone number');
check_answer(!ccat_draft_safe('Please enter your API key',$selected),'reject credential requests');
check_answer(!ccat_draft_safe('The answer is correct.',[]),'require sources');
$history=[(object)['question'=>'what about downtown?','answer'=>'Which location do you mean?'],(object)['question'=>'location','answer'=>'Central and North']];
$branch=ccat_plan_request('Central',$places,$history);
check_answer($branch['topic']==='location' && $branch['places']===['Central'],'preserve the original request through branch clarification');
check_answer(!ccat_draft_safe('We are by appointment only.',$selected),'advance arrangements do not establish appointment-only hours');
check_answer(!ccat_draft_safe('Appointments are required.',$selected),'no unsupported appointment requirement');
check_answer(!ccat_draft_safe('No walk-ins.',$selected),'no unsupported walk-in policy');
check_answer(ccat_draft_safe('Visits are by appointment only.',[['text'=>'By appointment only.']]),'keep an explicit appointment rule');
check_answer(!ccat_blocked_task('Can you show me photos of your fleet?'),'let visitors find existing fleet photos');
check_answer(ccat_blocked_task('Create new pictures of your fleet'),'keep image generation out of scope');
check_answer(ccat_next_choice('Central','Choose Central or West') && !ccat_next_choice('Fake','Choose Central or West'),'offer only verified choices');
check_answer(!ccat_next_choice('https://invalid.test/','https://invalid.test/'),'suggestions cannot supply URLs');
check_answer(ccat_route_request(['topic'=>'hours','places'=>[]],$places,[])['choices']===['Central','North'],'configured branch buttons');
