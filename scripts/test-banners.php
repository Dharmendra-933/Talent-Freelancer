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
foreach(range(0,107) as $i) $styles[]=banner_style($i);
expect_banner(count(array_unique($styles))===108,'Duplicate style');
foreach(BANNER_FORMATS as $format=>[$label,$width,$height]) {
    $png=banner_png($job,17,$format);
    $size=getimagesizefromstring($png);
    expect_banner($size[0]===$width && $size[1]===$height,'Wrong format: '.$label);
}
require_once __DIR__.'/../includes/banner/planner.php';
$images=[];
foreach(range(0,107) as $i) {
    $images[hash('sha256',banner_png($job,$i,'square',true))]=true;
}
expect_banner(count($images)===108,'Duplicate thumbnail');
$job['facts']=['Remote | Entry level'];
$job['title']='PHP Developer';
$caption=studio_caption('jobs',$job,0);
foreach(['#TechJobs','#RemoteJobs','#FresherJobs',$job['url']] as $token)
    expect_banner(strpos($caption,$token)!==false,'Missing '.$token);
$items=[];
foreach(range(1,30) as $id) {
    $job['title']='Developer '.($id===2?1:$id);
    $items['job-'.$id]=['group'=>'jobs','payload'=>$job,'date'=>'','time'=>''];
}
$items=['student'=>['group'=>'students','date'=>'','time'=>'']]+$items;
$day='2030-01-01';
$now=$day.' 09:01';
$batch=studio_slots($items,$day,$now,21);
expect_banner(count($batch)===20 && !isset($batch['job-2']) && !isset($batch['student']),'Capacity or duplicate failure');
expect_banner($batch['job-1']===[$day,'13:00'],'Past time selected');
foreach ($batch as $key=>[$date,$hour]) {
    $items[$key]['date']=$date;
    $items[$key]['time']=$hour;
}
expect_banner(!studio_slots($items,$day,$now,21),'Repeated batch scheduled');
expect_banner(!studio_slots($items,'2030-01-08',$now,1,'job-2','18:00'),'Duplicate role allowed');
expect_banner(!studio_slots($items,$day,$now,1,'student','13:00'),'Double booking');
expect_banner(count(studio_slots($items,'2030-01-08',$now,1,'job-1','13:00'))===1,'Reschedule failed');
echo "Passed privacy, 108 renders, formats, captions, scheduling and duplicates\n";
