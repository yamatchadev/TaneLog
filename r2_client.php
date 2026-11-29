<?php
require_once __DIR__. '/db.php';
require_once __DIR__ . '/vendor/autoload.php';
use Aws\S3\S3Client;

$cfg = require __DIR__ . '/r2_config.php';
$s3 = new S3Client([
    'region'      => 'auto',
    'version'     => 'latest',
    'endpoint'    => "https://{$cfg['account_id']}.r2.cloudflarestorage.com",
    'credentials' => ['key' => $cfg['key'], 'secret' => $cfg['secret']],
]);