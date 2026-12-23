<?php
// Public listing cards only. No user or application records are returned.
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('{"error":"GET required"}');
}
require_once __DIR__.'/../../includes/functions.php';
require_once __DIR__.'/../../includes/job-seo.php';
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
try {
    $where = active_job_sql();
    $params = [];
    $before = (int)input('before');
    if ($before > 0) {
        $where .= ' AND j.id < ?';
        $params[] = $before;
    }
    $query = mb_substr(input('q'), 0, 80);
    if ($query !== '') {
        $where .= " AND LOCATE(?, CONCAT_WS(' ',j.title,c.name,j.location,j.location_type,j.skills,cat.name)) > 0";
        $params[] = $query;
    }
    $limit = input('batch')==='100' ? 100 : 20;
    $rows = q("SELECT j.id,j.title,c.name AS company,j.location,j.location_type AS mode,
                      j.job_kind,j.experience,j.skills,j.description,j.created_at,cat.name category,
                      j.budget_min,j.budget_max,j.budget_type
               FROM jobs j JOIN users u ON u.id=j.client_id
               LEFT JOIN categories cat ON cat.id=j.category_id
               LEFT JOIN companies c ON c.id=j.company_id AND c.status='approved'
               WHERE $where ORDER BY j.id DESC LIMIT ".($limit+1), $params)->fetchAll(PDO::FETCH_ASSOC);
    $more = count($rows) > $limit;
    if ($more) array_pop($rows);
    $jobs = [];
    foreach ($rows as $r) {
        // Keep stipends and starting ranges labelled separately on the app cards.
        $label='Salary';
        $text=preg_replace_callback('/^\h*(?:\x{2022}\h*)?(Starting salary|Paid internship stipend):/imu',function($m) use (&$label) {
            $label=stripos($m[1],'stipend')!==false?'Stipend':'Starting';
            return 'Salary:';
        },$r['description']);
        $pay=salary_from_description($text)['value']??null;
        $jobs[] = ['id'=>(int)$r['id'],'title'=>$r['title'],'company'=>$r['company']??'',
            'location'=>$r['mode']==='remote'?'Remote':($r['location']??''),
            'mode'=>$r['mode'],'kind'=>$r['job_kind'],'level'=>$r['experience'],'skills'=>$r['skills']??'',
            'category'=>$r['category']??'','posted'=>str_replace(' ','T',$r['created_at']).'Z','pay'=>$pay,'payLabel'=>$pay?$label:null,
            'budget'=>budget_label($r)];
    }
    echo json_encode(['jobs'=>$jobs,'next'=>$more?(int)end($rows)['id']:null], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"error":"Jobs temporarily unavailable"}';
}
