<?php
require_once __DIR__.'/social.php';
require_once __DIR__.'/planner.php';
require_once __DIR__.'/../guides.php';

function library_install()
{
    if (setting('banner_library_v2')==='1') return;
    q("CREATE TABLE IF NOT EXISTS banner_plans (
        ref_key VARCHAR(96) PRIMARY KEY, revision INT UNSIGNED NOT NULL DEFAULT 0,
        plan_day DATE NULL, format_name VARCHAR(20) NOT NULL DEFAULT 'square',
        INDEX by_day(plan_day)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if (!q("SHOW COLUMNS FROM banner_plans LIKE 'plan_time'")->fetch()) {
        q("ALTER TABLE banner_plans ADD plan_time CHAR(5) NULL");
    }
    q("INSERT INTO settings(name,value) VALUES ('banner_library_v2','1') ON DUPLICATE KEY UPDATE value='1'");
}

function library_day()
{
    return gmdate('Y-m-d',time()+19800);
}

function library_valid_day($day)
{
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$day);
    return $d && $d->format('Y-m-d')===$day && $day>=library_day() && $day<='2099-12-31';
}

function library_promo($badge,$title,$subtitle,$facts,$cta='Explore jobs',$link='/jobs.php')
{
    $url=SITE_URL.$link;
    return ['kind'=>'promo','badge'=>$badge,'title'=>$title,'subtitle'=>$subtitle,'facts'=>$facts,'cta'=>$cta,'url'=>$url,
        'caption'=>implode("\n",array_merge([$title,$subtitle],$facts,[$url,'#TalentFreelancer #Careers']))];
}

function library_key($text)
{
    return substr(hash('sha256',$text),0,12);
}

function library_items($only='')
{
    $items=[];
    $day=library_day();
    $now=strtotime($day.' UTC');
    $plans=[];
    foreach(q('SELECT * FROM banner_plans') as $plan) $plans[$plan['ref_key']]=$plan;
    $add=function($key,$category,$title,$source,$seed,$data) use (&$items,$plans,$only) {
        if (!$data || ($only!=='' && $only!==$key)) return;
        $plan=$plans[$key]??[];
        $rev=(int)($plan['revision']??0);
        // Coprime steps visit every one of the 108 styles before cycling.
        $design=$seed*11+$rev*10000000019;
        $data['caption']=studio_caption($category,$data,$design);
        $items[$key]=['time'=>$plan['plan_time']??'','key'=>$key,'group'=>$category,'name'=>$title,'source'=>$source,
            'design'=>$design,'revision'=>$rev,'date'=>$plan['plan_day']??'',
            'format'=>$plan['format_name']??'square','payload'=>$data,
            'version'=>library_key(json_encode([$design,$data],JSON_THROW_ON_ERROR))];
    };
    $jobs=[];
    if ($only==='' || preg_match('/^(job-|daily|weekly|freshers)/',$only)) {
        $single=preg_match('/^job-(\d+)$/D',$only,$match);
        $sql="SELECT j.id,j.title,j.location_type,j.location,j.description,j.experience,j.job_kind,
            j.budget_type,j.budget_min,j.budget_max,c.name,j.created_at FROM jobs j
            JOIN users u ON u.id=j.client_id JOIN companies c ON c.id=j.company_id AND c.user_id=j.client_id
            WHERE c.status='approved' AND u.account_type='employer' AND ".active_job_sql().
            ($single?' AND j.id=?':'').' ORDER BY j.created_at DESC,j.id DESC';
        foreach(q($sql,$single?[(int)$match[1]]:[]) as $job) {
            $id=(int)$job['id'];
            $card=social_job_card($job,$id,$id);
            if (!$card) continue;
            $jobs[$id]=[$card,$job['experience'],strtotime($job['created_at'].' UTC')];
            $add('job-'.$id,'jobs',$card['title'],$card['subtitle'],$id,$card);
        }
    }
    // Only use a validated first name on the private card and image. Keep captions generic.
    if ($only==='' || strpos($only,'welcome-')===0) {
        $seq=0;
        foreach(q("SELECT id, SUBSTRING_INDEX(TRIM(name),' ',1) AS first_name FROM users WHERE role='member' AND account_type='seeker' AND is_banned=0 AND profile_status='approved' ORDER BY id") as $member) {
            $seq++;
            $key='welcome-'.library_key('welcome/'.$member['id']);
            $greetings=['Welcome aboard!','Welcome, student!','Welcome to our community','Welcome, new talent!','Glad you joined us!','Welcome, learner!'];
            $card=library_promo('STUDENT WELCOME',$greetings[($seq-1)%6],'Talent Freelancer',['Discover opportunities','Build skills and find your next role'],'Explore opportunities','/');
            $card['kind']='student';
            $first=$member['first_name']??'';
            if (preg_match('/^[A-Za-z]{2,18}$/D',$first)) {
                $card['title']='Welcome, '.$first.'!';
            }
            $add($key,'students',$card['title'],'Student welcome '.$seq,1000000+(int)$member['id'],$card);
        }
    }
    if ($only==='' || strpos($only,'company-')===0) {
        foreach(q("SELECT c.id,c.name FROM companies c JOIN users u ON u.id=c.user_id WHERE c.status='approved' AND u.is_banned=0 ORDER BY c.id DESC") as $c) {
            $name=social_public_text($c['name'],38);
            if (!$name) continue;
            $add('company-'.$c['id'],'companies',$name,'Company welcome',2000000+$c['id'],
                library_promo('COMPANY WELCOME',$name,'Welcome to Talent Freelancer',['Explore our employer community'],'Meet the company','/'.url_company($c)));
        }
    }
    if ($only==='' || strpos($only,'guide-')===0) {
        $i=0;
        foreach (career_guides() as $slug=>$guide) {
            $title=trim(preg_split('/[:?]/',$guide['title'])[0]);
            $title=social_public_text(str_ireplace('resume','CV',$title),75);
            if (!$title) continue;
            $add('guide-'.$slug,'guides',$title,'Career blog',3000000+$i++,
                library_promo('CAREER GUIDE',$title,'Practical career advice',['Read the guide on Talent Freelancer'],'Read the guide','/guides.php?article='.rawurlencode($slug)));
        }
    }
    $seed=(int)gmdate('Ymd',$now);
    if ($jobs) {
        $top=[];
        $fresh=[];
        $week=0;
        foreach($jobs as $id=>[$card,$level,$posted]) {
            if ($posted>=$now+86400-7*86400-19800) $week++;
            if ($level==='entry' || stripos($card['title'],'fresher')!==false) $fresh[]=$card;
            if (count($top)<5 && !isset($top[$card['title']])) $top[$card['title']]=$id;
        }
        $count=count($top);
        $daily=library_promo('DAILY PICKS','Top '.$count.' jobs today',gmdate('j M Y',$now),
            ['Explore the roles in our caption','Applications are free']);
        $daily['picks']=array_keys($top);
        $lines=[];
        foreach($top as $title=>$id) $lines[]=$title.' | '.$jobs[$id][0]['subtitle']."\n".$jobs[$id][0]['url'];
        $daily['caption']=$daily['title']."\n\n".implode("\n\n",$lines)."\n#TalentFreelancer #Hiring";
        $add('daily','marketing','Daily Top '.$count,'Latest distinct roles',$seed,$daily);
        $add('weekly','marketing','Weekly hiring highlights','Last seven days',(int)gmdate('oW',$now),
            library_promo('WEEKLY HIGHLIGHTS',count($jobs).' open jobs','Talent Freelancer',[$week.' posted in the last 7 days','As of '.gmdate('j M Y',$now)]));
        if ($fresh) {
            $alert=library_promo('FRESHER ALERT','Entry level jobs',count($fresh).' open roles',[$fresh[0]['title'],$fresh[0]['subtitle']]);
            $alert['caption']=implode("\n",array_map(fn($d)=>$d['title'].' | '.$d['url'],array_slice($fresh,0,5)))."\n#Freshers #TalentFreelancer";
            $add('freshers','marketing','Fresher job alerts','Entry level and fresher roles',$seed+1,$alert);
        }
    }
    $tips=[
        ['Show your work','Link one relevant project','Explain the problem you solved'],
        ['Prepare for interviews','Practice a real example','Describe your role and the result'],
        ['Check your resume','Open your PDF on a phone','Check every project link'],
        ['Apply with care','Read the full role description','Never pay to apply'],
        ['Plan your commute','Confirm the shift and office location','Check the return journey too']
    ];
    [$headline,$one,$two]=$tips[(int)gmdate('z',$now)%count($tips)];
    $add('tips','marketing','Daily career tip','Rotates daily',$seed+2,
        library_promo('CAREER TIP',$headline,'Talent Freelancer',[$one,$two],'Explore guides','/guides.php'));
    foreach (['Diwali','Holi','Eid','Christmas','New Year','Independence Day','Republic Day','Teachers Day','International Womens Day'] as $i=>$occasion) {
        $add('event-'.$i,'events',$occasion,'Occasion greeting',4000000+$i,
            library_promo('CELEBRATE TOGETHER','Happy '.$occasion,'From Talent Freelancer',['Wishing you joy and new opportunities'],'Explore careers','/'));
    }
    return $items;
}

