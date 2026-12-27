<?php
defined('ABSPATH') || exit;

// Only refer to a single, still-current website source. The session never
// authorizes a link. Recheck the site's approvals and snapshot on every turn.
function ccat19_current_source($bot,$url) {
    if(!in_array($url,ccat_pages($bot),true))return false;
    $ids=get_post_meta($bot,'_ccat_page_ids',true);
    $pid=(int)($ids[$url]??0);
    return ccat230_readable($bot,$url,$pid);
}
// Directory callers already iterate the site's approved URL list.
function ccat230_readable($bot,$url,$pid) {
    if(ccat18_stale($url,'bot',true) || !ccat16_post_ok($pid,$url))return false;
    $s=get_post_meta($bot,ccat_source_key($url),true);
    return !empty($s['success']) && empty($s['error']) && !empty($s['text'])
        && (!$pid || ($s['revision']??'')===get_post_field('post_modified_gmt',$pid))
        && !empty(ccat12_index_for($s,$url)['lines']);
}

// A short reference may inherit a page. A named subject must agree with the
// title, including any year. This only steers retrieval, never supplies facts.
function ccat19_same_subject($q,$title) {
    if(ccat15_link_request($q))return true;
    if(ccat191_ticket_request($q) && ccat191_ticket_target($q)==='')return true;
    $q=ccat183_link_name($q);
    if(preg_match('/^(?:(?:and |so |then )?(?:what time|when|where|how (?:much|long|late)|what day|what date)(?: (?:is|does|do|did|will|can|are|was|would|at|for|the|that|it|this|they|event|party|show|session|tickets|start|end|begin|finish|run|last|cost|open|close|again|and|please|take|place|held|there|to|go|on|from|until))*|(?:and |what about |how about )?(?:the )?(?:start|end|time|place|location|price|cost|tickets|details|duration|dress code)(?: time)?|tell me more(?: about (?:that|it))?|is (?:it|that) (?:free|sold out|available|open|included))$/D',$q))return true;
    $title=ccat183_link_name($title);
    if(preg_match_all('/\b(?:19|20)\d\d\b/',$q,$years) && array_diff($years[0],explode(' ',$title)))return false;
    $tokens=static function($s){
        return array_values(array_unique(array_diff(explode(' ',$s),explode(' ','the and at on in to of for a an what which about does is start end time when can it i you your how where will me this that event party tickets please special show'))));
    };
    $name=$tokens($title);
    $common=array_intersect($name,$tokens($q));
    return count($common)>=2 || (count($name)===1 && $common && strlen($name[0])>=4);
}

// Conversation pairs arrive oldest first. Stop at an unrelated topic, a
// security boundary, a question awaiting clarification or a different page.
function ccat19_subject($bot,$q,$pairs) {
    if(!$pairs || ccat18_simple($q) || ccat183_link_target($q)!=='')return '';
    $pending=[$q];
    foreach(array_reverse($pairs) as $p){
        $p=(array)$p;
        $answer=$p['answer']??'';
        if(($p['dialogue']??'')==='ask' || !$answer)return '';
        $pages=ccat12_titles($bot,$answer);
        if($pages){
            if(count($pages)!==1)return '';
            $url=array_key_first($pages);
            foreach($pending as $query)if(!ccat19_same_subject($query,$pages[$url]))return '';
            return ccat19_current_source($bot,$url)?$url:'';
        }
        if(str_contains($answer,'https://') || ccat15_screen($p['question']??''))return '';
        $pending[]=$p['question']??'';
    }
    return '';
}

function ccat19_repeat($bot,$q,$pairs,$config,$rule=[]) {
    if($rule || !empty($config['restrictions']) || !ccat15_link_request($q))return null;
    $url=ccat19_subject($bot,$q,$pairs);
    if(!$url)return null;
    ccat_trace('selected',$url);
    ccat_trace('page_link','Rechecked conversation source · '.$url);
    ccat_trace('checks','Approved page still current');
    ccat_trace('review_path','Verified follow-up link · no model request');
    return ccat_response(ccat_say('page_link')."\n".$url);
}

// Rebuild Markdown in page order from the exact indexed lines. Raw Markdown
// can contain passages an administrator excluded after the last sync.
function ccat19_page($bot,$row,$limit=null) {
    $url=$row['url'];
    $s=get_post_meta($bot,ccat_source_key($url),true);
    if(empty($s['text']) || !ccat_valid_source($url,ccat_origin()))return '';
    $s=ccat20_snapshot($bot,$url,ccat18_trim_snapshot($s,ccat18_event($row['pid'])));
    $index=ccat12_index_for($s,$url);
    $lines=explode("\n",$s['text']);
    $md=[];$size=0;
    foreach(explode("\n",$s['markdown']??'') as $line){
        if(preg_match('/^(#{1,6} |- )(.+)$/u',trim($line),$m))$md[trim($m[2])]=$m[1];
    }
    $out=['# '.$row['title']];
    if(!empty($row['schedule']))$out[]=$row['schedule'];
    foreach($index['lines'] as $i=>$norm){
        $plain=trim($lines[$i]??'');
        if($plain==='' || ccat18_stale($plain,'bot',true))continue;
        $line=ccat16_filename($plain);
        $rule=ccat241_website_rule($line);
        if($rule[2]??false)continue;
        if(($rule[3]??'')==='hold' && ($index['decisions'][$i][1]??'')!=='keep')continue;
        $text=($md[$plain]??(isset($index['heads'][$norm])?'## ':'')).$line;
        $size+=strlen($text)+1;
        if($limit!==null && $size>$limit)return '';
        $out[]=$text;
    }
    if(!$size)return '';
    $body=implode("\n",$out);
    if(($limit!==null && strlen($body)>$limit) || (ccat241_website_rule($body)[2]??false))return '';
    return $body;
}

// An eligible event's own schedule and description share one citation. The
// complete first match gets first use of the configured website budget.
// When a page cannot fit, preserve the ranked search excerpts, including dates.
function ccat19_pack($bot,&$pages,$cfg,$mode,$exclude) {
    $full=[];$used=0;$partial=0;
    if($mode){
        $best=reset($pages)['score']??0;
        foreach(array_slice($pages,0,$cfg['pages'],true) as $url=>$row){
            if($row['score']<=0 || $row['score']<$best*0.45 || !$row['hits'])break;
            $body=ccat19_page($bot,$row,$cfg['bytes']-$used-strlen($url)-3);
            if($body==='' || isset($exclude[$url."\n".$body])){$partial++;break;}
            $used+=strlen($url)+strlen($body)+3;
            $full[$url]=$body;
            $pages[$url]['complete']=true;
            $pages[$url]['hits']=[['text'=>$body,'score'=>$row['score']]];
        }
    }
    return [count($full),$partial];
}
