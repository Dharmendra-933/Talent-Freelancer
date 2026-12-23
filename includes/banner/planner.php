<?php
const LIBRARY_TIMES=['09:00','13:00','18:00'];

function studio_caption($group,$data,$design)
{
    if ($group!=='jobs') {
        $tags=['students'=>'#StudentLife #CareerGrowth','companies'=>'#Employers #Hiring',
            'guides'=>'#CareerAdvice #JobSearch','events'=>'#Community','marketing'=>'#JobSearch'];
        return str_replace(' #Careers','',$data['caption']).' '.$tags[$group];
    }
    $role=$data['title'];
    $facts=implode("\n",$data['facts']);
    $tags=['#TalentFreelancer','#Hiring'];
    foreach (['developer|programmer'=>'TechJobs','sales'=>'SalesJobs','designer'=>'DesignJobs',
        'marketing|seo'=>'MarketingJobs','support'=>'CustomerSupport','recruiter|hr'=>'HRJobs',
        'accountant'=>'AccountingJobs','analyst'=>'AnalystJobs'] as $pattern=>$tag) {
        if (preg_match('/\b('.$pattern.')\b/i',$role)) $tags[]='#'.$tag;
    }
    foreach (['Remote'=>'RemoteJobs','Entry level'=>'FresherJobs','Hybrid'=>'HybridJobs','Freelance'=>'Freelance'] as $word=>$tag)
        if (stripos($facts,$word)!==false) $tags[]='#'.$tag;
    $company=$data['subtitle'];
    $intro=["$company is hiring for $role.","$role opening at $company","Now hiring at $company - $role","Explore this opening at $company - $role"];
    return $intro[$design%4]."\n".$facts."\n\nReview the job and apply\n".$data['url']."\n".implode(' ',array_slice($tags,0,5));
}

function studio_identity($item)
{
    if ($item['group']!=='jobs') return $item['key'];
    $d=$item['payload'];
    return strtolower(preg_replace('/[^a-z0-9|+#]+/i','',implode('|',[$d['title'],$d['subtitle'],$d['facts'][0]??''])));
}

// Reserve slots across formats. A job remains a duplicate even after regenerating its artwork.
function studio_slots($items,$start,$now,$limit,$target='',$time='')
{
    $busy=$seen=$count=$result=[];
    foreach ($items as $key=>$item) {
        if (!$item['date'] || $key===$target) continue;
        $day=$item['date'];
        $count[$day]=($count[$day]??0)+1;
        $busy[$day.' '.$item['time']]=true;
        $seen[studio_identity($item)]=true;
    }
    $open=[];
    for ($i=0;$i<($target?1:7);$i++) {
        $day=gmdate('Y-m-d',strtotime($start.' UTC')+86400*$i);
        $remaining=3-($count[$day]??0);
        foreach (LIBRARY_TIMES as $hour) {
            $slot=$day.' '.$hour;
            if ($remaining<=0 || ($time && $hour!==$time) || $slot<=$now || isset($busy[$slot])) continue;
            $open[]=[$day,$hour];
            $remaining--;
        }
    }
    foreach ($items as $key=>$item) {
        if (!$open || count($result)>=$limit) break;
        if ($target ? $target!==$key : ($item['group']!=='jobs' || $item['date'])) continue;
        $identity=studio_identity($item);
        if (isset($seen[$identity])) continue;
        $seen[$identity]=true;
        $result[$key]=array_shift($open);
    }
    return $result;
}

function studio_schedule($target,$start,$time,$format,$version)
{
    db()->beginTransaction();
    try {
        q("SELECT value FROM settings WHERE name='banner_library_v2' FOR UPDATE")->fetch();
        $items=library_items();
        if ($target && (!isset($items[$target]) || !hash_equals($items[$target]['version'],$version))) {
            throw new DomainException('Refresh the library before scheduling this item.');
        }
        $slots=studio_slots($items,$start,gmdate('Y-m-d H:i',time()+19800),$target?1:21,$target,$time);
        foreach ($slots as $key=>[$day,$hour]) {
            q("INSERT INTO banner_plans(ref_key,plan_day,plan_time,format_name) VALUES(?,?,?,?)
               ON DUPLICATE KEY UPDATE plan_day=?,plan_time=?,format_name=?",[$key,$day,$hour,$format,$day,$hour,$format]);
        }
        db()->commit();
        return count($slots);
    } catch(Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
