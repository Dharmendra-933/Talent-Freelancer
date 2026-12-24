<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/banner/worker.php';
try {
    if (!social_worker_ready() || !banner_ready() || !tf_fb_ready() || !function_exists('mb_strlen')) {
        throw new RuntimeException('Worker not configured');
    }
    social_install();
    $result=social_run('social_send_photo');
    q("INSERT INTO settings(name,value) VALUES('social_worker_at',?) ON DUPLICATE KEY UPDATE value=VALUES(value)",[time()]);
    echo $result.PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR,"Banner worker stopped. Check the admin queue and hosting requirements.\n");
    exit(1);
}
