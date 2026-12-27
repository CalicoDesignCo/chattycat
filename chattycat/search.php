<?php
defined('ABSPATH') || exit;
require_once __DIR__.'/quality.php';
require_once __DIR__.'/context.php';

// Search runs against every approved, readable snapshot. Only the evidence window is bounded.
function ccat12_presets() {
    return [
        'economy'=>[10,10000,20,1,20],
        'balanced'=>[18,20000,45,3,30],
        'thorough'=>[32,36000,90,5,40]
    ];
}
function ccat12_limits() {
    $o=get_option('ccat_search_options',[]);
    $preset=$o['preset']??'balanced';
    $values=ccat12_presets()[$preset]??ccat12_presets()['balanced'];
    $out=[];
    foreach (['passages'=>[4,50],'bytes'=>[4000,60000],'directory'=>[5,200],'pages'=>[1,8],'seconds'=>[12,45]] as $k=>$range) {
        $base=array_shift($values);
        $out[$k]=$preset==='custom'?max($range[0],min($range[1],(int)($o[$k]??$base))):$base;
    }
    if(isset($o['ai_seconds']))$out['seconds']=max(12,min(45,(int)$o['ai_seconds']));
    return $out+['preset'=>$preset,'retry'=>!isset($o['retry']) || !empty($o['retry']),'discover'=>!isset($o['discover']) || !empty($o['discover'])];
}
function ccat12_norm($s) {
    return trim(preg_replace('/[^\pL\pN]+/u',' ',strtolower(remove_accents($s))));
}
function ccat12_title($url,$state,$pid,$complete=false) {
    $title=$pid?wp_strip_all_tags(get_post_field('post_title',$pid,'raw')):'';
    if (!$title) $title=preg_split('/\s+[|•]\s+/u',$state['title']??'')[0];
    if (!$title || ccat_sensitive($title,false) || ccat_protected_request($title)) {
        $path=trim(wp_parse_url($url,PHP_URL_PATH)?:'','/');
        $title=$path?ucwords(str_replace(['-','_'],' ',rawurldecode(basename($path)))):'Home';
    }
    $title=wp_strip_all_tags($title);
    return ccat_sensitive($title,false) || ccat_protected_request($title)?'Website':($complete?$title:wp_html_excerpt($title,140));
}
// Compact index lives in the same atomic snapshot as the source text. Never persist visitor queries.
require_once __DIR__.'/passages.php';
function ccat12_index($state) {
    $flags=[];
    $lines=explode("\n",$state['text']??'');
    $entries=[];$skipped=0;$h='';$heads=[];
    foreach ($lines as $i=>$line) {
        $line=trim($line);
        if ($line==='') continue;
        $rule=ccat241_website_rule($line);
        if($rule){$flags[$i]=$rule;if($rule[2]){$skipped++;continue;}}
        $norm=ccat12_norm($line);
        if ($norm==='') continue;
        $entries[$i]=$norm;
    }
    foreach (explode("\n",$state['markdown']??'') as $line) {
        if (preg_match('/^#{1,6}\s+(.+)$/u',trim($line),$m)) $heads[ccat12_norm($m[1])]=true;
    }
    return ['schema'=>4,'flags'=>$flags,'lines'=>$entries,'heads'=>$heads,'skipped'=>$skipped];
}
function ccat12_index_for($s,$url='') {
    $index=($s['index']['schema']??0)===4?$s['index']:ccat12_index($s);
    return ccat16_apply_reviews($index,$s,$url?:($s['source_url']??''));
}
function ccat12_terms($q,$wide=false) {
    $text=ccat12_norm($q);
    $stop=explode(' ','a an at in is am me we us my your i it of be on for can and the how with are you do out what that have does did please tell about when will would where here this to show explain give which want need more there info information');
    $raw=array_values(array_unique(array_filter(array_diff(explode(' ',$text),$stop),static fn($v)=>strlen($v)>1)));
    $words=array_fill_keys($raw,5);
    $groups=['hair loss|hair thinning|hair restoration|hair growth|hair shedding|hair is falling out|losing hair|balding|receding hairline',
        'book online|booking|schedule appointment|reservation','menopause|perimenopause|menopausal','quote|fare|pricing|cost|rates',
        'airport|terminal|flight|pickup|transfer','location|address|directions','open|hours|schedule|closed','parking|garage|valet',
        'treatment|service|procedure','refund|cancel|reschedule|cancellation'];
    $o=get_option('ccat_search_options',[]);
    foreach (explode("\n",$o['aliases']??'') as $line) if(str_contains($line,'|')) $groups[]=$line;
    foreach ($groups as $group) {
        $phrases=array_filter(array_map('ccat12_norm',explode('|',$group)));
        $match=false;
        foreach ($phrases as $p) if(str_contains(' '.$text.' ',' '.$p.' ')) {$match=true;break;}
        if (!$match) continue;
        foreach ($phrases as $p) foreach (explode(' ',$p) as $term)
            if (strlen($term)>2 && !in_array($term,$stop,true)) $words[$term]??=2;
    }
    if($wide) foreach($raw as $w) if(strlen($w)>4) {
        $base=preg_replace('/(ing|ed|es|s)$/','',$w);
        if(strlen($base)>=3) $words[$base]??=2;
    }
    return $words;
}
function ccat12_grade($text,$words,$wide=false) {
    $v=0;
    foreach ($words as $word=>$weight) {
        $word=(string)$word;
        if(str_contains(' '.$text.' ',' '.$word.' ')) $v+=$weight;
        elseif(strlen($word)>=3){
            $stem=strlen($word)>3 && str_ends_with($word,'s') && !str_ends_with($word,'ss')?substr($word,0,-1):$word;
            if(preg_match('/\b'.preg_quote($stem,'/').'(?:s|es|ies|ing|ed)?\b/u',$text))$v+=($wide?0.7:0.55)*$weight;
        }
    }
    return $v;
}
function ccat12_priority($url,$type,$terms,$opts) {
    $score=(int)($opts['weights'][md5($url)]??0)+(int)($opts['types'][$type]??0);
    foreach (explode("\n",$opts['topics']??'') as $line) {
        [$topic,$path]=array_pad(array_map('trim',explode('|',$line,2)),2,'');
        if ($path!=='' && str_starts_with(wp_parse_url($url,PHP_URL_PATH)?:'/',$path) && ccat12_grade(ccat12_norm($topic),$terms)>0) $score++;
    }
    return max(-2,min(2,$score));
}
function ccat12_find($bot,$q,$current,$topic='fact',$wide=false,$pin='',$exclude=[]) {
    $start=microtime(true);$cfg=ccat12_limits();$terms=ccat12_terms($q,$wide);
    $opts=get_option('ccat_search_options',[]);$links=get_post_meta($bot,'_ccat_page_ids',true);
    $agenda=ccat18_agenda($q);
    $hasDate=ccat18_window($q,wp_timezone(),ccat18_now())!==null;
    $listings=[];$items=[];$pending=[];$listingText=[];
    $pages=[];$total=0;$count=0;$declined=0;$partial=0;
    $urls=ccat_pages($bot);
    ccat18_prime(array_values(array_intersect_key((array)$links,array_flip($urls))));
    foreach($urls as $url) {
        $total++; $pid=(int)($links[$url]??0);
        if (($pid && !ccat_visible_post($pid,$url)) || ccat_sensitive($url,false)) {$declined++;continue;}
        $state=get_post_meta($bot,ccat_source_key($url),true);
        if(empty($state['text'])) {
            if($pid && $agenda && $hasDate && empty($state['error']) && empty($state['success']))$pending[$pid]=$url;
            $declined++;continue;
        }
        $event=ccat18_event($pid);
        $state=ccat20_snapshot($bot,$url,ccat18_trim_snapshot($state,$event));
        $index=ccat12_index_for($state,$url);
        if(!$index['lines']) {$declined++;continue;}
        $partial+=$index['skipped'];
        $type=$pid?get_post_type($pid):'web';
        $title=ccat12_title($url,$state,$pid);
        if(ccat18_stale($title,'bot',!$event && ($agenda || $hasDate)))continue;
        if($event){
            $rows=ccat18_matching($event,$q,$title,$url,$current);
            if(!$rows)continue;
        }
        $path=wp_parse_url($url,PHP_URL_PATH)?:'/';
        $priority=ccat12_priority($url,$type,$terms,$opts);
        $titleScore=max(ccat12_grade(ccat12_norm($title),$terms,$wide),ccat12_grade(ccat12_norm($path),$terms,$wide));
        [$bias,$why]=ccat13_bias($q,$type,$path,$title,$terms,$titleScore);
        $heading=0;$top=[];$lines=explode("\n",$state['text']);
        foreach($index['lines'] as $i=>$normalized) {
            if(ccat18_stale($lines[$i],'bot',!$event && ($agenda || $hasDate)))continue;
            $count++;
            $match=ccat12_grade($normalized,$terms,$wide);
            if(isset($index['heads'][$normalized])) $heading=$match;
            $score=$match*2+$titleScore*2+$heading+$bias;
            if($score>0) $score+=min(5,$score*.2)*$priority;
            if($url===$current) $score+=3;
            if($topic==='hours' && preg_match('/\b(?:by appointment|open daily|closed|holiday hours|24 hours|noon|midnight|\d{1,2}:\d{2}|\d{1,2}\s*[ap]\.?m)\b/iu',$lines[$i])) $score+=($titleScore>0?36:9);
            if($url===$pin) $score+=10000;
            if(isset($exclude[$url."\n".$lines[$i]])) $score-=100;
            $top[$i]=$score;
        }
        if(!$top)continue;
        arsort($top,SORT_NUMERIC);
        $best=reset($top);$hits=[];
        foreach(array_slice($top,0,$cfg['passages'],true) as $i=>$score) {
            $text=ccat16_filename($lines[$i]);
            if(strlen($text)>1400) {
                $pieces=explode("\n",wordwrap($text,1380,"\n"));
                $max=-1;
                foreach($pieces as $part) {
                    $rank=ccat12_grade(ccat12_norm($part),$terms,$wide);
                    if($rank>$max){$text='[excerpt] '.wp_html_excerpt($part,1380);$max=$rank;}
                }
            }
            $hits[]=['text'=>$text,'score'=>$score];
        }
        if(!$event && $agenda && (!empty($state['calendar']) || ccat18_overview($url,$title))){
            $listings[$url]=$state['calendar']??[];
            if($listings[$url])$listingText[$url]=' '.implode(' ',$index['lines']).' ';
            foreach($hits as $i=>$h)$hits[$i]['score']=max($h['score'],300-$i);
        }
        $schedule='';
        if($event){
            $specific=ccat18_specific($q,$title,$url,$current);
            $when=$rows[0]['start'];
            $schedule=ccat18_evidence($title,$event,$rows);
            // Keep dates primary for calendar lookups. A named topic still outranks unrelated events.
            if($specific || $agenda || $hasDate){
                $best=($specific?3000:($agenda?1500:80))+($url===$pin?10000:0)-atan(($when-ccat18_now())/DAY_IN_SECONDS);
                $why=$rows[0]['status'].' · '.ccat18_stamp($rows[0],$event['zone']);
                if($agenda && $hasDate){
                    $hits=[];
                    foreach($rows as $r){
                        $label=ccat18_evidence($title,$event,[$r]);
                        $item=ccat18_item($url,$pid,$title,$event,$r,count($hits));
                        if(!$item)continue;
                        $items[]=$item;
                        $hits[]=['text'=>$label,'score'=>$best];
                    }
                }else array_unshift($hits,['text'=>ccat18_evidence($title,$event,$rows),'score'=>$best]);
            }
        }
        $pages[$url]=['url'=>$url,'pid'=>$pid,'schedule'=>$schedule,'title'=>$title,'label'=>$type.' · '.$title.' '.$path,'score'=>$best,'priority'=>$priority,'why'=>$why,'hits'=>$hits];
    }
    if($pending)foreach($listingText as $url=>$text)$items=array_merge($items,ccat18_pending($listings[$url],$pending,$text,$q));
    $calendar=ccat18_schedule($pages,$listings,$items,$q);
    uasort($pages,static fn($a,$b)=>($b['score']<=>$a['score'])?:strcmp($a['url'],$b['url']));
    [$full,$partialPage]=ccat19_pack($bot,$pages,$cfg,!ccat18_simple($q),$exclude);
    $evidence=[];$used=[];$size=0;$candidates=[];$truncated=false;
    foreach ($pages as $url=>$entry) {
        foreach($entry['hits'] as $n=>$h) {
            // Reduce repetition from navigation, boilerplate and long single-page results.
            $candidates[]=[$h['score']-min(18,3*$n),$url,$h['text']];
        }
    }
    usort($candidates,static fn($a,$b)=>$b[0]<=>$a[0]);
    $seen=[];
    foreach($candidates as [$score,$url,$text]) {
        if(count($evidence)>=$cfg['passages']) {$truncated=true;break;}
        $key=ccat12_norm($text);
        if(isset($seen[$key]) || isset($exclude[$url."\n".$text])) continue;
        $block=$url."\n".$text;
        if($size+strlen($block)+2>$cfg['bytes']) {$truncated=true;continue;}
        $size+=strlen($block)+2;$seen[$key]=true;$evidence[]=$block;$used[$url]=true;
    }
    ccat211_add('lookup',microtime(true)-$start);
    $top=array_slice(array_values($pages),0,$cfg['directory']);
    $label=$wide?'retry':'search';
    $detail=sprintf('%d/%d pages · %d sections · %d excluded · %d filtered lines · %d excerpts (%d bytes) · %d labels · %d ms',count($pages),$total,$count,$declined,$partial,count($evidence),$size,count($top),round(1000*(microtime(true)-$start)));
    ccat_trace($label,$detail.' · '.implode(', ',array_keys($terms)));
    ccat_trace($label.'_limit',$full.' full approved pages. '.($partialPage?'Ranked excerpts used for remaining content. ':'').($truncated?'Excerpt budget reached. ':'').(count($pages)>count($top)?'Title list shortened. All searchable pages ranked.':'All titles fit.'));
    ccat_trace($label.'_ranks',implode(' · ',array_map(static fn($p)=>$p['title'].' ('.round($p['score'],1).', '.$p['why'].($p['priority']?', priority '.sprintf('%+d',$p['priority']):'').')',array_slice($top,0,6))));
    return ['calendar_reply'=>$calendar,'pages'=>$pages,'top'=>$top,'text'=>implode("\n\n",$evidence),'used'=>$used,'terms'=>array_keys($terms),'size'=>$size,'total'=>$total,'count'=>$count,'truncated'=>$truncated];
}
function ccat12_sources($bot,$plan,$current,&$config,$pin='',$token='') {
    $q=ccat_search_request($plan);
    $config['correction']=$config['draft_rule']??ccat13_match($plan);
    if(!empty($config['correction']['source']))$pin=$config['correction']['source'];
    $config['appointment_followup']=false;
    // An explicit appointment reference on the article just opened belongs to that service.
    $recent=$plan['recent']??[];$last=end($recent);
    if($current && $last && in_array($current,explode("\n",$last['answer']??''),true) &&
        preg_match('/^(?:(?:and |what about |tell me about |what can you tell me about |what happens (?:at|during) |how long is )?(?:the|that|this) (?:appointment|visit|session|consultation))$/D',ccat12_norm($plan['utterance']??''))) {
        $config['appointment_followup']=true;
        $q.=' '.str_replace('-',' ',basename(wp_parse_url($current,PHP_URL_PATH)));
    }
    $intent=ccat18_resolve($plan['utterance']??$q,$last?(object)$last:null,$recent);
    if(ccat18_simple($intent))$q=$intent;
    $visitor=$plan['utterance']??$q;
    $linkQuestion=ccat183_link_choice($visitor,$last['answer']??'');
    if($linkQuestion!==$visitor)$q=$linkQuestion;
    $subject=ccat19_subject($bot,$visitor,$recent);
    if(!$pin && $subject)$pin=$subject;
    $config['active_page']=$subject;
    $route=ccat20_plan($bot,$visitor,$q,$recent,$config,$token,$config['correction'],$pin);
    $q=$route['query'];$config['route20']=$route;
    $r=ccat12_find($bot,$q,$current,$plan['topic'],false,$pin);
    if(!isset($r['pages'][$subject]))$config['active_page']='';
    $config['calendar_reply']=$route['reply']??ccat18_calendar_reply($r,$intent,$config,$config['correction']);
    $config['link_reply']=ccat191_navigation($bot,$linkQuestion,$r,$config,$config['correction'],$subject,$current,$last['answer']??'')
        ?? ccat183_link_reply($bot,$linkQuestion,$r,$config,$config['correction']);
    $config['complete_pages']=[];
    $config['focused_event']=false;
    foreach($r['top'] as $i=>$row){
        if(empty($row['complete']) || empty($r['used'][$row['url']]))continue;
        $config['complete_pages'][]='P'.($i+1);
        if($i===0 && !empty($row['schedule']) && ($row['url']===$subject || ccat18_specific($visitor,$row['title'],$row['url'],$current)))
            $config['focused_event']=true;
    }
    ccat191_refresh($bot,$r,$config);
    $config['directory']=[];
    foreach($r['top'] as $i=>$row) $config['directory']['P'.($i+1)]=['url'=>$row['url'],'label'=>$row['label'],'title'=>$row['title']];
    $config['retrieval_query']=$q;
    if(!empty($config['lab'])) $GLOBALS['ccat_lab_rank']=$r;
    $config['prefer_website']=get_post_meta($bot,'_ccat_doc_priority',true)==='website';
    $docQuery=$q.' '.implode(' ',array_diff($r['terms'],explode(' ',ccat12_norm($q))));
    return [$r['text'],ccat_doc_context($bot,$docQuery)];
}
