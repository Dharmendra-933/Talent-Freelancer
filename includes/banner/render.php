<?php
// No user-supplied images or remote resources. Return PNG bytes without writing public files.
function banner_ready()
{
    return function_exists('imagettftext') && function_exists('imagepng')
        && is_readable(__DIR__.'/Lato-Black.ttf') && is_readable(__DIR__.'/Lato-Bold.ttf')
        && is_readable(__DIR__.'/../../assets/img/logo.png');
}

function banner_png(array $data, int $design)
{
    if (!banner_ready()) throw new RuntimeException('Banner rendering requires GD and FreeType.');
    $job = $data['kind'] === 'job';
    $layout = $design % 6;
    $palettes = $job ? [
        [0x081a39,0x00d6e9,0xffdc45], [0x19214e,0xb3a2ff,0xcaff63],
        [0x122e31,0x50dfbd,0xffce89], [0x291648,0xff8bb8,0x95defe],
        [0x002f70,0x74dafa,0xffe777], [0x351c25,0xff9966,0xffe7a8],
        [0x171c26,0x96dbff,0xffb4a4]
    ] : [
        [0xe3f7ff,0x1362d9,0xffba30], [0xf5edff,0x6a38ce,0xff9581],
        [0xdff9ee,0x047768,0xffc340], [0xfff0e5,0xc54131,0x7ad8ce],
        [0xffedf3,0xa02c70,0xffbd37], [0xe8edff,0x304ad0,0x60deb6],
        [0xfff6ce,0x14588a,0xff836b]
    ];
    [$bg,$accent,$pop] = $palettes[$design % 7];
    // Independent colour shifts keep later cycles from returning to the same flat fills.
    $seed = hash('sha256', $data['kind'].'/'.$design);
    $shift = function($rgb,$factor) {
        $out=0;
        foreach ([0,8,16] as $bits) {
            $v=($rgb>>$bits)&255;
            $out |= (int)round($v*(1-$factor)+255*$factor)<<$bits;
        }
        return $out;
    };
    $bg=$shift($bg,hexdec(substr($seed,24,2))/2600);
    $ink = 0x0a1c37;
    $fg = $job ? 0xffffff : $ink;
    $im = imagecreatetruecolor(1080,1080);
    imageantialias($im,true);
    $box = function($x,$y,$w,$h,$color) use ($im) {
        imagefilledrectangle($im,$x,$y,$x+$w-1,$y+$h-1,$color);
    };
    $dot = function($x,$y,$d,$color) use ($im) {
        imagefilledellipse($im,$x,$y,$d,$d,$color);
    };
    $pill = function($x,$y,$w,$h,$color) use ($box,$dot) {
        $r = intdiv($h,2);
        $box($x+$r,$y,$w-$h,$h,$color);
        $dot($x+$r,$y+$r,$h,$color);
        $dot($x+$w-$r,$y+$r,$h,$color);
    };
    $text = function($value,$x,$base,$size,$max,$color,$center=false,$bold=false) use ($im) {
        $font = __DIR__.($bold ? '/Lato-Black.ttf':'/Lato-Bold.ttf');
        do {
            $bounds = imagettfbbox($size,0,$font,$value);
            $width = $bounds[2]-$bounds[0];
            if ($width <= $max) break;
            $size--;
        } while ($size >= 14);
        if ($width>$max) throw new RuntimeException('Text exceeds banner width.');
        imagettftext($im,$size,0,$center ? $x-intdiv($width,2) : $x,$base,$color,$font,$value);
    };
    $box(0,0,1080,1080,$bg);
    // Vary the geometric illustration as well as its palette and template.
    $step = 12 + hexdec($seed[31]);
    $size = 5 + hexdec($seed[30]) % 6;
    $center = in_array($layout,[1,4],true);
    $x = $center ? 540 : 66;
    $wide = $layout===2 ? 678 : 946;
    $offset = ($design * 37) % 91;
    switch ($layout) {
        case 0:
            for ($i=0;$i<5;$i++) $dot(975+$offset,-5,(540+$step*3)-(94+$size)*$i,[$accent,$bg,$pop,$bg,$accent][$i]);
            break;
        case 1:
            for ($i=0;$i<6;$i++) {
                $d=155+$offset-($size+10)*$i;
                $dot(10+$i*(27+$step),15+$i*25,$d,$i%2?$accent:$pop);
                $dot(1070-$i*(27+$step),15+$i*25,$d,$i%2?$pop:$accent);
            }
            break;
        case 2:
            $box(796,0,284,1080,$accent);
            for ($i=0;$i<4;$i++) {
                $dot(935,85+$i*178,176+2*$step,$i%2?$bg:$pop);
                $dot(919+$offset%39,85+$i*178,44+7*$size,$accent);
            }
            break;
        case 3:
            for ($i=0;$i<5;$i++) {
                $left=654+$i*87;
                $box($left,0,38+$step,36+$i*37+hexdec($seed[$i])*3,$i%2?$pop:$accent);
            }
            $box(0,240,14,485,$pop);
            break;
        case 4:
            for ($i=0;$i<4;$i++) {
                $w=110+$step*2-$i*22;
                $box(0,35+$i*51,$w,32,$i%2?$pop:$accent);
                $box(1080-$w,35+$i*51,$w,32,$i%2?$accent:$pop);
            }
            break;
        case 5:
            $dot(806,-8,355+$step*3,$pop);
            $dot(1000,53,358,$accent);
            $dot(1000,53,84+$size*11,$bg);
            break;
    }
    // A per-record mosaic adds variation even after the six layouts and seven palettes cycle.
    for ($i=0;$i<24;$i++) {
        $n = hexdec($seed[$i]);
        $dot(72+($i%12)*26,733+intdiv($i,12)*22,5+$n,$n%2?$accent:($job?$pop:$ink));
    }
    $logo=imagecreatefrompng(__DIR__.'/../../assets/img/logo.png');
    $lx=$center?540:190;
    $pill($lx-148,42,296,122,0xffffff);
    imagecopyresampled($im,$logo,$lx-108,58,0,0,216,89,imagesx($logo),imagesy($logo));
    $badge = $job ? ['JOB ALERT','NOW HIRING','OPEN ROLE'][$design%3] : ['NEW MEMBER','HELLO','JUST JOINED'][$design%3];
    if ($layout===0 || $layout===3) {
        $pill(64,204,286,70,$pop);
        $text($badge,207,251,24,256,$ink,true,true);
    } else {
        $text($badge,$x,262,25,590,$accent,$center,true);
    }
    if ($layout===1) {
        $box(130,248,150,4,$accent);
        $box(800,248,150,4,$accent);
    }
    if ($layout===4) {
        $box(0,292,1080,208,$accent);
        $fg=$job?$ink:0xffffff;
    }
    $name=$data['title'];
    $words=explode(' ',$name);
    $lines=[$name];
    if (strlen($name)>($wide<700?12:17) && count($words)>1) {
        $best=PHP_INT_MAX;
        for($i=1;$i<count($words);$i++) {
            $a=implode(' ',array_slice($words,0,$i));
            $b=implode(' ',array_slice($words,$i));
            if (abs(strlen($a)-strlen($b))<$best) {
                $best=abs(strlen($a)-strlen($b));
                $lines=[$a,$b];
            }
        }
    }
    foreach ($lines as $i=>$line) $text($line,$x,(count($lines)>1?370:414)+$i*96,count($lines)>1?66:85,$wide,$fg,$center,true);
    $fg=$job?0xffffff:$ink;
    if ($layout===3) {
        $box(0,498,1080,582,0xffffff);
        $box(0,498,1080,8,$pop);
        $fg=$ink;
        $text($data['subtitle'],$x,568,33,$wide,$ink,false,true);
    } else {
        $text($data['subtitle'],$x,561,34,$wide,$accent,$center,true);
    }
    foreach ($data['facts'] as $i=>$fact) $text($fact,$x,628+$i*58,26,$wide,$fg,$center);
    $qrX=915;
    $cta=$job?'Scan to apply':'Explore opportunities';
    $site='talentfreelancer.com';
    if ($layout===2) {
        $qrX=938;
        $pill(60,843,542,92,$job?$pop:$accent);
        $text($cta,331,904,27,492,$job?$ink:0xffffff,true,true);
        $text($site,66,1012,27,665,$fg);
    } elseif ($layout===4 || $layout===1) {
        $qrX=$layout===4?169:911;
        $mid=$job?($layout===4?674:405):540;
        if ($layout===1) {
            $dot(540,1640,1710,$job?$pop:$ink);
        } else {
            $box(0,810,1080,270,$job?0xffffff:$ink);
        }
        $text($cta,$mid,922,39,660,$job?$ink:0xffffff,true,true);
        $text($site,$mid,991,24,660,$job?$ink:0xffffff,true);
    } elseif ($layout===5) {
        $box(0,793,1080,287,$job?$accent:$ink);
        $text($site,62,884,33,678,$job?$ink:0xffffff,false,true);
        $text($cta.'  >',64,983,28,680,$job?$ink:$pop,false,true);
    } else {
        $box(0,810,1080,270,$job?0xffffff:$ink);
        if ($layout===3) $box(66,798,655,4,0xd7e3ee);
        $pill(60,849,504,86,$job?$pop:0xffffff);
        $text($cta,312,905,26,458,$ink,true,true);
        $text($site,66,1014,28,663,$job?$ink:0xffffff,false,true);
    }
    if ($job) {
        $box($qrX-128,817,256,256,0xffffff);
        require_once __DIR__.'/qrcode.php';
        $qr=QRCode::getMinimumQRCode($data['url'],QR_ERROR_CORRECT_LEVEL_M);
        $n=$qr->getModuleCount();
        $scale=intdiv(256,$n+8);
        $half=intdiv($n*$scale,2);
        for ($r=0;$r<$n;$r++) for ($c=0;$c<$n;$c++) {
            if ($qr->isDark($r,$c)) $box($qrX-$half+$c*$scale,945-$half+$r*$scale,$scale,$scale,0);
        }
    } elseif (!$center) {
        imageantialias($im,false);
        for ($i=0;$i<3;$i++) {
            $cx=$layout===2?824+$i*76:740+$i*102;
            imagesetthickness($im,18);
            imageline($im,$cx,883,$cx+54,937,$i===2?($layout===2?$ink:$pop):0xffffff);
            imageline($im,$cx+54,937,$cx,991,$i===2?($layout===2?$ink:$pop):0xffffff);
        }
    }
    ob_start();
    imagepng($im,null,6);
    return ob_get_clean();
}
