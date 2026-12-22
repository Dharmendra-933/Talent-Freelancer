<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../includes/banner/social.php';
function expect_banner($ok,$what) { if (!$ok) throw new RuntimeException($what); }
$private=['phone'=>'9999999999','email'=>'private@example.org','avatar'=>'private.jpg','resume'=>'private.pdf','address'=>'Home','dob'=>'2000-01-01','aadhaar'=>'123456781234'];
expect_banner(social_choices($private+['skill'=>'Call 9999999999'])===['first'=>false],'Unexpected private fields');
foreach($private as $value) expect_banner(!social_public_text($value,56) || $value==='Home','Contact text escaped validation');
$student=['kind'=>'student','title'=>'New member!','subtitle'=>'Welcome to Talent Freelancer','facts'=>['Graduate','Graphic Design']];
$job=['kind'=>'job','title'=>'Technical Support Engineer','subtitle'=>'Example Company','facts'=>['Gurugram / On-site','INR 20,000 - 30,000 / month'],'url'=>'https://talentfreelancer.com/job/123'];
foreach([$student,$job] as $data) {
    $seen=[];
    foreach(array_merge(range(1,12),[43,85,127]) as $id) {
        $number=social_design(['id'=>$id,'variant'=>0]);
        $next=social_design(['id'=>$id,'variant'=>1]);
        expect_banner($number%6!==$next%6 && $number%7!==$next%7,'Unchanged design');
        $png=banner_png($data,$number);
        $size=getimagesizefromstring($png);
        expect_banner($size[0]===1080 && $size[1]===1080 && $size['mime']==='image/png','PNG dimensions');
        $key=hash('sha256',$png);
        expect_banner(!isset($seen[$key]),'Duplicate banner with identical input');
        $seen[$key]=true;
    }
}
$styles=[];
foreach(range(0,35) as $i) $styles[]=banner_style($i);
expect_banner(count(array_unique($styles))===36,'Duplicate style');
foreach(BANNER_FORMATS as $format=>[$label,$width,$height]) {
    $png=banner_png($job,17,$format);
    $size=getimagesizefromstring($png);
    expect_banner($size[0]===$width && $size[1]===$height,'Wrong format: '.$label);
}
echo "Passed privacy, 36 styles and all sizes\n";
