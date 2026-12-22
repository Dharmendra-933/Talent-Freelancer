<?php
function career_guides($admin = false)
{
    $items = [
        'first-job-gurgaon'=>[
            'title'=>'Your first job in Gurgaon: how to shortlist openings',
            'summary'=>'Compare office location, shifts and required experience before sending your first application.',
            'keyword'=>'fresher',
            'body'=>"## Start with your commute\nGurgaon and Gurugram refer to the same city. An office near a metro station and one inside an industrial sector can involve very different journeys. Ask for the office sector, working days and shift end time. Check the last part of your route at that time before committing to an interview.\n\n## Compare two offers on the same basis\nSuppose one role pays Rs 22,000 per month and costs Rs 160 per working day in travel. Another pays Rs 21,000 with Rs 60 daily travel. Over 22 working days the second leaves Rs 1,200 more after travel, assuming equal deductions. Check whether the advertised figure includes incentives before comparing.\n\n## Write a specific introduction\nFor a support role, try this structure with your own details. 'I handled registration queries for our college festival and tracked unresolved issues in Sheets. I can work the advertised day shift and would like to discuss your support process.' Only include experience you can explain in an interview."
        ],
        'fresher-resume'=>[
            'title'=>'How to write a fresher resume with one strong project',
            'summary'=>'Turn coursework into evidence of your skills with a short, specific project description.',
            'keyword'=>'fresher',
            'body'=>"## Pick one requirement\nRead the first few responsibilities. If a data entry job asks for spreadsheet accuracy, a college project involving clean records is more relevant than a long list of software names.\n\n## Show how you checked your work\nInstead of 'Good at Excel', describe the task. For example, 'Cleaned a class attendance spreadsheet, flagged duplicate student IDs and checked totals against the original register.' Replace this example with work you actually did. Mention the number of records only if you know it.\n\n## Review the exported file\nOpen your PDF on a phone. Check the email address, line breaks and project links. Copy a paragraph into a text editor to confirm it is readable. Use a filename that includes your name and the role. Keep private identity documents out of the resume."
        ],
        'seo-interview'=>[
            'title'=>'Junior SEO interview practice: explain a fall in clicks',
            'summary'=>'Practice a search reporting question using a small example, then prepare a sample for your interview.',
            'keyword'=>'seo',
            'body'=>"## Ask what changed\nAn interviewer says clicks fell last month. Ask whether the comparison covers equal periods and the same pages, country and devices. Check whether a seasonal hiring campaign ended.\n\n## Work through the numbers\nImagine a page received 10,000 impressions and 500 clicks in May. In June it received 10,000 impressions and 300 clicks. Click-through rate fell from 5% to 3%. The figures alone cannot tell you why. Compare the search terms, positions and mobile results before recommending a title change.\n\n## Bring a sample\nChoose a public page and write down the question it answers. Draft a title that reflects its visible content. Explain what you would measure after changing it and how long you would wait for comparable data. Label practice figures as examples and keep previous employers' reports private."
        ]
    ];
    $items = (require __DIR__.'/career-articles.php') + $items;
    foreach ($items as &$item) $item['published'] = 1;
    unset($item);
    if (setting('career_guides_ready') === '1') {
        foreach (q('SELECT * FROM career_guides ORDER BY updated_at DESC')->fetchAll() as $row) $items[$row['slug']] = $row;
    }
    return $admin ? $items : array_filter($items, fn($item)=>$item['published']);
}

function save_guide($slug, $data)
{
    if (setting('career_guides_ready') !== '1') {
        q("CREATE TABLE IF NOT EXISTS career_guides (
          slug VARCHAR(60) PRIMARY KEY, title VARCHAR(150) NOT NULL, summary VARCHAR(240) NOT NULL,
          keyword VARCHAR(60) NOT NULL, body TEXT NOT NULL, published TINYINT NOT NULL,
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        q("INSERT INTO settings(name,value) VALUES ('career_guides_ready','1') ON DUPLICATE KEY UPDATE value='1'");
    }
    q("INSERT INTO career_guides(slug,title,summary,keyword,body,published) VALUES (?,?,?,?,?,?)
       ON DUPLICATE KEY UPDATE title=?,summary=?,keyword=?,body=?,published=?", array_merge([$slug], $data, $data));
}
