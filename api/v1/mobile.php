<?php
require_once __DIR__.'/../../includes/functions.php';
require_once __DIR__.'/../../includes/job-seo.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
header('X-Content-Type-Options: nosniff');

function mobile_reply($data, $code=200) {
    http_response_code($code);
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function mobile_fail($message, $code=400) { mobile_reply(['error'=>$message],$code); }

try {
    $op=input('op','session');
    $me=current_user();
    $id=uid();
    $write=$op==='send';
    if ($_SERVER['REQUEST_METHOD']!==($write?'POST':'GET')) mobile_fail('Method not allowed',405);
    if ($op==='avatar') {
        if (!$me) mobile_fail('Please sign in.',401);
        $name=(string)($me['avatar']??'');
        $file=__DIR__.'/../../uploads/avatars/'.$name;
        if ($name==='' || basename($name)!==$name || !is_file($file) || is_link($file)) {
            mobile_fail('No profile photo.',404);
        }
        $type=@getimagesize($file)['mime']??'';
        if (!in_array($type,['image/jpeg','image/png','image/webp','image/gif'],true)) mobile_fail('Unsupported photo.',415);
        session_write_close();
        header('Content-Type: '.$type);
        readfile($file);
        exit;
    }
    if ($op==='session') {
        if (setting('mobile_messages_v1')!=='1') {
            q("CREATE TABLE IF NOT EXISTS mobile_messages (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                proposal_id INT UNSIGNED NOT NULL,
                sender_id INT UNSIGNED NOT NULL,
                body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX thread_order(proposal_id,id),
                FOREIGN KEY (proposal_id) REFERENCES proposals(id) ON DELETE CASCADE,
                FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            q("INSERT INTO settings(name,value) VALUES('mobile_messages_v1','1') ON DUPLICATE KEY UPDATE value='1'");
        }
        $user=null;
        if ($me) {
            $user=array_intersect_key($me,array_flip(['name','account_type','role','headline','bio','location','skills','profile_status']));
            $user['resume']=!empty($me['resume']);
            $user['avatar']=empty($me['avatar'])?null:hash('sha256',$me['avatar']);
            $user['verify']=needs_verification();
            $user['unread']=(int)notif_count();
            $user['views']=(int)($me['profile_views']??0);
            $user['email_alerts']=!empty($me['email_notifications']);
            $user['saved']=array_map('intval',q('SELECT job_id FROM saved_jobs WHERE user_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN));
            $user['applied']=array_map('intval',q('SELECT job_id FROM proposals WHERE freelancer_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN));
        }
        mobile_reply(['csrf'=>csrf_token(),'user'=>$user,'captcha'=>captcha_enabled(),
            'notices'=>isset($_SERVER['HTTP_X_TF_APP']) ? get_flashes() : []]);
    }
    if ($op==='guides') {
        require_once __DIR__.'/../../includes/guides.php';
        $articles=[];
        foreach (career_guides() as $guide) {
            $articles[]=array_intersect_key($guide,array_flip(['title','summary','body']));
        }
        mobile_reply(['rows'=>$articles]);
    }
    if ($op==='job') {
        $row=q("SELECT j.id,j.title,j.description,j.skills,j.location,j.location_type,j.experience,j.job_kind,
            j.deadline,j.budget_min,j.budget_max,j.budget_type,c.name company
            FROM jobs j JOIN users u ON u.id=j.client_id LEFT JOIN companies c ON c.id=j.company_id AND c.status='approved'
            WHERE j.id=? AND ".active_job_sql(),[(int)input('id')])->fetch();
        if (!$row) mobile_fail('This opening is no longer available.',404);
        $row['budget']=budget_label($row);
        $row['similar']=q("SELECT j.id,j.title,c.name company FROM jobs j JOIN users u ON u.id=j.client_id
            LEFT JOIN companies c ON c.id=j.company_id AND c.status='approved'
            JOIN jobs original ON original.id=?
            WHERE j.id<>original.id AND (j.title=original.title OR j.category_id=original.category_id)
            AND ".active_job_sql()." ORDER BY (j.title=original.title) DESC,(j.experience=original.experience) DESC,j.id DESC LIMIT 4",[$row['id']])->fetchAll();
        $row['saved']=$id && (bool)q('SELECT 1 FROM saved_jobs WHERE job_id=? AND user_id=?',[$row['id'],$id])->fetchColumn();
        $row['applied']=$id && (bool)q('SELECT 1 FROM proposals WHERE job_id=? AND freelancer_id=?',[$row['id'],$id])->fetchColumn();
        mobile_reply($row);
    }
    if (!$me) mobile_fail('Please log in again.',401);
    if (!is_seeker() && !is_employer()) mobile_fail('Use a student or employer account.',403);
    if ($op==='alerts') {
        require_once __DIR__.'/../../includes/alerts.php';
        $rows=q('SELECT id,keywords,category_id,job_kind,location_type,created_at,last_sent_at FROM job_alerts WHERE user_id=? ORDER BY id DESC',[$id])->fetchAll();
        foreach ($rows as $i=>$a) $rows[$i]['label']=alert_label($a);
        mobile_reply(['rows'=>$rows]);
    }
    if ($op==='saved') {
        mobile_reply(['rows'=>q("SELECT j.id,j.title,j.location FROM saved_jobs s JOIN jobs j ON j.id=s.job_id
             JOIN users u ON u.id=j.client_id WHERE s.user_id=? AND ".active_job_sql()." ORDER BY s.created_at DESC",[$id])->fetchAll()]);
    }
    if ($op==='notifications') {
        mobile_reply(['rows'=>q('SELECT message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 100',[$id])->fetchAll()]);
    }
    if ($op==='dashboard') {
        $employer=is_employer();
        $owner=$employer?'j.client_id':'p.freelancer_id';
        $apps=q("SELECT p.id,p.job_id,p.status,p.cover_letter,j.title,IF(j.client_id=?,s.name,COALESCE(c.name,u.name)) AS contact
            FROM proposals p JOIN jobs j ON j.id=p.job_id JOIN users s ON s.id=p.freelancer_id
            JOIN users u ON u.id=j.client_id LEFT JOIN companies c ON c.id=j.company_id
            WHERE $owner=? AND s.is_banned=0 AND u.is_banned=0 ORDER BY p.id DESC",[$id,$id])->fetchAll();
        $jobs=$employer?q('SELECT id,title,status FROM jobs WHERE client_id=? ORDER BY id DESC',[$id])->fetchAll():[];
        mobile_reply(['rows'=>$apps,'jobs'=>$jobs]);
    }
    if ($op!=='chat' && !$write) mobile_fail('Unknown request',404);
    if ($write) verify_csrf();
    $pid=(int)input('proposal');
    $thread=q("SELECT j.client_id,p.freelancer_id FROM proposals p JOIN jobs j ON j.id=p.job_id
        JOIN users s ON s.id=p.freelancer_id JOIN users u ON u.id=j.client_id
        WHERE p.id=? AND p.status IN ('pending','shortlisted','accepted')
        AND s.is_banned=0 AND u.is_banned=0 AND s.account_type='seeker' AND u.account_type='employer'
        AND (j.client_id=? OR p.freelancer_id=?)",[$pid,$id,$id])->fetch();
    if (!$thread) mobile_fail('Conversation unavailable.',403);
    if ($write) {
        if (needs_verification()) mobile_fail('Verify your email before sending messages.',403);
        $body=input('body');
        if ($body==='' || mb_strlen($body)>1500) mobile_fail('Enter 1 to 1500 characters.');
        if (rate_limited('mobile_chat',15,60)) mobile_fail('Please wait a minute.',429);
        $recipient=(int)$thread['client_id']===$id?(int)$thread['freelancer_id']:(int)$thread['client_id'];
        db()->beginTransaction();
        q('INSERT INTO mobile_messages(proposal_id,sender_id,body) VALUES(?,?,?)',[$pid,$id,$body]);
        notify($recipient,'New application message in Talent Freelancer. Open Chat in the mobile app.','dashboard.php',false);
        db()->commit();
    }
    $rows=q('SELECT id,sender_id=? AS mine,body,created_at FROM mobile_messages WHERE proposal_id=? ORDER BY id DESC LIMIT 100',[$id,$pid])->fetchAll();
    mobile_reply(['rows'=>array_reverse($rows)]);
} catch (Throwable $error) {
    if (db()->inTransaction()) db()->rollBack();
    mobile_fail('Service temporarily unavailable.',503);
}
