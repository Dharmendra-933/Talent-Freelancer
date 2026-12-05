<?php
/* Turns the text of a resume or LinkedIn "Save to PDF" export into profile fields.
   Input: list of lines [['t' => text, 's' => font size]] in reading order. A line '§COL§' marks a column switch.
   Output: array with name, headline, location, email, phone, linkedin, website, bio, skills, languages, exp[], edu[].
   It is a best-effort guess – the candidate always reviews the result before saving. */

const RP_MONTHS = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];

function rp_section_of($line)
{
    $l = strtolower(trim(preg_replace('/[^a-z &]/i', '', $line)));
    $map = [
        'summary' => ['summary', 'about', 'about me', 'profile', 'professional summary', 'career objective', 'objective', 'profile summary', 'career summary'],
        'exp' => ['experience', 'work experience', 'professional experience', 'employment history', 'work history', 'employment', 'internships', 'internship experience'],
        'edu' => ['education', 'academic background', 'academics', 'educational qualification', 'educational qualifications', 'academic qualifications', 'qualifications'],
        'skills' => ['skills', 'top skills', 'technical skills', 'key skills', 'core skills', 'skills & tools', 'core competencies', 'expertise'],
        'langs' => ['languages', 'language', 'languages known'],
        'contact' => ['contact', 'contact information', 'personal details', 'personal information'],
        'other' => ['certifications', 'certificates', 'licenses & certifications', 'projects', 'achievements', 'awards', 'honors-awards', 'honors awards', 'publications', 'interests', 'hobbies', 'volunteer experience', 'references', 'declaration', 'courses', 'patents'],
    ];
    if ($l === '' || strlen($l) > 60) return null;
    // compare without spaces too, so letter-spaced headings like "P R O F I L E" are recognised
    $squash = str_replace([' ', '&'], '', $l);
    foreach ($map as $sec => $words) {
        if (in_array($l, $words, true)) return $sec;
        foreach ($words as $w) if ($squash === str_replace([' ', '&'], '', $w)) return $sec;
    }
    return null;
}

function rp_month($word)
{
    $w = strtolower(substr(trim($word), 0, 4));
    if ($w === 'sept') return 9;
    return RP_MONTHS[substr($w, 0, 3)] ?? null;
}

// Finds a date range in a line. Returns ['start' => 'YYYY-MM', 'end' => 'YYYY-MM'|'' , 'current' => bool, 'match' => text] or null
function rp_date_range($line)
{
    $mon = '(?:jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\.?';
    $pt = "(?:$mon\s*,?\s*\d{4}|\d{1,2}[\/.-]\d{4}|\d{4})";
    if (!preg_match("/($pt)\s*(?:-|–|—|to|till|until)\s*(present|current|now|till date|today|$pt)/i", $line, $m)) return null;
    $parse = function ($s) {
        $s = trim($s);
        if (preg_match('/^([a-z]+)\.?\s*,?\s*(\d{4})$/i', $s, $x)) { $mo = rp_month($x[1]); return $x[2] . '-' . str_pad($mo ?: 1, 2, '0', STR_PAD_LEFT); }
        if (preg_match('/^(\d{1,2})[\/.-](\d{4})$/', $s, $x)) return $x[2] . '-' . str_pad(min(12, max(1, (int)$x[1])), 2, '0', STR_PAD_LEFT);
        if (preg_match('/^(\d{4})$/', $s, $x)) return $x[1] . '-01';
        return '';
    };
    $current = (bool)preg_match('/present|current|now|till date|today/i', $m[2]);
    return ['start' => $parse($m[1]), 'end' => $current ? '' : $parse($m[2]), 'current' => $current, 'match' => $m[0]];
}

function rp_is_duration($line)
{
    return (bool)preg_match('/^\(?\s*(\d+\s*(years?|yrs?|months?|mos?)\s*)+\)?$/i', trim($line));
}

function rp_is_location($line)
{
    $l = trim($line);
    if (mb_strlen($l) > 60 || preg_match('/\d{3,}/', $l)) return false;
    if (preg_match('/\b(remote|hybrid|on-?site)\b/i', $l) && str_word_count($l) <= 6) return true;
    return (bool)preg_match('/^[A-Za-z .\'-]+,\s*[A-Za-z .\'-]+(,\s*[A-Za-z .\'-]+)?$/', $l) && str_word_count($l) <= 7;
}

function rp_emp_type($text)
{
    $map = ['intern' => 'Internship', 'freelanc' => 'Freelance', 'part-time' => 'Part-time', 'part time' => 'Part-time', 'full-time' => 'Full-time', 'full time' => 'Full-time',
            'contract' => 'Contract', 'self-employed' => 'Self-employed', 'volunteer' => 'Volunteer', 'apprentice' => 'Apprenticeship'];
    foreach ($map as $k => $v) if (stripos($text, $k) !== false) return $v;
    return '';
}

function rp_looks_like_name($l)
{
    $l = trim($l);
    if ($l === '' || preg_match('/[@\d|:\/]/', $l) || rp_section_of($l)) return false;
    $w = preg_split('/\s+/', $l);
    return count($w) >= 2 && count($w) <= 5 && mb_strlen($l) <= 50 && preg_match('/^[\p{L} .\'-]+$/u', $l);
}

function parse_resume(array $lines)
{
    $out = ['name' => '', 'headline' => '', 'location' => '', 'email' => '', 'phone' => '', 'linkedin' => '', 'website' => '',
            'bio' => '', 'skills' => [], 'languages' => [], 'exp' => [], 'edu' => []];
    $clean = [];
    foreach ($lines as $ln) {
        $t = trim(preg_replace('/\s+/u', ' ', (string)($ln['t'] ?? '')));
        if ($t === '' || preg_match('/^page \d+ of \d+$/i', $t)) continue;
        $clean[] = ['t' => $t, 's' => (float)($ln['s'] ?? 0)];
    }
    $all = implode("\n", array_column($clean, 't'));
    $isLinkedIn = stripos($all, 'linkedin.com/in/') !== false && (stripos($all, 'Top Skills') !== false || preg_match('/\(\d+ (years?|months?)/i', $all));

    // Contact details anywhere in the text
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $all, $m)) $out['email'] = strtolower($m[0]);
    if (preg_match('/(\+?\d[\d\s().-]{8,}\d)/', $all, $m) && strlen(preg_replace('/\D/', '', $m[1])) >= 10 && strlen(preg_replace('/\D/', '', $m[1])) <= 13) $out['phone'] = trim($m[1]);
    // URLs may wrap onto the next line after "-" or "/"
    $joined = preg_replace('#([-/])\n#', '$1', $all);
    if (preg_match('#(?:https?://)?(?:[a-z]{2,3}\.)?linkedin\.com/in/[A-Za-z0-9_%-]+#i', $joined, $m)) {
        $out['linkedin'] = 'https://' . preg_replace('#^(https?://)?(www\.|[a-z]{2,3}\.)?#i', 'www.', $m[0]);
    }
    if (preg_match('#https?://(?!(?:www\.)?linkedin\.com)[^\s,]+#i', $all, $m)) $out['website'] = rtrim($m[0], '.)');

    // Name = largest font near the top, otherwise first name-looking line
    $maxS = 0; $nameIdx = -1;
    foreach (array_slice($clean, 0, 60, true) as $i => $ln) {
        if ($ln['s'] > $maxS && rp_looks_like_name($ln['t'])) { $maxS = $ln['s']; $nameIdx = $i; }
    }
    if ($nameIdx < 0 || $maxS <= 0) {
        foreach (array_slice($clean, 0, 15, true) as $i => $ln) if (rp_looks_like_name($ln['t'])) { $nameIdx = $i; break; }
    }
    if ($nameIdx >= 0) {
        $out['name'] = $clean[$nameIdx]['t'];
        if (mb_strtoupper($out['name']) === $out['name']) $out['name'] = mb_convert_case(mb_strtolower($out['name']), MB_CASE_TITLE);
    }

    // Split into sections
    $sections = ['header' => []];
    $cur = 'header';
    foreach ($clean as $i => $ln) {
        if ($ln['t'] === '§COL§') { $cur = 'header'; continue; }
        if ($i === $nameIdx) { $cur = 'afterName'; $sections[$cur] = []; continue; }
        if ($sec = rp_section_of($ln['t'])) { $cur = $sec; if (!isset($sections[$cur])) $sections[$cur] = []; continue; }
        $sections[$cur][] = $ln['t'];
    }

    // Headline + location: lines right after the name, before the next section
    $after = array_values(array_filter($sections['afterName'] ?? [], function ($l) use ($out) {
        return $l !== $out['email'] && stripos($l, '@') === false && !preg_match('/linkedin\.com|^\+?\d[\d\s-]{8,}$/i', $l);
    }));
    if ($after) {
        $headParts = [];
        foreach (array_slice($after, 0, 4) as $l) {
            if (!$out['location'] && rp_is_location($l)) { $out['location'] = $l; break; }
            if (rp_date_range($l)) break;
            $headParts[] = $l;
        }
        $out['headline'] = mb_substr(implode(' ', $headParts), 0, 150);
    }

    // Location from a "email | phone | City, State" style header line
    if (!$out['location']) {
        foreach (array_merge($sections['afterName'] ?? [], $sections['header'] ?? [], $sections['contact'] ?? []) as $l) {
            foreach (preg_split('/\s*[|•·]\s*/u', $l) as $part) {
                if (rp_is_location($part) && stripos($part, '@') === false) { $out['location'] = trim($part); break 2; }
            }
        }
    }

    // Summary
    if (!empty($sections['summary'])) $out['bio'] = mb_substr(implode(' ', $sections['summary']), 0, 5000);

    // Skills
    foreach ($sections['skills'] ?? [] as $l) {
        foreach (preg_split('/\s*[,|•·;]\s*|\s{2,}/u', $l) as $sk) {
            $sk = trim($sk, " -–:*\t");
            if ($sk !== '' && mb_strlen($sk) <= 40 && !rp_section_of($sk)) $out['skills'][] = $sk;
        }
    }
    $out['skills'] = array_slice(array_values(array_unique($out['skills'])), 0, 20);

    // Languages
    foreach ($sections['langs'] ?? [] as $l) {
        foreach (preg_split('/\s*[,|•·;]\s*/u', $l) as $lg) {
            $lg = trim(preg_replace('/\(.*?\)|-\s*(native|fluent|basic|intermediate|professional).*/i', '', $lg));
            if ($lg !== '' && mb_strlen($lg) <= 30 && str_word_count($lg) <= 3) $out['languages'][] = $lg;
        }
    }
    $out['languages'] = array_values(array_unique($out['languages']));

    // Experience – anchored on date-range lines
    $ex = $sections['exp'] ?? [];
    $dateIdx = [];
    foreach ($ex as $i => $l) if (rp_date_range($l)) $dateIdx[] = $i;
    $restOf = function ($line) {
        $d = rp_date_range($line);
        $r = trim(str_replace($d['match'], '', $line), " \t-–—|,·()");
        return trim(preg_replace('/\(?\s*\d+\s*(years?|yrs?|months?|mos?)(\s*\d+\s*(months?|mos?))?\s*\)?/i', '', $r), " -–|,·");
    };
    // Where does each entry's header (title/company lines) start?
    $hdrStart = [];
    foreach ($dateIdx as $k => $di) {
        $lo = $k ? $dateIdx[$k - 1] + 1 : 0;
        $want = (!$isLinkedIn && $restOf($ex[$di]) !== '') ? 0 : 2;
        $j = $di - 1; $taken = 0;
        while ($j >= $lo && $taken < $want) {
            $l = $ex[$j];
            if (rp_is_duration($l)) { $j--; continue; }
            if ($taken === 1) {
                $sentence = preg_match('/[.;:]$/', $l) || preg_match('/^[•\-*·]/u', $l) || mb_strlen($l) > 70;
                if ($sentence || ($isLinkedIn && rp_is_location($l))) break;
            }
            $taken++; $j--;
        }
        $hdrStart[$k] = $j + 1;
    }
    $lastCompany = '';
    foreach ($dateIdx as $k => $di) {
        $d = rp_date_range($ex[$di]);
        $rest = $restOf($ex[$di]);
        $skipNext = false; $consumedType = ''; $consumedLoc = '';
        $head = array_values(array_filter(array_slice($ex, $hdrStart[$k], $di - $hdrStart[$k]), function ($l) { return !rp_is_duration($l); }));
        $title = ''; $company = '';
        if ($isLinkedIn) {
            if (count($head) >= 2) { $company = $head[count($head) - 2]; $title = $head[count($head) - 1]; }
            elseif (count($head) === 1) { $title = $head[0]; $company = $lastCompany; }
            elseif ($rest !== '') { $title = $rest; $company = $lastCompany; }
        } elseif ($rest !== '') {
            $parts = preg_split('/\s+(?:at|@|\||–|—|-)\s+/u', $rest, 2);
            $title = $parts[0];
            if (isset($parts[1])) { $company = $parts[1]; }
            elseif (isset($ex[$di + 1]) && !rp_date_range($ex[$di + 1])) {
                // "Company · Full-time · City" on the following line
                $nx = preg_split('/\s*[·|•]\s*/u', $ex[$di + 1]);
                $company = $nx[0];
                foreach (array_slice($nx, 1) as $bit) {
                    if (rp_emp_type($bit)) $consumedType = rp_emp_type($bit); else $consumedLoc = $bit;
                }
                $skipNext = true;
            }
        } else {
            $cands = $head;
            if (count($cands) >= 2) { $title = $cands[0]; $company = $cands[1]; }
            elseif (count($cands) === 1) {
                $parts = preg_split('/\s+(?:at|@|\||–|—|-)\s+|,\s+/u', $cands[0], 2);
                $title = $parts[0]; $company = $parts[1] ?? $lastCompany;
            }
            // "Company" then "Title" order: swap when the first line looks like an organisation
            if ($title && $company && preg_match('/\b(pvt|ltd|limited|inc|llc|technologies|solutions|services|corp|company|labs|group|bank)\b/i', $title)
                && !preg_match('/\b(pvt|ltd|limited|inc|llc|technologies|solutions|services|corp|company|labs|group|bank)\b/i', $company)) {
                [$title, $company] = [$company, $title];
            }
        }
        $lastCompany = $company ?: $lastCompany;
        $descStart = $di + 1 + (!empty($skipNext) ? 1 : 0);
        $descEnd = isset($dateIdx[$k + 1]) ? $hdrStart[$k + 1] : count($ex);
        $desc = array_values(array_filter(array_slice($ex, $descStart, max(0, $descEnd - $descStart)), function ($l) { return !rp_is_duration($l); }));
        $loc = '';
        if ($desc && rp_is_location($desc[0])) $loc = array_shift($desc);
        if (!$loc && !empty($consumedLoc)) $loc = $consumedLoc;
        if ($title === '' && $company === '') continue;
        $out['exp'][] = [
            'title' => mb_substr(trim($title, " -–|,"), 0, 150), 'company' => mb_substr(trim($company, " -–|,"), 0, 150),
            'type' => !empty($consumedType) ? $consumedType : rp_emp_type($title . ' ' . $company), 'location' => mb_substr($loc, 0, 100),
            'start' => $d['start'], 'end' => $d['end'], 'current' => $d['current'] ? 1 : 0,
            'description' => mb_substr(implode("\n", array_map(function ($l) { return ltrim($l, '•-*· '); }, $desc)), 0, 3000),
        ];
        $skipNext = false; $consumedType = ''; $consumedLoc = '';
    }

    // Education
    $ed = $sections['edu'] ?? [];
    $isInst = function ($l) { return (bool)preg_match('/universit|college|institute|school|academy|vidyalaya|polytechnic|\biit\b|\bnit\b|\biim\b|campus/i', $l); };
    $years = function ($l) { preg_match_all('/\b(19[5-9]\d|20\d\d|2100)\b/', $l, $m); return array_map('intval', $m[1]); };
    $used = [];
    foreach ($ed as $i => $l) {
        if (isset($used[$i])) continue;
        $ys = $years($l);
        if ($isLinkedIn) {
            // School line followed by "Degree, Field · (2020 - 2024)"
            if (!$ys && isset($ed[$i + 1])) {
                $next = $ed[$i + 1]; $ys2 = $years($next);
                $deg = trim(preg_replace('/·?\s*\(.*$/u', '', $next));
                [$degree, $field] = array_pad(array_map('trim', explode(',', $deg, 2)), 2, '');
                $out['edu'][] = ['institution' => $l, 'degree' => $degree, 'field' => $field, 'start_year' => $ys2 ? min($ys2) : '', 'end_year' => count($ys2) > 1 ? max($ys2) : ($ys2[0] ?? ''), 'grade' => '', 'description' => ''];
                $used[$i + 1] = true;
            }
            continue;
        }
        // Generic, self-contained line: "B.Des in X, NID Bengaluru, 2018 – 2022, 8.1 CGPA"
        if ($ys && substr_count($l, ',') >= 1) {
            $grade = preg_match('/(\d+(\.\d+)?\s*(cgpa|gpa|%|percent))|((cgpa|gpa)\s*[:\-]?\s*\d+(\.\d+)?)/i', $l, $g) ? $g[0] : '';
            $parts = array_values(array_filter(array_map('trim', explode(',', preg_replace('/\(?\b(19|20)\d\d\b\s*(-|–|to)?\s*((19|20)\d\d|present)?\)?|(\d+(\.\d+)?\s*(cgpa|gpa|%))|((cgpa|gpa)\s*[:\-]?\s*\d+(\.\d+)?)/i', '', $l))), 'strlen'));
            $instPart = ''; foreach ($parts as $pi => $pp) if ($isInst($pp)) { $instPart = $pp; unset($parts[$pi]); break; }
            $parts = array_values($parts);
            if (!$instPart && isset($ed[$i + 1]) && $isInst($ed[$i + 1]) && !$years($ed[$i + 1])) {
                $nextLine = $ed[$i + 1];
                if (!$grade && preg_match('/(\d+(\.\d+)?\s*(cgpa|gpa|%|percent))|((cgpa|gpa)\s*[:\-]?\s*\d+(\.\d+)?)/i', $nextLine, $g2)) $grade = $g2[0];
                $instPart = trim(preg_split('/\s*[·|•]\s*/u', $nextLine)[0]);
                $used[$i + 1] = true;
            }
            if (!$instPart && count($parts) >= 2) $instPart = array_pop($parts);
            [$degree, $field] = array_pad(array_map('trim', preg_split('/\s+in\s+/i', $parts[0] ?? '', 2)), 2, '');
            if ($field === '' && isset($parts[1])) $field = $parts[1];
            $out['edu'][] = ['institution' => mb_substr($instPart ?: $degree, 0, 150), 'degree' => mb_substr($instPart ? $degree : '', 0, 150), 'field' => mb_substr($field, 0, 150),
                             'start_year' => count($ys) > 1 ? min($ys) : '', 'end_year' => max($ys), 'grade' => mb_substr($grade, 0, 50), 'description' => ''];
            $used[$i] = true;
            continue;
        }
        // Generic: an institution line, with degree/years on the same or neighbouring line
        if ($isInst($l) || ($ys && preg_match('/b\.?\s?(tech|com|sc|a|e|ba|ca)|m\.?\s?(tech|com|sc|ba|a)|bachelor|master|diploma|phd|12th|10th|hsc|ssc|class|degree|mba|bca|mca/i', $l))) {
            $inst = $isInst($l) ? $l : '';
            $degLine = $isInst($l) ? '' : $l;
            foreach ([$i + 1, $i - 1] as $j) {
                if (!isset($ed[$j]) || isset($used[$j])) continue;
                if (!$inst && $isInst($ed[$j])) { $inst = $ed[$j]; $used[$j] = true; }
                elseif (!$degLine && !$isInst($ed[$j]) && mb_strlen($ed[$j]) < 120 && $j === $i + 1) { $degLine = $ed[$j]; $used[$j] = true; }
            }
            $txt = $inst . ' ' . $degLine;
            $ys = $years($txt);
            $grade = preg_match('/(\d+(\.\d+)?\s*(cgpa|gpa|%|percent))|((cgpa|gpa)\s*[:\-]?\s*\d+(\.\d+)?)/i', $txt, $g) ? $g[0] : '';
            $strip = function ($s) { return trim(preg_replace('/\(?\b(19|20)\d\d\b\s*(-|–|to)?\s*((19|20)\d\d|present)?\)?|(\d+(\.\d+)?\s*(cgpa|gpa|%))|((cgpa|gpa)\s*[:\-]?\s*\d+(\.\d+)?)/i', '', $s), " ,-–|·"); };
            $instClean = $strip($inst);
            $degClean = $strip($degLine);
            if (!$instClean && preg_match('/^(.*?)(?:,| from | at | - )\s*(.*)$/i', $degClean, $pm) && $isInst($pm[2])) { $degClean = $pm[1]; $instClean = $pm[2]; }
            if (!$instClean && $degClean) { $instClean = $degClean; $degClean = ''; }
            [$degree, $field] = array_pad(array_map('trim', preg_split('/\s+in\s+|,\s*/i', $degClean, 2)), 2, '');
            $out['edu'][] = ['institution' => mb_substr($instClean, 0, 150), 'degree' => mb_substr($degree, 0, 150), 'field' => mb_substr($field, 0, 150),
                             'start_year' => $ys ? (count($ys) > 1 ? min($ys) : '') : '', 'end_year' => $ys ? max($ys) : '', 'grade' => mb_substr($grade, 0, 50), 'description' => ''];
            $used[$i] = true;
        }
    }
    $out['edu'] = array_slice($out['edu'], 0, 10);
    $out['exp'] = array_slice($out['exp'], 0, 15);
    return $out;
}
