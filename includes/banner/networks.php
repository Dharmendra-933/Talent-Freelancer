<?php
require_once __DIR__.'/social.php';

function tf_network_get($url,$token,$headers=[])
{
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>array_merge(['Authorization: Bearer '.$token],$headers)]);
    $result=json_decode((string)curl_exec($ch),true);
    return curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 && is_array($result) ? $result : [];
}

function tf_network_verify($network,$target,$token)
{
    if (!tf_fb_ready() || !preg_match('/^[!-~]{20,4096}$/D',$token)) return null;
    if ($network==='instagram') {
        if (!preg_match('/^[A-Za-z0-9_.]{1,30}$/D',$target)) return null;
        $page=tf_network_get('https://graph.facebook.com/v27.0/me?fields=id,instagram_business_account%7Bid,username%7D',$token);
        $ig=$page['instagram_business_account']??[];
        if (($page['id']??'')!==TF_TARGET_PAGE || !ctype_digit((string)($ig['id']??'')) ||
            strcasecmp($target,$ig['username']??'')!==0) return null;
        return [(string)$ig['id'],$ig['username']];
    }
    if ($network!=='linkedin' || !preg_match('/^[1-9][0-9]{0,18}$/D',$target)) return null;
    $headers=['Linkedin-Version: '.cfg('TF_LINKEDIN_VERSION','202610'),'X-Restli-Protocol-Version: 2.0.0'];
    $base='https://api.linkedin.com/rest/';
    $roles=tf_network_get($base.'organizationAcls?q=roleAssignee&role=ADMINISTRATOR&state=APPROVED&count=100',$token,$headers);
    foreach ($roles['elements']??[] as $role) {
        if (($role['organization']??$role['organizationTarget']??'')!=='urn:li:organization:'.$target ||
            ($role['role']??'')!=='ADMINISTRATOR' || ($role['state']??'')!=='APPROVED') continue;
        $org=tf_network_get($base.'organizations/'.$target,$token,$headers);
        $name=trim($org['localizedName']??'');
        if ((string)($org['id']??'')===$target && preg_match('/^talent[ ._-]*freelancer(?:[ ._-]+jobs)?$/iD',$name)) return [$target,$name];
    }
    return null;
}

function tf_network_crypt($network,$id,$value,$encrypt)
{
    if (!tf_fb_key()) return '';
    $context=$network.':'.$id;
    $key=hash_hkdf('sha256',tf_fb_key(),32,'network/'.$context);
    if ($encrypt) {
        $iv=random_bytes(12);
        $body=openssl_encrypt($value,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,$context);
        if ($body===false) throw new RuntimeException();
        return base64_encode($iv.$tag.$body);
    }
    $raw=base64_decode($value,true);
    if (!$raw || strlen($raw)<=28) return '';
    return openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),$context) ?: '';
}

function tf_network_admin($network)
{
    require_admin();
    header('Cache-Control: private, no-store');
    header("Content-Security-Policy: frame-ancestors 'none'; form-action 'self'");
    if (!in_array($network,['instagram','linkedin'],true)) exit;
    if (is_post()) {
        verify_csrf();
        if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') { http_response_code(403); exit; }
    }
    try {
        q("CREATE TABLE IF NOT EXISTS social_connections (
            network VARCHAR(16) PRIMARY KEY, account_id VARCHAR(32) NOT NULL,
            display_name VARCHAR(120) NOT NULL, encrypted_token TEXT NOT NULL,
            verified_at DATETIME NOT NULL, verified_by INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB");
        $read=static function() use ($network) {
            return q('SELECT * FROM social_connections WHERE network=?',[$network])->fetch();
        };
        if (!is_post()) return $read();
        social_locked(function() use ($network,$read) {
            $row=$read();
            $action=$_POST['network_action']??'';
            if (!in_array($action,['connect','check','disconnect'],true) ||
                ($_POST['network']??'')!==$network || ($_POST['current_id']??'')!==($row['account_id']??'')) throw new RuntimeException();
            if ($action==='disconnect') {
                q('DELETE FROM social_connections WHERE network=?',[$network]);
                flash('success','Connection removed from this site. Manage external permissions on the platform.');
            } else {
                $target=$row ? ($network==='instagram'?$row['display_name']:$row['account_id']) : ltrim(input('target'),'@');
                $token=$action==='check' && $row ? tf_network_crypt($network,$row['account_id'],$row['encrypted_token'],false) : trim($_POST['network_token']??'');
                $verified=tf_network_verify($network,$target,$token);
                if (!$verified || ($row && $verified[0]!==$row['account_id'])) {
                    flash('error','Verification failed. Check the account, permissions and token. No changes were made.');
                    return;
                }
                [$id,$name]=$verified;
                $cipher=tf_network_crypt($network,$id,$token,true);
                q("INSERT INTO social_connections(network,account_id,display_name,encrypted_token,verified_at,verified_by)
                   VALUES(?,?,?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE encrypted_token=VALUES(encrypted_token),
                   display_name=VALUES(display_name), verified_at=UTC_TIMESTAMP(),verified_by=VALUES(verified_by)",
                   [$network,$id,$name,$cipher,uid()]);
                flash('success','Account verified. Publishing remains off.');
            }
        });
    } catch (Throwable $e) {
        if (!is_post()) return null;
        flash('error','Connection unavailable. Refresh this page and try again.');
    }
    redirect('admin.php?tab='.$network);
}
