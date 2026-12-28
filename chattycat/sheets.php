<?php
defined('ABSPATH') || exit;

// Only a Google workbook ID and a numeric tab ID survive normalization.
// Do not forward sharing parameters, client-supplied ranges or queries.
function ccat_sheet_link($input) {
    if(!is_string($input) || strlen($input)>2048)return null;
    $pattern='~\Ahttps://docs\.google\.com/spreadsheets/(?:u/\d+/)?d/(e/)?([A-Za-z0-9_-]{12,200})(?:/(edit|view|preview|htmlview|export|copy|pubhtml|pub))?/?(?:\?([^\s#\\\\]*))?(?:#([^\s\\\\]*))?\z~D';
    if(!preg_match($pattern,trim($input),$m))return null;
    $published=$m[1]!=='';
    if($published!==in_array($m[3]??'',['pub','pubhtml'],true))return null;
    $gid=null;
    foreach([$m[4]??'',$m[5]??''] as $portion){
        foreach(explode('&',$portion) as $param){
            [$name,$value]=array_pad(explode('=',$param,2),2,'');
            if(rawurldecode($name)!=='gid')continue;
            if(!ccat_sheet_gid($value) || ($gid!==null && $gid!==$value))return null;
            $gid=$value;
        }
    }
    $base='https://docs.google.com/spreadsheets/d/'.$m[1].$m[2];
    $link=$base.($published?'/pubhtml':'/edit');
    return compact('base','link','published','gid');
}
function ccat_sheet_gid($gid) {
    return is_string($gid) && preg_match('/^(?:0|[1-9][0-9]{0,9})$/D',$gid) && (float)$gid<=2147483647;
}
function ccat_sheet_fetch($book,$csv=false) {
    $target=$book['base'].($book['published']?'/pubhtml':'/htmlview');
    if($csv){
        if(!ccat_sheet_gid($book['gid']))throw new RuntimeException('Choose a specific sheet tab.');
        $target=$book['base'].($book['published']?'/pub?single=true&output=csv&gid=':'/export?format=csv&gid=').$book['gid'];
    }
    $mime=$csv?'text/csv':'text/html';
    $access='Check sharing. The selected tab must open without signing in and allow CSV export.';
    for($i=0;$i<=2;$i++){
        $response=wp_safe_remote_get($target,[
            'timeout'=>12,'redirection'=>0,'limit_response_size'=>2097153,
            'headers'=>['Accept'=>$mime,'Cache-Control'=>'no-cache'],'cookies'=>[],
        ]);
        if(is_wp_error($response))throw new RuntimeException('Could not reach Google Sheets. Retry the sync.');
        $code=wp_remote_retrieve_response_code($response);
        if($code===200)break;
        $next=wp_remote_retrieve_header($response,'location');
        if($csv && $i<2 && in_array($code,[301,302,303,307,308],true) && is_string($next)
            && preg_match('~\Ahttps://doc-[a-z0-9-]+-sheets\.googleusercontent\.com/[^\s\\\\#]+\z~iD',$next)){
            $target=$next;
            continue;
        }
        if($code===429 || $code>=500)throw new RuntimeException('Google Sheets returned HTTP '.(int)$code.'. Retry later.');
        throw new RuntimeException($access);
    }
    $type=strtolower(trim(explode(';',(string)wp_remote_retrieve_header($response,'content-type'))[0]));
    $body=wp_remote_retrieve_body($response);
    if($type!==$mime || ($csv && preg_match('~^\s*<(?:!doctype|html|head|body|form|script)\b~i',$body)))throw new RuntimeException($access);
    if(strlen($body)>2097152)throw new RuntimeException('The Google Sheets download exceeds 2 MiB. Use a smaller sheet.');
    if(str_contains($body,"\0") || !preg_match('//u',$body))throw new RuntimeException('Expected UTF-8 data from Google Sheets.');
    return preg_replace('/^\xEF\xBB\xBF/','',$body);
}
function ccat_sheet_tabs($book) {
    $html=ccat_sheet_fetch($book);
    // Parse only the viewer's serialized tab metadata. Never evaluate remote
    // scripts, use pageUrl as a fetch target or read cell HTML as chat content.
    $tabs=[];
    $pattern='~items\.push\(\{\s*name:\s*("(?:[^"\\\\]|\\\\.){0,1200}"),\s*pageUrl:\s*"[^"]{1,2048}",\s*gid:\s*"([0-9]+)"~';
    preg_match_all($pattern,$html,$matches,PREG_SET_ORDER);
    foreach($matches as $match){
        $gid=$match[2];
        if(!ccat_sheet_gid($gid))continue;
        $encoded=preg_replace_callback('/\\\\x([a-f0-9]{2})/i',static fn($m)=>'\\u00'.$m[1],$match[1]);
        $name=json_decode($encoded);
        $name=is_string($name)?sanitize_text_field($name):'';
        $tabs[$gid]=['gid'=>$gid,'name'=>$name!==''?$name:'Tab '.$gid];
    }
    if(!$tabs)throw new RuntimeException('No visible tabs found. Check that the sheet opens without signing in or publish the intended tab.');
    return $tabs;
}
function ccat_sheet_sync($url) {
    $book=ccat_sheet_link($url);
    if(!$book || !ccat_sheet_gid($book['gid']))throw new RuntimeException('Choose a specific sheet tab.');
    // Some export endpoints fall back to the first tab if the ID is gone.
    $tab=ccat_sheet_tabs($book)[$book['gid']]??null;
    if(!$tab)throw new RuntimeException('This tab is no longer visible. Check the tab and sharing settings.');
    $body=ccat_sheet_fetch($book,true);
    $fp=fopen('php://temp','w+');
    if(!$fp)throw new RuntimeException('Could not prepare the sheet for reading.');
    $headers=[];$used=[];$text='';$omitted=0;$rows=0;
    try{
        if(fwrite($fp,$body)!==strlen($body))throw new RuntimeException('Could not read the complete tab.');
        rewind($fp);
        while(($record=fgetcsv($fp,0,',','"',''))!==false){
            if(count($record)>18278)throw new RuntimeException('Too many columns. Use a narrower sheet.');
            $cells=[];
            foreach($record as $i=>$value){
                $value=trim(preg_replace('/[\s\p{Z}]+/u',' ',(string)$value));
                if($value!=='')$cells[$i]=$value;
            }
            if(!$cells)continue;
            if(!$headers){
                if(!ccat220_line_ok(implode(' ',$cells)))throw new RuntimeException('Restricted text in the heading row. Use visitor-safe column names.');
                foreach($record as $i=>$value){
                    $key=$cells[$i]??'Column '.($i+1);
                    while(isset($used[$key]))$key.=' ('.($i+1).')';
                    $used[$key]=true;
                    $headers[$i]=$key;
                }
                continue;
            }
            if(!ccat220_line_ok(implode(' ',$cells))){++$omitted;continue;}
            $values=[];
            foreach($cells as $i=>$value){
                $key=$headers[$i]??'Column '.($i+1);
                while(isset($values[$key]))$key.=' ('.($i+1).')';
                $values[$key]=$value;
            }
            // One record per line, with column names repeated so omissions
            // and empty cells can never shift a price or qualification.
            $line=wp_json_encode((object)$values,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if($line===false)throw new RuntimeException('Could not encode a complete row.');
            if(!ccat220_line_ok($line)){++$omitted;continue;}
            if(strlen($text)+strlen($line)+($rows?1:0)>262144)
                throw new RuntimeException('The tab exceeds 256 KiB after adding column labels. Split it into smaller tabs. No partial rows were imported.');
            $text.=($rows?"\n":'').$line;
            ++$rows;
        }
        if(!feof($fp))throw new RuntimeException('Could not read the complete tab.');
    }finally{fclose($fp);}
    if(!$rows)throw new RuntimeException('No eligible data rows. Include a header row followed by visitor-safe values.');
    return ['text'=>$text,'tab'=>$tab['name'],'rows'=>$rows,'omitted'=>$omitted];
}
add_action('wp_ajax_ccat_sheet_tabs',static function(){
    ccat_verify_admin();
    $book=ccat_sheet_link(wp_unslash($_POST['url']??''));
    if(!$book)wp_send_json_error('Paste a Google Sheets sharing or published link.');
    try{$tabs=ccat_sheet_tabs($book);}
    catch(RuntimeException $e){wp_send_json_error($e->getMessage());}
    wp_send_json_success(['tabs'=>array_values($tabs),'gid'=>$book['gid']]);
});
add_action('wp_ajax_ccat_document_preview',static function(){
    ccat_verify_admin();
    $id=ccat_bot_id();
    $url=wp_unslash($_POST['url']??'');
    if(!is_string($url) || !isset(ccat_docs($id)[$url]))wp_send_json_error('Source is not enabled.');
    $lib=ccat220_library($id,true,$url);
    if(!$lib['texts'])wp_send_json_error('No eligible content. Sync this source and check its status.');
    wp_send_json_success(['text'=>$lib['texts'][0],'filtered'=>$lib['filtered']]);
});
