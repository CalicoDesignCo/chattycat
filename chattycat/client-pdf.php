<?php
defined('ABSPATH') || exit;

// A single US Letter page with built-in PDF fonts. No external renderer, network
// call or permanent report file is required on the client's WordPress host.
final class CCat_Client_PDF {
    private $stream='';
    private const WIDTHS=[278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584]; // Helvetica Bold widths from ReportLab.
    private function color($hex) {
        return sprintf('%.3F %.3F %.3F rg ',hexdec(substr($hex,0,2))/255,hexdec(substr($hex,2,2))/255,hexdec(substr($hex,4,2))/255);
    }
    public function box($x,$y,$w,$h,$color) {
        $this->stream.=$this->color($color).sprintf("%.2F %.2F %.2F %.2F re f\n",$x,792-$y-$h,$w,$h);
    }
    public function text($x,$y,$size,$value,$ink='17333D',$bold=false,$width=535) {
        $s=preg_replace('/[\x00-\x1f\x7f]/',' ',(string)$value);
        $encoded=function_exists('iconv')?@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s):false;
        if ($encoded===false) $encoded=preg_replace('/[^\x20-\x7e]/','?',remove_accents($s));
        $n=0;
        for ($i=0;$i<strlen($encoded);$i++) {
            $n+=(self::WIDTHS[ord($encoded[$i])-32]??1000)*$size/1000;
            if ($n>$width) {$encoded=rtrim(substr($encoded,0,max(0,$i-3))).'...';break;}
        }
        $literal=strtr($encoded,["\\"=>"\\\\","("=>"\\(",")"=>"\\)"]);
        $this->stream.=$this->color($ink).'BT /'.($bold?'B':'R').' '.(int)$size.' Tf '.(int)$x.' '.(792-(int)$y).' Td ('.$literal.") Tj ET\n";
    }
    public function bytes() {
        $objects=[
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /R 4 0 R /B 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($this->stream)." >>\nstream\n".$this->stream.'endstream',
        ];
        $pdf="%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";
        $xref="xref\n0 7\n0000000000 65535 f \n";
        foreach ($objects as $i=>$object) {
            $xref.=sprintf("%010d 00000 n \n",strlen($pdf));
            $pdf.=($i+1)." 0 obj\n".$object."\nendobj\n";
        }
        return $pdf.$xref."trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}
function ccat_build_client_pdf($start,$end) {
    $s=ccat_summary($start->getTimestamp(),$end->getTimestamp(),'public','',false,false,true);
    $host=wp_parse_url(home_url('/'),PHP_URL_HOST);
    $name=wp_strip_all_tags(get_post_field('post_title',ccat_bot_id(),'raw'))?:$host;
    $range=$start->format('M j, Y').' - '.$end->modify('-1 day')->format('M j, Y');
    $tz=$start->getTimezone()->getName();
    $p=new CCat_Client_PDF();
    $navy='17333D';$green='226F60';$gray='47636A';$light='F1F6F5';$line='D8E6E3';
    $p->box(0,0,612,124,$navy);
    $p->box(0,124,612,4,'60C9AA');
    $p->text(36,29,10,'CHATTYCAT     /     CONVERSATION REPORT','8FE4C6',true);
    $p->text(36,64,25,$name,'FFFFFF',true);
    $p->text(36,88,12,$range.'    |    '.$tz,'FFFFFF');
    $p->text(36,107,10,$host,'C8DFDD');
    $tiles=['Unique chats'=>$s['chats'],'Bot replies'=>$s['messages'],'Link clicks'=>$s['hits'],'Information gaps'=>$s['flags']];
    $x=36;
    foreach ($tiles as $label=>$n) {
        $p->box($x,149,128,68,$light);
        $p->text($x+12,170,10,$label,$gray,true);
        $p->text($x+12,201,22,number_format($n),$green,true,110);
        $x+=137;
    }
    $total=$s['chats'];
    $p->text(36,247,15,'Conversation activity',$navy,true);
    if ($total) {
        $peak=max($s['daily']);
        $date=(new DateTimeImmutable(array_search($peak,$s['daily'],true),$start->getTimezone()))->format('M j');
        $p->text(36,268,11,number_format($s['followups']).' of '.number_format($total).' chats included a follow-up ('.round(100*$s['followups']/$total).'%).',$gray);
        $p->text(36,285,11,'Replies per chat averaged '.number_format($s['messages']/$total,2).'. Peak daily volume was '.number_format($peak).' on '.$date.'.',$gray);
    } else {
        $p->text(36,268,11,'No public chat replies were recorded in the available data for this period.',$gray);
        $p->text(36,285,11,'Check reporting coverage and confirm that the launcher is visible on key pages.',$gray);
    }
    $p->box(36,305,540,1,$line);
    $p->text(36,331,15,'Most mentioned topics',$navy,true);
    $p->text(495,331,9,'CHATS',$green,true);
    $p->text(36,350,10,'Keyword matches across '.number_format($total).' chats. Each chat counts once per topic and can appear in several.',$gray);
    $y=372;
    $topics=array_slice($s['topics'],0,5,true);
    foreach ($topics as $topic=>$n) {
        $p->text(36,$y+7,10,$topic,$navy,true,132);
        $p->box(174,$y-2,302,10,'E9F0EF');
        $p->box(174,$y-2,302*$n/max($topics),10,$green);
        $p->text(495,$y+7,11,number_format($n),$green,true,77);
        $y+=23;
    }
    if (!$topics) $p->text(36,383,11,'No matching topics were recorded for this period.',$gray);
    $y=max(422,$y+6);
    $p->box(36,$y,540,1,$line);
    $p->text(36,$y+26,15,'Information to review',$navy,true);
    $p->text(36,$y+45,10,number_format($s['open']).' open flags. Suggestions are grouped by topic and ranked by frequency.',$gray);
    $y+=58;
    $labels=ccat_client_topics();
    foreach (array_slice($s['needs'],0,3,true) as $topic=>$n) {
        $p->box(36,$y,540,44,$light);
        $p->box(36,$y,3,44,$green);
        $p->text(48,$y+17,11,$topic.'   /   '.number_format($n).($n===1?' flag':' flags'),$green,true);
        $p->text(48,$y+33,10,$labels[$topic][1],$navy,false,510);
        $y+=49;
    }
    if (!$s['needs']) $p->text(36,$y+13,11,'There are no open information gaps in this period.',$gray);
    $p->box(36,715,540,1,$line);
    $p->text(36,734,9,'Source  /  Retained public WordPress chats and tracked clicks. Preview traffic is excluded.',$gray);
    $p->text(36,749,9,'Chats count sessions with replies in this period. Flags are automated signals for review.',$gray);
    $p->text(36,771,9,'CHATTYCAT     /     CALICO DESIGN',$green,true);
    $p->text(529,771,9,'1     /     1',$gray,true);
    return $p->bytes();
}
