<?php
// The Page ID is pinned server-side. No client-provided Page or Graph URL.
const TF_TARGET_PAGE = '614037728454155';
const TF_FB_APP = '1019702324542557';

function tf_fb_key()
{
    $key = (string)cfg('TF_FACEBOOK_KEY', getenv('TF_FACEBOOK_KEY') ?: cfg('APP_SECRET'));
    if (strlen($key)<32 || $key==='change-this-to-a-long-random-string') return null;
    return hash_hkdf('sha256', $key, 32, 'facebook-page-token/'.TF_TARGET_PAGE);
}

function tf_fb_ready()
{
    return tf_fb_key() && function_exists('curl_init') && function_exists('openssl_encrypt')
        && function_exists('openssl_decrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(),true);
}

function tf_fb_encrypt($token)
{
    $key=tf_fb_key();
    if (!$key) throw new RuntimeException('Missing encryption key');
    $iv=random_bytes(12);
    $body=openssl_encrypt($token,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,TF_TARGET_PAGE);
    if ($body===false) throw new RuntimeException('Encryption failed');
    return base64_encode($iv.$tag.$body);
}

function tf_fb_token($row)
{
    if (!$row || $row['page_id']!==TF_TARGET_PAGE || !tf_fb_key() || !function_exists('openssl_decrypt')) return '';
    $data=base64_decode($row['encrypted_token'],true);
    if (!$data || strlen($data)<=28) return '';
    return openssl_decrypt(substr($data,28),'aes-256-gcm',tf_fb_key(),OPENSSL_RAW_DATA,
        substr($data,0,12),substr($data,12,16),TF_TARGET_PAGE) ?: '';
}

function tf_fb_record()
{
    return q('SELECT * FROM facebook_connection WHERE page_id=?',[TF_TARGET_PAGE])->fetch();
}

function tf_fb_verify($token)
{
    if (!tf_fb_ready() || !preg_match('/^[A-Za-z0-9._~-]{20,4096}$/D',$token)) return false;
    $ch=curl_init('https://graph.facebook.com/v27.0/me?fields=id,name');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token]]);
    $result=json_decode((string)curl_exec($ch),true);
    return curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 && ($result['id']??null)===TF_TARGET_PAGE;
}

function tf_fb_admin()
{
    require_admin();
    header('Cache-Control: no-store, private');
    header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'");
    if (is_post()) {
        verify_csrf();
        if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') {
            http_response_code(403);
            exit('HTTPS required.');
        }
    }
    try {
        q("CREATE TABLE IF NOT EXISTS facebook_connection (
            page_id VARCHAR(25) PRIMARY KEY, encrypted_token TEXT NOT NULL,
            verified_at DATETIME NOT NULL, verified_by INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB");
        if (!is_post()) return tf_fb_record();
        $action=$_POST['fb_action']??'';
        if (!in_array($action,['connect','check','disconnect'],true)) throw new RuntimeException();
        social_locked(function() use ($action) {
            $row=tf_fb_record();
            if ($action!=='disconnect') {
                $token=$action==='check' ? tf_fb_token($row) : trim((string)($_POST['page_token']??''));
                if (!tf_fb_verify($token)) {
                    flash('error','Could not verify Talent Freelancer - Jobs. Check the Page token and try again. No connection details were changed.');
                    return;
                }
                $encrypted=tf_fb_encrypt($token);
            }
            db()->beginTransaction();
            if ($action==='disconnect') {
                q('DELETE FROM facebook_connection WHERE page_id=?',[TF_TARGET_PAGE]);
            } else {
                q('INSERT INTO facebook_connection(page_id,encrypted_token,verified_at,verified_by)
                    VALUES(?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE encrypted_token=VALUES(encrypted_token),
                    verified_at=UTC_TIMESTAMP(),verified_by=VALUES(verified_by)',[TF_TARGET_PAGE,$encrypted,uid()]);
            }
            if ($action!=='check') q("DELETE FROM settings WHERE name='social_enabled_for'");
            log_activity('facebook_'.$action,'Facebook Page '.TF_TARGET_PAGE.' / '.$action);
            db()->commit();
            flash('success',$action==='disconnect' ? 'Page disconnected from this website. Posting paused.' : 'Facebook verified the Talent Freelancer - Jobs Page.');
        });
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        if (!is_post()) return null;
        flash('error','Facebook connection unavailable. Check server setup and try again.');
    }
    redirect('admin.php?tab=facebook');
}
