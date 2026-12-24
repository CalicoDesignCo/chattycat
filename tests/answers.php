<?php
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',__DIR__);
function add_action(...$args){}
function ccat_site_config(){return [];}
require __DIR__.'/../chattycat/preferences.php';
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
