<?php
require_once '../db.php';
require_once '../api/logincheck.php';

$dir = 'E:/learnphp_uploads/attachments/';

function notfound(){
    header('Content-Type: image/jpeg');
    readfile('E:/learnphp_uploads/imgs/notfound.jpg');
    exit;
}
session_write_close();

function parse_range(string $header, int $size): ?array{
    // 形式チェック: bytes=数字?-数字?
    if (!preg_match('/^bytes=(\d*)-(\d*)$/', $header, $m)) {
        return null;
    }
    // 'bytes=-' のように両方空は不正
    if ($m[1] === '' && $m[2] === '') {
        return null;
    }

    if ($m[1] === '') {
        // bytes=-200 → 末尾から200バイト
        $start = max(0, $size - (int)$m[2]);
        $end   = $size - 1;
    } else {
        // bytes=500-999 / bytes=500-
        $start = (int)$m[1];
        $end   = ($m[2] === '') ? $size - 1 : min((int)$m[2], $size - 1);
    }

    // 範囲として成立しない場合
    if ($start >= $size || $start > $end) {
        return null;
    }

    return [$start, $end];
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id){
    http_response_code(400);
    exit('不正なリクエストです。');    }
$stmt=$pdo->prepare("SELECT * FROM attachments WHERE id = ?");
$stmt->execute([$id]);
$att=$stmt->fetch();
if($att){
    $path = $dir.$att['stored_name'];
    
    if(file_exists($path)){        
        $size = filesize($path);
        $byte = parse_range();
        header('Content-Type: ' . $att['mime_type']);
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . $size);
        readfile($path);        
    }else{
        notfound();  
    }
}else{
    notfound();
}
?>