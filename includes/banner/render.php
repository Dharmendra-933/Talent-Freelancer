<?php
const BANNER_FORMATS = [
    'square'=>['Square',1080,1080], 'facebook'=>['Facebook post',1200,1200],
    'instagram'=>['Instagram post',1080,1350], 'story'=>['Instagram story',1080,1920],
    'whatsapp'=>['WhatsApp status',1080,1920], 'linkedin'=>['LinkedIn post',1200,630]
];
const BANNER_FRAMES=['Studio','Editorial','Poster','Ticket','Spotlight','Notebook'];
const BANNER_ART=['Orbit','Staircase','Bloom','Ribbon','Prism','Wave'];

function banner_ready()
{
    if (!function_exists('imagettftext') || !function_exists('imagepng')) return false;
    foreach (['Lato-Black.ttf','Lato-Bold.ttf','Anton-Regular.ttf','BreeSerif-Regular.ttf','../../assets/img/logo.png'] as $file)
        if (!is_readable(__DIR__.'/'.$file)) return false;
    return true;
}

function banner_style($design)
{
    return BANNER_FRAMES[$design%6].' / '.BANNER_ART[intdiv($design,6)%6];
}

// Draw at the requested resolution. Leave breathing room for the controls on stories.
function banner_png(array $data,int $design,string $format='square',bool $thumb=false)
{
    if (!banner_ready() || !isset(BANNER_FORMATS[$format]) || $design<0) throw new RuntimeException('Invalid rendering request');
    [, $w,$h]=BANNER_FORMATS[$format];
    $job=$data['kind']==='job';
    $land=$w>$h;
    $story=$h>1600;
    $frame=$design%6;
    $art=intdiv($design,6)%6;
    $seed=hash('sha256',$design.'/'.$data['kind']);
    $colors=[
        [0x092043,0x0065bc,0x84eeff,0xe2f8ff],[0x18204a,0x5031bc,0xd0ff71,0xf2eeff],
        [0x102f31,0x00695c,0x77f5cb,0xdff9ee],[0x321841,0x86286f,0xffb5d9,0xffe9f9],
        [0x062762,0x144dae,0xffda53,0xeaf2ff],[0x421e28,0xb43218,0xffb88c,0xffefe2],
        [0x111f31,0x215674,0x96dbff,0xfff4cf]
    ];
    [$ink,$deep,$light,$paper]=$colors[$design%7];
    $dark=($job && !in_array($frame,[1,5],true)) || (!$job && $frame===2);
    $bg=$dark?$ink:$paper;
    $fg=$dark?0xffffff:$ink;
    $accent=$dark?$light:$deep;
    $im=imagecreatetruecolor($w,$h);
    imageantialias($im,true);
    $box=function($x,$y,$width,$height,$color) use ($im) {
        imagefilledrectangle($im,(int)$x,(int)$y,(int)($x+$width-1),(int)($y+$height-1),$color);
    };
    $dot=function($x,$y,$d,$color) use ($im) {
        imagefilledellipse($im,(int)$x,(int)$y,(int)$d,(int)$d,$color);
    };
    $pill=function($x,$y,$width,$height,$color) use ($box,$dot) {
        $r=$height/2;
        $box($x+$r,$y,$width-$height,$height,$color);
        $dot($x+$r,$y+$r,$height,$color);
        $dot($x+$width-$r,$y+$r,$height,$color);
    };
    $poly=function($pts,$col) use ($im) {
        $pts=array_map('intval',$pts);
        if (PHP_VERSION_ID>=80100) imagefilledpolygon($im,$pts,$col);
        else imagefilledpolygon($im,$pts,count($pts)/2,$col);
    };
    $text=function($value,$x,$base,$size,$max,$color,$center=false,$font='Lato-Bold') use ($im) {
        if ($value==='') return;
        $ttf=__DIR__.'/'.$font.'.ttf';
        $size=(int)$size;
        $bounds=imagettfbbox($size,0,$ttf,$value);
        $width=max(1,$bounds[2]-$bounds[0]);
        if ($width>$max) $size=max(7,(int)floor($size*($max-5)/$width));
        $bounds=imagettfbbox($size,0,$ttf,$value);
        $width=$bounds[2]-$bounds[0];
        if ($width>$max+2) throw new RuntimeException('Title too long');
        imagettftext($im,$size,0,(int)($x-($center?$width/2:0)-$bounds[0]),(int)$base,$color,$ttf,$value);
    };
    $box(0,0,$w,$h,$bg);
    $pad=$land?50:68;
    $top=$story?212:($land?26:44);
    $bottom=$h-($story?262:0);
    $foot=$bottom-($land?146:258);
    $center=!$land && ($frame===1 || $frame===4);
    $x=$center?$w/2:$pad;
    $titleWidth=$land?765:$w-2*$pad;
    $a=$land?100:($story?195:140);
    $cx=$land?976:($center?$w-52:$w-131);
    $cy=$land?195:($story?186:90);
    $paint=function($cx,$cy,$a) use ($dot,$box,$poly,$art,$bg,$light,$deep,$seed) {
        $n=hexdec(substr($seed,0,2))%35;
        switch($art) {
            case 0:
                for($i=0;$i<5;$i++) $dot($cx,$cy,($a*2.22+$n)*(1-$i*.19),[$deep,$light,$bg,$deep,$light][$i]);
                break;
            case 1:
                for($i=0;$i<6;$i++) {
                    $b=$a*(.3+$i*.28)+hexdec($seed[$i]);
                    $box($cx-$a+$i*$a*.345,$cy+$a-$b,$a*.26,$b,$i%2?$deep:$light);
                }
                break;
            case 2:
                for($i=0;$i<9;$i++) {
                    $v=$i*2*M_PI/9+$n;
                    $dot($cx+cos($v)*$a*.67,$cy+sin($v)*$a*.67,$a*.82,$i%2?$deep:$light);
                }
                $dot($cx,$cy,$a*.86,$bg);
                break;
            case 3:
                for($i=0;$i<4;$i++) {
                    $p=$cx-$a+$i*$a*.5;
                    $poly([$p,$cy-$a,$p+$a*.4,$cy-$a,$p+$a*.02,$cy+$a,$p-$a*.38,$cy+$a],$i%2?$deep:$light);
                }
                break;
            case 4:
                $poly([$cx-$a,$cy+$a,$cx-$n,$cy-$a,$cx+$a,$cy+$a],$deep);
                $poly([$cx-$a,$cy-$a*.33,$cx+$a,$cy-$a*.33,$cx,$cy+$a],$light);
                $dot($cx,$cy,$a*.45,$bg);
                break;
            case 5:
                for ($i=0;$i<7;$i++) {
                    $d=$a*(.8+.22*cos($i+$n));
                    $dot($cx-$a+$i*$a/3,$cy+sin($i*.8)*$a*.55,$d,$i%2?$light:$deep);
                }
        }
    };
    if ($frame===5) {
        $box(0,0,20,$h,$deep);
        for($i=0;$i<8;$i++) $dot(10,$top+$i*52,13,$light);
    }
    if ($frame===3) $box(0,0,$w,16,$light);
    $paint($cx,$cy,$a);
    if ($center) $paint($w-$cx,$cy,$a);
    $lx=$center?$w/2:$pad+($land?105:136);
    $logo=imagecreatefrompng(__DIR__.'/../../assets/img/logo.png');
    $lw=$land?162:214;
    $lh=round($lw*124/300);
    $pill($lx-($lw+58)/2,$top,$lw+58,$lh+30,0xffffff);
    imagecopyresampled($im,$logo,(int)($lx-$lw/2),$top+15,0,0,$lw,(int)$lh,imagesx($logo),imagesy($logo));
    $badge=$data['badge']??($job?['JOB ALERT','NOW HIRING','OPEN ROLE'][$design%3]:['NEW MEMBER','HELLO','JUST JOINED'][$design%3]);
    $start=$top+($land?147:($story?266:238));
    $span=$foot-$start;
    if ($frame===0 || $frame===3) {
        $bh=$land?45:64;
        $bw=$land?303:400;
        $pill($pad,$start-$bh*.75,$bw,$bh,$dark?$light:$deep);
        $text($badge,$pad+$bw/2,$start,$land?17:24,$bw-40,$dark?$ink:0xffffff,true,'Lato-Black');
    } else {
        $text($badge,$x,$start,$land?18:24,$land?475:600,$accent,$center,'Lato-Black');
    }
    $title=$data['title'];
    $font=['Lato-Black','BreeSerif-Regular','Anton-Regular','Lato-Black','Anton-Regular','BreeSerif-Regular'][$frame];
    if ($frame===2 || $frame===4) $title=strtoupper($title);
    $lines=[$title];
    $words=explode(' ',$title);
    if (strlen($title)>17 && count($words)>1) {
        $diff=PHP_INT_MAX;
        for($i=1;$i<count($words);$i++) {
            $one=implode(' ',array_slice($words,0,$i));
            $two=implode(' ',array_slice($words,$i));
            if (abs(strlen($one)-strlen($two))<$diff) {
                $diff=abs(strlen($one)-strlen($two));
                $lines=[$one,$two];
            }
        }
    }
    $titleColor=$fg;
    if ($frame===4) {
        $box(0,$start+$span*.066,$land?817:$w,$span*.405,$accent);
        $titleColor=$dark?$ink:0xffffff;
    }
    if ($frame===2) {
        $box($pad,$start+$span*.48,$titleWidth*.28,7,$light);
    }
    if ($frame===3) {
        $box(0,$start+$span*.49,$w,$span*.51,0xffffff);
        $fg=$ink;
        $accent=$deep;
    }
    $double=count($lines)===2;
    $size=min($double?66:90,$span*($double?.122:.18));
    if ($font==='Anton-Regular') $size*=.82;
    foreach ($lines as $i=>$line) $text($line,$x,$start+$span*($double?.235+$i*.175:.35),$size,$titleWidth,$titleColor,$center,$font);
    if (!empty($data['picks'])) {
        foreach ($data['picks'] as $i=>$title) {
            $column=$i%2;
            $text(($i+1).'. '.$title,$pad+$column*($titleWidth/2),$start+$span*(.61+intdiv($i,2)*.138),$land?16:22,$titleWidth/2-22,$fg);
        }
        $text($data['subtitle'],$pad+$titleWidth/2,$start+$span*.886,$land?15:21,$titleWidth/2-22,$accent);
    } else {
    $text($data['subtitle'],$x,$start+$span*.62,$land?24:35,$titleWidth,$accent,$center,'Lato-Black');
    foreach (array_slice($data['facts'],0,2) as $i=>$line) {
        $text($line,$x,$start+$span*(.758+$i*.123),$land?19:27,$titleWidth,$fg,$center);
    }
    }
    if ($frame===3) {
        for ($i=0;$i<$w;$i+=26) $box($i,$foot-6,14,3,$deep);
    } else {
        $startX=$center?$w/2-126:$pad;
        for($i=0;$i<16;$i++) $dot($startX+$i*16,$foot-($land?12:26),4+hexdec($seed[8+$i])%9,$i%3?$accent:$fg);
    }
    $tail=$frame===1?$deep:($frame===5?$light:($job?0xffffff:$ink));
    $tailInk=($tail===$ink || $tail===$deep)?0xffffff:$ink;
    $box(0,$foot,$w,$h-$foot,$tail);
    $leftQR=$job && !$land && $frame===4;
    $cta=$data['cta']??($job?'Scan to apply':'Explore opportunities');
    $tx=$leftQR?376:$pad;
    $base=$foot+($land?58:100);
    $site='talentfreelancer.com';
    if ($frame===0 || $frame===3) {
        $pill($tx,$foot+($land?18:34),$land?385:534,$land?57:88,$tailInk);
        $text($cta,$tx+($land?192:267),$base,$land?20:29,$land?352:485,$tail,true,'Lato-Black');
    } else {
        $text($cta,$tx,$base,$land?28:37,630,$tailInk,false,'Lato-Black');
    }
    $text($site,$tx,$foot+($land?120:199),$land?21:27,645,$tailInk);
    if ($job) {
        require_once __DIR__.'/qrcode.php';
        $qr=QRCode::getMinimumQRCode($data['url'],QR_ERROR_CORRECT_LEVEL_M);
        $n=$qr->getModuleCount();
        $scale=intdiv($land?240:256,$n+8);
        $r=intdiv(($n+8)*$scale,2);
        $qx=$leftQR?172:$w-($land?206:170);
        $qy=$land?($foot+10):($foot+129);
        $box($qx-$r,$qy-$r,2*$r+1,2*$r+1,0xffffff);
        for ($i=0;$i<$n;$i++) for ($j=0;$j<$n;$j++) if ($qr->isDark($i,$j))
            $box($qx-$r+($j+4)*$scale,$qy-$r+($i+4)*$scale,$scale,$scale,0);
    } else {
        for($i=0;$i<3;$i++) {
            $p=$w-310+$i*84;
            $t=$foot+($land?21:65);
            $s=$land?46:62;
            $poly([$p,$t,$p+24,$t,$p+24+$s,$t+$s,$p+24,$t+2*$s,$p,$t+2*$s,$p+$s,$t+$s],$tailInk);
        }
    }
    if ($thumb) {
        $preview=imagescale($im,420);
        if ($preview) $im=$preview;
    }
    ob_start();
    imagepng($im,null,4);
    return ob_get_clean();
}
