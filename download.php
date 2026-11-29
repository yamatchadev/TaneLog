<?php
require_once 'db.php';
session_write_close();
$id          = filter_input(INPUT_GET, 'id',    FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('不正なリクエストです');
}

$stmt = $pdo->prepare("SELECT * FROM attachments WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) {
    http_response_code(404);
    exit('ファイルが見つかりません');
}
$disposition = "attachment; filename*=UTF-8''" . rawurlencode($file['original_name']);
//r2かローカルか
if($file['storage'] === 'r2'){
    require_once __DIR__.'/r2_client.php';
    //署名付きURLをつくる
    $cmd = $s3->getCommand('GetObject', [
        'Bucket' => $cfg['bucket'],
        'Key'    => $file['stored_name'],
        'ResponseContentDisposition' => $disposition,
        ]);
    $request = $s3->createPresignedRequest($cmd, '+1 hour');
    $url = (string) $request->getUri();
    header('Location: '.$url);
    exit;    
}
$path = 'E:/learnphp_uploads/attachments/' . $file['stored_name'];

if (!file_exists($path)) {
    http_response_code(404);
    exit('ファイルが見つかりません');
}

$file_size  = filesize($path);

$finfo     = new finfo(FILEINFO_MIME_TYPE);
$real_mime = $finfo->file($path);

while (ob_get_level()) { ob_end_clean(); };
ini_set('zlib.output_compression', 'Off');
set_time_limit(0);


header('Content-Type: ' . $real_mime);
header("Content-Disposition:". $disposition);
header('Content-Length:' . $file_size);
header('X-Content-Type-Options: nosniff');

$fp = fopen($path, 'rb');
while (!feof($fp)){
    if(connection_aborted()){
        break;
    }
    $part = fread($fp, 1024*1024);
    echo $part;
    flush();
}
fclose($fp);
exit;