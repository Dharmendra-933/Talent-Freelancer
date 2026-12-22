<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../includes/banner/render.php';
$dir=$argv[1];
if (!is_dir($dir)) mkdir($dir);
$sheet=imagecreatetruecolor(1200,900);
$seen=[];
for ($i=0;$i<12;$i++) {
    $d=$i<6 ? ['kind'=>'job','title'=>['PHP Developer','Social Media Manager','Customer Support','Junior Graphic Designer','Data Analyst','Frontend Developer'][$i],
        'subtitle'=>'Sample vacancy','facts'=>['Gurugram / On-site  |  Full-time  |  Entry level','INR 25,000 - 45,000 / month'],'url'=>'https://talentfreelancer.com/jobs.php']
        : ['kind'=>'student','title'=>['Ananya!','Riya!','Aditya!','Rahul!','Priya!','Aman!'][$i-6],'subtitle'=>'Welcome to Talent Freelancer','facts'=>['BCA  /  Fresher','Graphic Design  +  Content Writing']];
    $bytes=banner_png($d,$i);
    if (isset($seen[md5($bytes)])) throw new RuntimeException('Duplicate');
    $seen[md5($bytes)]=true;
    file_put_contents($dir.'/'.$i.'.png',$bytes);
    $sample=imagecreatefromstring($bytes);
    imagecopyresampled($sheet,$sample,300*($i%4),300*intdiv($i,4),0,0,298,298,1080,1080);
}
imagepng($sheet,$dir.'/sheet.png');
