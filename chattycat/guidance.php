<?php
defined('ABSPATH') || exit;

function ccat12_titles($bot,$answer) {
    $out=[];if(!str_contains($answer,'https://')) return $out;
    $links=get_post_meta($bot,'_ccat_page_ids',true);
    foreach(explode("\n",$answer) as $url) {
        if (!str_starts_with($url,'https://') || !in_array($url,ccat_pages($bot),true)) continue;
        $pid=(int)($links[$url]??0);
        if(!$pid || ccat_visible_post($pid,$url)) $out[$url]=ccat12_title($url,(array)get_post_meta($bot,ccat_source_key($url),true),$pid);
    }
    return $out;
}
function ccat12_bookings() {
    if(!ccat12_limits()['discover']) return [];
    $id=ccat_bot_id();$linked=get_post_meta($id,'_ccat_page_ids',true);
    $matches=[];
    foreach(ccat_pages($id) as $url) {
        $pid=(int)($linked[$url]??0);
        if(!$pid || wp_parse_url($url,PHP_URL_QUERY)!==null || ccat_sensitive($url,false)) continue;
        $slug=ccat12_norm(basename(wp_parse_url($url,PHP_URL_PATH)));
        $title=ccat12_title($url,[],$pid);
        $pattern='/^(?:book(?: now| online| an appointment| a visit)?|online booking|make a reservation|reservations|schedule (?:online|an appointment)|request an appointment)$/';
        if(!preg_match($pattern,$slug) && !preg_match($pattern,ccat12_norm($title))) continue;
        if(!ccat_visible_post($pid,$url)) continue;
        $s=get_post_meta($id,ccat_source_key($url),true);
        if(empty($s['text']) || !empty($s['error']) || empty($s['success']) ||
            (!empty($s['revision']) && get_post_field('post_modified_gmt',$pid)!==$s['revision'])) continue;
        if(ccat12_index_for($s)['lines']) $matches[$url]=$title;
    }
    return $matches;
}
function ccat12_booking_reply($plan,$c) {
    if(!empty($c['booking_url']) || !ccat12_limits()['discover']) return null;
    $options=ccat12_bookings();
    if(count($options)<2) return null;
    $choice=ccat12_norm($plan['utterance']);
    $matched=[];
    foreach($options as $url=>$title) {
        $path=ccat12_norm(wp_parse_url($url,PHP_URL_PATH));
        if($choice!=='' && !in_array($choice,['book','book online','booking','reservations'],true)
            && ($choice===ccat12_norm($title) || str_contains(' '.$path.' ',' '.$choice.' '))) $matched[]=$url;
    }
    if(count($matched)===1) return ccat_response(ccat_say('book_intro')."\n".$matched[0]);
    $titles=array_values(array_unique($options));
    return ccat_clarify_reply(ccat_say('which_booking'),count($titles)===count($options)?$titles:[]);
}
// Only verified, distinctive site terms are eligible for a spelling suggestion.
function ccat12_suggestion($q,$titles) {
    $words=array_keys(ccat12_terms($q));
    $dict=[];$best=[];
    foreach($titles as $title) {
        foreach(preg_split('/[^\pL]+/u',$title,-1,PREG_SPLIT_NO_EMPTY) as $word) {
            if(strlen($word)<4 || strlen($word)>32) continue;
            $dict[ccat12_norm($word)]=$word;
        }
    }
    if(preg_match('/^([a-z]{3,6}) for (men|women|kids|children)$/D',ccat12_norm($q),$m)) {
        foreach($titles as $title) if(preg_match('/\b([a-z]+'.preg_quote($m[1],'/').') for '.$m[2].'\b/i',$title,$match)) $best[$m[1]][$match[1]]=true;
        if(count($best[$m[1]]??[])===1) return [$m[1],array_key_first($best[$m[1]]).' for '.$m[2]];
    }
    foreach($words as $w) {
        if(in_array($w,['falling','about','would','know','make','while','might','services','offer','there','looking','today','hours','open','booking','please','special','before','after','details','could','price','called','available','losing','their','often','visit','right','first','think','work','hair','want'],true) || !preg_match('/^[a-z]{3,32}$/D',(string)$w) || isset($dict[$w]) || !str_contains(' '.ccat12_norm($q).' ',' '.$w.' ')) continue;
        foreach($dict as $k=>$word) {
            if(strlen($w)===3 && str_ends_with($k,$w) && strlen($k)>=5 && strlen($k)<=8 && !in_array($w,['ing','ion','ers','and','day','men','age','one','our','ave','can','car','ice','red'],true)) {
                $best[$w][$word]=true;continue;
            }
            if(strlen($w)<5 || abs(strlen($w)-strlen($k))>1 || substr($w,0,2)!==substr($k,0,2)) continue;
            if ($w===$k.'s' || $k===$w.'s') continue;
            if(levenshtein($w,$k)===1) $best[$w][$word]=true;
        }
    }
    foreach($best as $term=>$set) {
        if(count($set)!==1) continue;
        $word=array_key_first($set);
        if(preg_match('/\bfor (men|women|kids|children)\b/i',$q,$m)) {
            foreach($titles as $t) if(stripos($t,$word.' '.$m[0])!==false) {$word.=' '.strtolower($m[0]);break;}
        }
        return [$term,$word];
    }
    return null;
}
function ccat12_disambiguate(&$plan,$history,$c) {
    if(!empty($plan['link_request']) && !empty($history[0]->answer)) {
        // Recheck the current website allowlist before repeating a previous link.
        $titles=ccat12_titles(ccat_bot_id(),$history[0]->answer);
        if($titles)return ccat_response(ccat_say('page_link')."\n".implode("\n",array_slice(array_keys($titles),0,2)));
    }
    if(!in_array($plan['topic'],['book','fact','which_topic','ack'],true)) return null;
    $q=$plan['utterance'];$last=$history[0]??null;
    $waiting=$last && $last->dialogue==='ask';
    if($waiting && str_starts_with($last->answer,ccat_say('which_booking'))) {
        if($choice=ccat12_booking_reply($plan,$c)) {
            if(!empty($choice['answer']) && str_contains($choice['answer'],"\nhttps://")) return $choice;
        }
    }
    if($plan['topic']==='book') {
        ccat_trace('search','Booking settings and eligible site destinations');
        return ccat12_booking_reply($plan,$c);
    }
    if(!empty($c['restrictions']) || !in_array($plan['topic'],['fact','which_topic'],true)) return null;
    $norm=ccat12_norm($q);
    $yes=in_array($norm,['yes','yep','yes please','correct','that s right',ccat12_norm(ccat_say('confirm_yes'))],true);
    $no=in_array($norm,['no','nope','no thanks',ccat12_norm(ccat_say('confirm_no'))],true);
    if($waiting && $no && str_starts_with($last->answer,ccat_say('mean_prefix').' ')) return ccat_clarify_reply(ccat_say('which_topic'));
    $prior=$waiting && $yes && str_starts_with($last->answer,ccat_say('mean_prefix').' ');
    if(!$prior && ($plan['topic']!=='fact' || $plan['history'] || ccat_price_question($q) || ccat_policy_question($q))) return null;
    $index=ccat_library_index(ccat_bot_id());
    $titles=array_column($index,'title','url');
    $original=$prior?$last->question:$q;
    if($suggestion=ccat12_suggestion($original,$titles)) {
        [$term,$word]=$suggestion;
        $ask=ccat_say('mean_prefix').' '.$word.'?';
        if($prior && $last->answer===$ask) {
            $replace=explode(' ',$word)[0];
            $plan['question']=preg_replace('/\b'.preg_quote($term,'/').'\b/iu',$replace,$original,1);
            $plan['topic']='fact';$plan['summary']['focused_request']=$plan['question'];
            $plan['confirmed']=$word;
            ccat_trace('resolved','Confirmed · '.$plan['question']);
            return null;
        }
        if(!$prior) {
            ccat_trace('search','Term matched in approved titles · '.$word);
            return ccat_clarify_reply($ask,[ccat_say('confirm_yes'),ccat_say('confirm_no')]);
        }
    }
    if($prior) return ccat_clarify_reply(ccat_say('which_topic'));
    if(preg_match('/^(?:do i have|am i (?:in|going through)|could i have|is this)\s+(.+)$/i',$norm,$m)
        && !preg_match('/\b(?:reservation|booking|appointment|order|account|to|time|any|enough)\b/',$m[1])) {
        $topic=$m[1];$urls=[];
        foreach($titles as $url=>$title) {
            if(strlen($topic)<4 || !str_contains(' '.ccat12_norm($title).' ',' '.$topic.' ')) continue;
            if(preg_match('~/(?:news-and-blog|blogs?|articles?|resources?|learn)/~i',$url) || preg_match('/^(?:what|understanding|signs|guide)\b/i',$title)) $urls[]=$url;
        }
        // A title alone cannot establish that the linked article covers the question.
        $urls=array_values(array_filter($urls,static function($url)use($topic){
            $s=get_post_meta(ccat_bot_id(),ccat_source_key($url),true);
            if(empty($s['success']) || !empty($s['error']))return false;
            foreach(ccat12_index_for($s,$url)['lines'] as $line)
                if($line!==$topic && str_contains(' '.$line.' ',' '.$topic.' '))return true;
            return false;
        }));
        // General education first. A related treatment article can appear earlier in the catalog.
        $scores=[];
        foreach($urls as $url) {
            $name=ccat12_norm($titles[$url]);
            $scores[$url]=($name===$topic?100:0)
                +(preg_match('/^(?:what (?:happens|is|are)|understanding|signs|symptoms|guide|introduction|overview)\b/',$name)?40:0)
                -(preg_match('/\b(?:treatments?|therapy|injections?|costs?|pricing|packages?|optimization)\b/',$name)?35:0);
        }
        usort($urls,static fn($a,$b)=>($scores[$b]<=>$scores[$a])?:strcmp($a,$b));
        if(count($urls)>1 && $scores[$urls[0]]===$scores[$urls[1]])return null;
        if($urls && (preg_match('/\b(?:menopause|perimenopause|rosacea|acne|alopecia|melasma|eczema|hair loss|pcos)\b/',$topic)
            || preg_match('/\b(?:symptoms|diagnosis|treatment|health|syndrome)\b/i',$titles[$urls[0]]))) {
            ccat_trace('selected',$urls[0]);ccat_trace('checks','Educational link only · no personal assessment');
            return ccat_response(ccat_say('education')."\n".$urls[0],ccat_action_routes($c)['human']?'human':'');
        }
    }
    return null;
}
function ccat12_topic_help($question,$sources,$config) {
    if(!empty($config['restrictions'])) return false;
    $q=ccat12_norm($question);
    if(preg_match('/\b(?:hair (?:is )?(?:falling out|shedding|thinning)|losing (?:my )?hair|hair loss)\b/',$q)) {
        $matches=[];
        foreach($sources as $row) {
            $url=$row['page']??'';
            if($url && preg_match('~/(?:services?|treatments?|programs?)/[^/]*(?:hair-restoration|hair-growth|hair-loss)~i',$url)
                && preg_match('/hair (?:restoration|growth|loss)/i',$row['text'])) {
                $matches[$url]=true;
            }
        }
        if(count($matches)===1){
            $url=array_key_first($matches);
            ccat_trace('selected',$url);ccat_trace('checks','Approved service information only');
            return ccat_response(ccat_say('programs')."\n".$url,ccat_action_routes($config)['human']?'human':'');
        }
    }
    return false;
}

