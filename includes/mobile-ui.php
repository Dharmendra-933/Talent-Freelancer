<?php
function mobile_icon($name) {
    static $paths=[
        'home'=>'M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z',
        'jobs'=>'M5 6h14q2 0 2 2v10q0 2-2 2H5q-2 0-2-2V8q0-2 2-2ZM9 6V3h6v3M3 11q9 4 18 0M12 12v3',
        'save'=>'M6 3h12q1 0 1 1v17l-7-5-7 5V4q0-1 1-1Z',
        'profile'=>'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21v-2c0-7 16-7 16 0v2Z',
        'grid'=>'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
        'bell'=>'M4 17c4-5-2-13 8-13s4 8 8 13ZM10 20q2 3 4 0M12 2v2',
        'office'=>'M3 21V4h12v17M15 10h6v11H2M7 8h.5M11 8h.5M7 12h.5M11 12h.5M8 21v-5h2v5',
        'book'=>'M12 6Q7 3 2 5v14q5-2 10 1 5-3 10-1V5q-5-2-10 1v14',
        'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0ZM15 15l6 6',
        'location'=>'M20 10q0 5-8 12Q4 15 4 10a8 8 0 0 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
        'filters'=>'M3 7h4m4 0h10M3 17h10m4 0h4M11 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0ZM17 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0Z',
        'down'=>'M6 9l6 6 6-6',
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="'.$paths[$name].'"/></svg>';
}


function mobile_pay($job) {
    require_once __DIR__.'/job-seo.php';
    $description=preg_replace('/^\h*(?:\x{2022}\h*)?(?:Starting salary|Paid internship stipend):/imu','Salary:', $job['description']);
    $salary=salary_from_description($description)['value']??null;
    if (!$salary) return ['Budget',budget_label($job),''];
    $label=stripos($job['description'],'internship stipend:')!==false?'Stipend':(stripos($job['description'],'Starting salary:')!==false?'Starting salary':'Salary');
    return [$label,"\u{20B9}".number_format($salary['minValue'])." \u{2013} ".number_format($salary['maxValue']),strtolower($salary['unitText'])];
}
function mobile_saved($jobId) {
    static $ids=null;
    if (!uid()) return false;
    if ($ids===null) $ids=array_flip(q('SELECT job_id FROM saved_jobs WHERE user_id=?',[uid()])->fetchAll(PDO::FETCH_COLUMN));
    return isset($ids[$jobId]);
}
