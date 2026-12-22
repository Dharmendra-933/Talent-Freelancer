<?php
// Deadlines are inclusive, using the site's UTC clock.
function active_job_sql()
{
    return "j.status = 'open' AND u.is_banned = 0 AND (j.deadline IS NULL OR j.deadline >= UTC_DATE())";
}

function job_topics()
{
    static $topics;
    if (isset($topics)) return $topics;
    $topics = [];
    $from = " FROM jobs j JOIN users u ON u.id=j.client_id WHERE " . active_job_sql();
    $city = "LOWER(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(j.location, ',', 1), '(', 1)))";
    $city = "CASE WHEN $city='gurugram' THEN 'gurgaon' WHEN $city='bengaluru' THEN 'bangalore' ELSE $city END";
    $local = " AND j.location_type <> 'remote'";
    foreach (q("SELECT $city city, COUNT(*) n $from $local GROUP BY city HAVING COUNT(*) >= 2 ORDER BY n DESC, city")->fetchAll() as $row) {
        $name = $row['city'];
        if (!preg_match('/^[a-z]+(?: [a-z]+){0,3}$/D', $name) || in_array($name, ['india','remote','anywhere','worldwide','pan india','work from home'])) continue;
        $label = $name === 'gurgaon' ? 'Gurgaon (Gurugram)' : ucwords($name);
        $topics['jobs-in-' . slugify($name)] = ["Jobs in $label", "$city = ? $local", $name];
    }
    foreach (q("SELECT c.id,c.name FROM categories c JOIN jobs j ON j.category_id=c.id JOIN users u ON u.id=j.client_id WHERE " . active_job_sql() . " GROUP BY c.id,c.name HAVING COUNT(*) >= 2 ORDER BY COUNT(*) DESC,c.id")->fetchAll() as $c) {
        $topics['jobs-category-' . pretty_url_segment($c)] = [$c['name'].' Jobs', 'j.category_id = ?', $c['id']];
    }
    $names = ['parttime'=>'Part-Time Jobs','fulltime'=>'Full-Time Jobs','contract'=>'Contract Jobs','freelance'=>'Freelance Jobs'];
    foreach (q("SELECT j.job_kind kind, COUNT(*) n $from GROUP BY j.job_kind HAVING COUNT(*) >= 2")->fetchAll() as $row) {
        $kind = $row['kind'];
        if (isset($names[$kind])) $topics['jobs-' . $kind] = [$names[$kind], 'j.job_kind = ?', $kind];
    }
    if (q("SELECT COUNT(*) $from AND j.location_type='remote'")->fetchColumn() >= 2) {
        $topics['jobs-remote'] = ['Remote & Work From Home Jobs', 'j.location_type = ?', 'remote'];
    }
    return $topics;
}

function pretty_url_segment($category)
{
    return rtrim($category['id'].'-'.slugify($category['name']), '-');
}

function job_topic_links()
{
    $links = job_topics();
    if (!$links) return;
    echo '<nav class="container section" aria-label="Browse jobs"><h2>Browse jobs</h2><div style="display:flex;flex-wrap:wrap;gap:.6rem;margin-top:1rem">';
    foreach ($links as $path => $topic) {
        echo '<a class="btn btn-sm btn-outline" href="jobs.php?topic='.e($path).'">'.e($topic[0]).'</a>';
    }
    echo '</div></nav>';
}

function salary_from_description($text)
{
    // Only explicitly labelled INR ranges. Never convert a project budget.
    $amount = '([1-9]\d{0,8}|[1-9]\d{0,2}(?:,\d{2})*,\d{3})';
    $pattern = '/^\h*(?:\x{2022}\h*)?Salary:\h*(?:\x{20B9}|INR)\h*'.$amount.'\h*(?:-|\x{2013}|\x{2014}|to)\h*(?:\x{20B9}|INR)?\h*'.$amount.'\h+per\h+(hour|month|year)\b/imu';
    if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER) !== 1) return null;
    [, $low, $high, $unit] = $matches[0];
    $min = (int)str_replace(',', '', $low);
    $max = (int)str_replace(',', '', $high);
    if ($min >= $max || $max > 999999999) return null;
    return ['@type'=>'MonetaryAmount', 'currency'=>'INR', 'value'=>[
        '@type'=>'QuantitativeValue', 'minValue'=>$min, 'maxValue'=>$max, 'unitText'=>strtoupper($unit)
    ]];
}

function job_breadcrumbs($title, $path)
{
    $items = [];
    foreach ([''=>SITE_NAME, 'jobs.php'=>'Jobs', $path=>$title] as $url=>$name) {
        $items[] = ['@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'item'=>SITE_URL.'/'.$url];
    }
    return '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$items], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES).'</script>';
}
