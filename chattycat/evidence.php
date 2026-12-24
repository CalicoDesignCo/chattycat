<?php
defined('ABSPATH') || exit;

// A price, capacity or policy needs an intact source unit and evidence for the
// visitor's specific request. The selector's intent alone cannot relax a check.
function ccat_price_question($q) {
    return (bool)preg_match('/[$€£]\s*\d|\b(?:how much|how expensive|pricing|prices?|costs?|rates?|fares?|fees?|charge[sd]?|dollars?|USD|EUR|GBP)\b/iu',$q);
}
function ccat_capacity_question($q) {
    return (bool)preg_match('/\b(?:capacity|how many (?:\w+ ){0,3}(?:seats?|people|guests?|passengers?|bags?|suitcases?|riders?)|(?:\d+|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|thirteen|fourteen|fifteen|sixteen|seventeen|eighteen|nineteen|twenty|thirty|forty|fifty|sixty|seventy|eighty|ninety|hundred)[ -](?:passengers?|people|guests?|seats?|riders?|adults?|bags?|suitcases?)|(?:party|group) of \d+|(?:fit|seat|hold|carry|accommodate) (?:all )?\d+)\b/iu',$q);
}
function ccat_policy_question($q) {
    return (bool)preg_match('/\b(?:polic(?:y|ies)|refund\w*|cancel\w*|confirm\w*|guarantee\w*|deposit\w*|require\w*|restrict\w*|allowed|permitted|waiv\w*|minimum|maximum|deadline\w*|exceptions?|notice|eligib\w*|discounts?|surcharges?|included|free|immediate|all.inclusive)\b/iu',$q);
}
function ccat_evidence_match($quote,$faq,$website,$strict,$docs='') {
    if ($quote==='' || strlen($quote)>1000 || ccat_sensitive($quote,false)) return false;
    foreach (preg_split('/\R/u',$faq) as $line) {
        if ($quote===trim($line)) return '';
    }
    // A shorter duplicate in scraped copy must not defeat an approved FAQ condition.
    if (str_contains($faq,$quote)) return false;
    if ($docs!=='') {
        if (in_array($quote,explode("\n",$docs),true)) return '';
        if (str_contains($docs,$quote)) return false;
    }
    foreach (explode("\n\n",$website) as $passage) {
        [$url,$text]=array_pad(explode("\n",$passage,2),2,'');
        if (!ccat_valid_source($url,ccat_origin()) || !str_contains($text,$quote) || ccat_sensitive($url,false)) continue;
        if ($quote===trim($text) && !str_contains($text,'[excerpt]')) return $url;
        if ($strict) continue;
        // Preserve sentence boundaries for ordinary facts from longer pages.
        $pattern='~(?:^|[.!?]\s+)'.preg_quote($quote,'~').'(?=$|\s)~u';
        if (preg_match('/[.!?]$/u',$quote) && preg_match($pattern,$text) && !ccat_policy_question($text)) return $url;
        if (preg_match('~^(?:https://[^\s]+|[^\s@]+@[^\s@]+)$~iu',$quote) &&
            preg_match('~(?:^|[\s(]|mailto:)'.preg_quote($quote,'~').'(?=$|[\s)])~u',$text)) return $url;
    }
    return false;
}
function ccat_check_terms($question,$quote,$pricing,$capacity) {
    $day='/\b(monday|tuesday|wednesday|thursday|friday|saturday|sunday|weekday|weekend)s?\b/iu';
    preg_match_all($day,$question,$asked);
    foreach ($asked[1] as $word) if (!preg_match('/\b'.preg_quote($word,'/').'s?\b/iu',$quote)) return false;
    if ($pricing) {
        if (!preg_match('/[$€£]\s*\d|\d[\d.,]*\s*(?:USD|dollars?|EUR|GBP)\b|\b(?:free of charge|no charge|complimentary)\b/iu',$quote)) return false;
        if (preg_match_all('/[$€£]\s*[\d.,]*\d|\b\d+(?:\.\d+)?\s*(?:USD|dollars?|EUR|GBP)\b/iu',$question,$matches)) {
            foreach ($matches[0] as $amount) if (!preg_match('/'.preg_quote($amount,'/').'(?!\d|[.,]\d)/iu',$quote)) return false;
        }
    }
    if ($capacity) {
        $unit='(?:passengers?|people|guests?|seats?|riders?|persons?|adults?|bags?|suitcases?)';
        if (!preg_match('/\b(?:\d+\s*[- ]?'.$unit.'|(?:capacity(?: of)?|seats?|fits?|holds?|accommodates?|carries)\s*(?:up to\s*)?:?\s*\d+)\b/iu',$quote)) return false;
        if (preg_match('/\b(?:luggage|bags?|suitcases?|baggage)\b/iu',$question) && !preg_match('/\b(?:luggage|bags?|suitcases?|baggage)\b/iu',$quote)) return false;
        if (preg_match('/\b(?:one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|thirteen|fourteen|fifteen|sixteen|seventeen|eighteen|nineteen|twenty|thirty|forty|fifty|sixty|seventy|eighty|ninety|hundred)[ -]'.$unit.'\b/iu',$question)) return false;
        // A luggage count cannot stand in for a passenger count or vice versa.
        preg_match_all('/\b(\d+)[ -](passengers?|people|guests?|seats?|riders?|adults?|bags?|suitcases?)\b/iu',$question,$counts,PREG_SET_ORDER);
        foreach ($counts as $match) {
            $units=preg_match('/bag|suitcase/i',$match[2])?'(?:bags?|suitcases?)':'(?:passengers?|people|guests?|seats?|riders?|persons?|adults?)';
            if (!preg_match('/\b'.$match[1].'[ -]'.$units.'\b/iu',$quote)) return false;
        }
        preg_match_all('/\b\d+\b/',$question,$numbers);
        foreach ($numbers[0] as $n) if (!preg_match('/\b'.$n.'\b/',$quote)) return false;
    }
    // Do not match a different service just because both passages mention a rate or policy.
    $skip='a an the at by in from for to with of on do does did is it its are am we you i me your our my us this that there these those how many what much which can could would will should please tell give get need like want know find cost costs price prices fare fares fees fee pricing rate rates charge charges any per each about and or if only all still be confirmed confirm confirmation required require guaranteed policy capacity have has fit hold seats people passengers guests party group luggage bags baggage suitcases single one up available request mean means already after once when needed';
    if (preg_match('/\badvance notice\b/i',$question) && preg_match('/\badvance (?:arrangement|reservation|booking|registration)s?\b/i',$quote)) {
        $question=preg_replace('/\badvance notice\b/i','advance',$question);
    }
    $words=preg_split('/[^\pL]+/u',strtolower($question),-1,PREG_SPLIT_NO_EMPTY);
    $topics=array_diff(array_unique($words),explode(' ',$skip));
    foreach ($topics as $word) {
        if (strlen($word)<3 || preg_match($day,$word)) continue;
        if (str_starts_with($word,'cancel') && preg_match('/\bcancel\w*/iu',$quote)) continue;
        if (in_array($word,['booking','reservation'],true) && preg_match('/\b(?:booking|reservation)s?\b/iu',$quote)) continue;
        $root=preg_quote(rtrim($word,'s'),'/');
        if (!preg_match('/\b'.$root.'s?\b/iu',$quote)) return false;
    }
    return true;
}
function ccat_verified_source($question,$quote,$faq,$website,$pricing,$capacity,$docs='') {
    $policy=ccat_policy_question($question);
    if (ccat_price_question($quote) && preg_match('/[$€£]\s*\d|\b(?:dollars?|USD|EUR|GBP)\b/iu',$quote)) $pricing=true;
    $strict=$pricing || $capacity || $policy || ccat_price_question($quote) || ccat_capacity_question($quote) || ccat_policy_question($quote);
    $source=ccat_evidence_match($quote,$faq,$website,$strict,$docs);
    if ($source===false) return false;
    if (($pricing || $capacity || $policy) && !ccat_check_terms($question,$quote,$pricing,$capacity)) return false;
    if ($policy && !ccat_policy_question($quote) && !preg_match('/\b(?:only|must|never|cannot|not|advance)\b/iu',$quote)) return false;
    return $source;
}
