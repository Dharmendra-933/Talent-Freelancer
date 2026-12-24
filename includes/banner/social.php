<?php
require_once __DIR__.'/../job-seo.php';
require_once __DIR__.'/render.php';

require_once __DIR__.'/facebook.php';

const SOCIAL_OPTIONS = [
    'qualification'=>['Student','BCA','BBA','B.Tech','B.Com','BA','B.Sc','MCA','MBA','Graduate','Diploma','Postgraduate'],
    'level'=>['Fresher','Experienced'],
    'skill'=>['Excel','Graphic Design','Video Editing','Sales','Customer Support','Digital Marketing','Content Writing','Accounting','Data Analysis','PHP','Python','Java','React','Web Development','Recruitment','SEO','UI Design']
];

function social_install()
{
    if (setting('social_schema')==='1') return;
    q("CREATE TABLE IF NOT EXISTS social_cards (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kind VARCHAR(10) NOT NULL, source_id INT UNSIGNED NOT NULL, owner_id INT UNSIGNED NOT NULL,
        variant INT UNSIGNED NOT NULL DEFAULT 0, choices VARCHAR(500) NOT NULL DEFAULT '{}', fingerprint CHAR(64) DEFAULT NULL, content_key CHAR(64) DEFAULT NULL,
        phase VARCHAR(18) NOT NULL DEFAULT 'draft', consent_at DATETIME NULL, approved_by INT UNSIGNED NULL,
        approved_at DATETIME NULL, attempted_at DATETIME NULL, remote_id VARCHAR(100) NULL,
        UNIQUE KEY source(kind,source_id), INDEX queue(phase,approved_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    q("INSERT INTO settings(name,value) VALUES ('social_schema','1') ON DUPLICATE KEY UPDATE value='1'");
}

// Only jobs created after activation. Never import the historical backlog.
function social_job_drafts()
{
    q("INSERT INTO settings(name,value) SELECT 'social_job_start',COALESCE(MAX(id),0) FROM jobs
        ON DUPLICATE KEY UPDATE name='social_job_start'");
    $start=q("SELECT value FROM settings WHERE name='social_job_start'")->fetchColumn();
    if (!is_numeric($start)) return;
    $jobs=q("SELECT j.id,j.client_id FROM jobs j
        JOIN companies c ON c.id=j.company_id AND c.user_id=j.client_id
        JOIN users u ON u.id=j.client_id
        LEFT JOIN social_cards sc ON sc.kind='job' AND sc.source_id=j.id
        WHERE j.id>? AND sc.id IS NULL AND c.status='approved' AND u.account_type='employer'
        AND ".active_job_sql()." ORDER BY j.id LIMIT 100",[(int)$start])->fetchAll();
    foreach ($jobs as $job) {
        q("INSERT INTO social_cards(kind,source_id,owner_id) VALUES('job',?,?)
           ON DUPLICATE KEY UPDATE source_id=VALUES(source_id)",[$job['id'],$job['client_id']]);
    }
}

function social_choices($post)
{
    $out=['first'=>($post['first']??'')==='1'];
    foreach (['qualification','level','skill','skill2'] as $key) {
        $v=$post[$key]??'';
        if ($v!=='' && in_array($v,SOCIAL_OPTIONS[$key==='skill2'?'skill':$key],true)) $out[$key]=$v;
    }
    return $out;
}

function social_public_text($value,$limit)
{
    // Reject contacts, links, identifiers and unsupported glyphs instead of guessing how to redact them.
    $value=trim((string)$value);
    if ($value==='' || strlen($value)>$limit || !preg_match('~^[a-zA-Z0-9 &()+/.,\'-]+$~D',$value)
        || preg_match('~[0-9].*[0-9].*[0-9]|www|https?|\b(?:call|phone|whatsapp|email|aadhaar|aadhar|gmail|contact|address|street|road|flat|sector|lane|plot|house|dob|resume|mobile(?!\s+(?:app|developer|development)\b))\b|[a-z0-9]\.[a-z]{2,}\b~i',$value)) return '';
    return $value;
}

function social_design($row)
{
    // Disjoint ranges for each variation. A new variation changes both layout and palette.
    return (int)$row['id']+4294967297*(int)$row['variant'];
}

function social_payload($row,$private=false)
{
    $id=(int)$row['source_id'];
    $owner=(int)$row['owner_id'];
    if ($row['kind']==='student') {
        $user=q("SELECT name,profile_status FROM users WHERE id=? AND account_type='seeker' AND role='member' AND is_banned=0",[$owner])->fetch();
        if (!$user || $id!==$owner || (!$private && $user['profile_status']!=='approved')) return null;
        $options=json_decode($row['choices'],true) ?: [];
        $first=explode(' ',trim($user['name']))[0];
        $name=!empty($options['first']) && preg_match('/^[A-Za-z]{2,18}$/D',$first) ? $first : '';
        $skills=[];
        foreach (['skill','skill2'] as $k) if (in_array($options[$k]??'',SOCIAL_OPTIONS['skill'],true)) $skills[]=$options[$k];
        $facts=[];
        foreach (['qualification','level'] as $k) if (in_array($options[$k]??'',SOCIAL_OPTIONS[$k],true)) $facts[]=$options[$k];
        $data=['kind'=>'student','title'=>$name!=='' ? $name.'!' : 'New member!',
            'subtitle'=>'Welcome to Talent Freelancer','facts'=>array_values(array_filter([implode('  /  ',$facts),implode('  +  ',array_unique($skills))])),
            'url'=>SITE_URL.'/'];
        $lead=['Welcome to our community','A new start at Talent Freelancer','Meet our newest member'][$row['id']%3];
        $data['caption']=$lead.($name ? ', '.$name : '')."!\n".implode("\n",$data['facts'])."\n".SITE_URL."/ \n#TalentFreelancer #CareerCommunity";
        return $data;
    }
    $j=q("SELECT j.title,j.location_type,j.location,j.description,j.experience,j.job_kind,j.budget_type,j.budget_min,j.budget_max,c.name
        FROM jobs j JOIN users u ON u.id=j.client_id JOIN companies c ON c.id=j.company_id AND c.user_id=j.client_id
        WHERE j.id=? AND j.client_id=? AND c.status='approved' AND u.account_type='employer' AND ".active_job_sql(),[$id,$owner])->fetch();
    if (!$j) return null;
    return social_job_card($j,$id,(int)$row['id']);
}

function social_job_card($j,$id,$design)
{
    $clean=str_ireplace(['node.js','next.js','react.js','vue.js'],['Node JS','Next JS','React JS','Vue JS'],$j['title']);
    $title=social_public_text($clean,56);
    $company=social_public_text($j['name'],38);
    if (!$title || !$company || preg_match('/[^ ]{25}/',$title)) return null;
    $city=strtolower(trim(explode('(',explode(',',(string)$j['location'])[0])[0]));
    $cities=['gurgaon','gurugram','delhi','new delhi','mumbai','pune','bangalore','bengaluru','hyderabad','chennai','noida','jaipur','kolkata','faridabad','ghaziabad','ahmedabad','chandigarh'];
    $location=['remote'=>'Remote','onsite'=>'On-site','hybrid'=>'Hybrid'][$j['location_type']]??'';
    if ($j['location_type']!=='remote' && in_array($city,$cities,true)) $location=ucwords($city).' / '.$location;
    $exp=['entry'=>'Entry level','intermediate'=>'Intermediate','expert'=>'Expert'][$j['experience']]??'';
    $kind=['fulltime'=>'Full-time','parttime'=>'Part-time','contract'=>'Contract','freelance'=>'Freelance'][$j['job_kind']]??'';
    $salary=salary_from_description($j['description']);
    $pay='';
    if ((float)$j['budget_min']>0 || (float)$j['budget_max']>0) {
        if (!$salary && (float)$j['budget_min']<=(float)$j['budget_max']) $pay=str_replace("\u{2013}",'-',budget_label($j));
    } elseif ($salary) {
        $v=$salary['value'];
        $pay='INR '.number_format($v['minValue']).' - '.number_format($v['maxValue']).' / '.strtolower($v['unitText']);
    }
    $facts=[implode('  |  ',array_filter([$location,$kind,$exp]))];
    if ($pay) $facts[]=$pay;
    $url=SITE_URL.'/job/'.$id;
    $lead=['Job alert','Now hiring','Open role'][$design%3];
    return ['kind'=>'job','title'=>$title,'subtitle'=>$company,'facts'=>$facts,'url'=>$url,
        'caption'=>"$lead: $title at $company\n".implode("\n",$facts)."\nApply: $url\n#TalentFreelancer #Hiring"];
}

function social_digest($data,$row)
{
    return hash('sha256',json_encode([social_design($row),$row['kind'],TF_TARGET_PAGE,$data,hash_file('sha256',__DIR__.'/render.php'),
        hash_file('sha256',__DIR__.'/../../assets/img/logo.png')],JSON_THROW_ON_ERROR));
}

function social_valid($row)
{
    $data=social_payload($row);
    $authorized = $row['consent_at'] || ($row['kind']==='job' && $row['approved_by'] && $row['approved_at']);
    return $data && $authorized && hash_equals((string)$row['fingerprint'],social_digest($data,$row)) ? $data : null;
}

function social_worker_ready()
{
    if (!is_file(__DIR__.'/worker.php')) return false;
    if (PHP_SAPI==='cli') return getenv('TF_SOCIAL_RELEASE')==='facebook-approved';
    $age=time()-(int)setting('social_worker_at','0');
    return $age>=0 && $age<=1800;
}

function social_page()
{
    if (!social_worker_ready() || !tf_fb_ready()) return '';
    try { return tf_fb_token(tf_fb_record()) ? TF_TARGET_PAGE : ''; }
    catch (PDOException $e) { return ''; }
}

function social_content_key($data)
{
    return hash('sha256',strtolower(json_encode([$data['kind'],$data['title'],$data['subtitle'],$data['facts']])));
}

function social_enabled()
{
    return social_page() && setting('social_enabled_for','')===social_page() && banner_ready() && function_exists('curl_init');
}


function social_locked(callable $action)
{
    if (!(int)q("SELECT GET_LOCK('tf_social_publish',5)")->fetchColumn()) throw new RuntimeException('Busy');
    try { return $action(); }
    finally { q("SELECT RELEASE_LOCK('tf_social_publish')"); }
}

function social_transition($id,$action,$post)
{
    $r=q('SELECT * FROM social_cards WHERE id=?',[$id])->fetch();
    if (!$r) return false;
    $owner=(int)$r['owner_id']===uid() && !is_admin();
    $phase=$r['phase'];
    if ($owner && $action==='withdraw') {
        $next = $r['attempted_at'] ? 'removal' : 'draft';
        if ($phase==='removed') return false;
        q("UPDATE social_cards SET phase=?,fingerprint=NULL,choices='{}',consent_at=NULL,approved_by=NULL,approved_at=NULL WHERE id=?",[$next,$id]);
        return true;
    }
    if (is_admin() && $action==='removed' && in_array($phase,['removal','uncertain','sending'],true)) {
        q("UPDATE social_cards SET phase='removed',fingerprint=NULL,remote_id=NULL,choices='{}' WHERE id=?",[$id]);
        return true;
    }
    if (is_admin() && $action==='reject' && in_array($phase,['review','queued'],true)) {
        q("UPDATE social_cards SET phase='draft',consent_at=NULL,fingerprint=NULL,approved_at=NULL,approved_by=NULL WHERE id=?",[$id]);
        return true;
    }
    if (($owner || (is_admin() && $r['kind']==='job')) && $phase==='draft' && $action==='rotate') {
        q("UPDATE social_cards SET variant=variant+1 WHERE id=?",[$id]);
        return true;
    }
    if ($owner && $phase==='draft' && $action==='customize' && $r['kind']==='student') {
        q('UPDATE social_cards SET choices=? WHERE id=?',[json_encode(social_choices($post)),$id]);
        return true;
    }
    $data=social_payload($r);
    if (!$data || !banner_ready() || !social_page() || !is_string($post['digest']??null)
        || !hash_equals(social_digest($data,$r),$post['digest'])) return false;
    if (is_admin() && $r['kind']==='job' && $phase==='draft' && $action==='queue_job'
        && ($post['checked']??'')==='1' && !$r['attempted_at'] && social_enabled()) {
        return q("UPDATE social_cards SET phase='queued',approved_by=?,approved_at=UTC_TIMESTAMP(),
            fingerprint=?,content_key=? WHERE id=? AND phase='draft' AND attempted_at IS NULL",
            [uid(),$post['digest'],social_content_key($data),$id])->rowCount()===1;
    }
    if ($owner && $phase==='draft' && $action==='request' && ($post['consent']??'')==='1'
        && ($r['kind']==='job' || ($post['adult']??'')==='1')) {
        q("UPDATE social_cards SET phase='review',consent_at=UTC_TIMESTAMP(),fingerprint=? WHERE id=?",[$post['digest'],$id]);
        return true;
    }
    if (is_admin() && $phase==='review' && $action==='approve' && ($post['checked']??'')==='1' && social_valid($r)) {
        q("UPDATE social_cards SET phase='queued',approved_by=?,approved_at=UTC_TIMESTAMP(), content_key=? WHERE id=?",[uid(),social_content_key($data),$id]);
        return true;
    }
    return false;
}
