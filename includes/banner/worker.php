<?php
require_once __DIR__.'/social.php';

// Never upload media before verifying the Page represented by the configured token.
function social_verify_target($page)
{
    if ($page !== TF_TARGET_PAGE || $page !== social_page()) return false;
    return tf_fb_verify(tf_fb_token(tf_fb_record()));
}

function social_send_photo($page,$png,$caption)
{
    if ($page !== TF_TARGET_PAGE || $page !== social_page() || !social_enabled()) {
        throw new RuntimeException('Posting disabled or Page mismatch');
    }
    $file=tmpfile();
    if (!$file || fwrite($file,$png)!==strlen($png)) throw new RuntimeException('Temporary image unavailable');
    $url='https://graph.facebook.com/v27.0/'.$page.'/photos';
    $curl=curl_init($url);
    curl_setopt_array($curl,[
        CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>30,
        CURLOPT_CONNECTTIMEOUT=>8, CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.tf_fb_token(tf_fb_record())],
        CURLOPT_POSTFIELDS=>['source'=>new CURLFile(stream_get_meta_data($file)['uri'],'image/png','talent.png'),
            'message'=>$caption,'published'=>'true']
    ]);
    $result=json_decode((string)curl_exec($curl),true);
    $code=curl_getinfo($curl,CURLINFO_HTTP_CODE);
    fclose($file);
    $remote=(string)($result['post_id']??$result['id']??'');
    if ($code!==200 || !preg_match('/^[0-9_]{1,100}$/D',$remote)) throw new RuntimeException('Check delivery manually');
    return $remote;
}

function social_run(callable $send)
{
    if (setting('social_schema')!=='1') return 'Not initialized';
    return social_locked(function() use ($send) {
        social_job_drafts();
        if (!social_enabled()) return 'Posting off';
        // Stale approvals must never revive after a source becomes ineligible.
        foreach (q("SELECT * FROM social_cards WHERE kind='job' AND phase IN ('review','queued','published')")->fetchAll() as $row) {
            if (!social_valid($row)) {
                $next=$row['phase']==='published'?'removal':'draft';
                q("UPDATE social_cards SET phase=?,consent_at=NULL,fingerprint=NULL,choices='{}',approved_at=NULL,approved_by=NULL WHERE id=?",[$next,$row['id']]);
            }
        }
        if (!q("SELECT 1 FROM social_cards WHERE kind='job' AND phase='queued' LIMIT 1")->fetchColumn()) return 'Queue empty';
        if (!social_verify_target(social_page())) return 'Unable to verify configured Page. Posting blocked';
        if (q("SELECT COUNT(*) FROM social_cards WHERE attempted_at >= UTC_TIMESTAMP() - INTERVAL 24 HOUR")->fetchColumn()>=3
            || q("SELECT 1 FROM social_cards WHERE attempted_at >= UTC_TIMESTAMP() - INTERVAL 3 HOUR LIMIT 1")->fetchColumn()) return 'Rate limited';
        $recent=q("SELECT id,variant,kind,content_key,attempted_at FROM social_cards WHERE attempted_at >= UTC_TIMESTAMP() - INTERVAL 24 HOUR ORDER BY attempted_at DESC LIMIT 1")->fetch();
        foreach (q("SELECT * FROM social_cards WHERE kind='job' AND phase='queued' AND approved_by IS NOT NULL AND approved_at IS NOT NULL AND attempted_at IS NULL ORDER BY approved_at,id")->fetchAll() as $row) {
            $id=(int)$row['id'];
            if ($recent && social_design($row)%6===social_design($recent)%6) continue;
            if (q("SELECT 1 FROM social_cards WHERE content_key=? AND attempted_at >= UTC_TIMESTAMP() - INTERVAL 7 DAY LIMIT 1",[$row['content_key']])->fetchColumn()) continue;
            $data=social_valid($row);
            if (!$data) continue;
            $png=banner_png($data,social_design($row));
            if (!social_valid($row)) continue;
            // Claim before network I/O. Unknown outcomes never auto-retry.
            if (!q("UPDATE social_cards SET phase='sending',attempted_at=UTC_TIMESTAMP() WHERE id=? AND phase='queued' AND attempted_at IS NULL",[$id])->rowCount()) continue;
            try {
                $remote=$send(social_page(),$png,$data['caption']);
                q("UPDATE social_cards SET phase='published',remote_id=? WHERE id=?",[$remote,$id]);
                return 'Published #'.$id;
            } catch(Throwable $error) {
                q("UPDATE social_cards SET phase='uncertain' WHERE id=?",[$id]);
                return 'Review delivery #'.$id;
            }
        }
        return 'No eligible post';
    });
}
