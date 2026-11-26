<?php
require_once '../db.php';
require_once '../api/logincheck.php';

$dir = 'E:/learnphp_uploads/attachments/';
$path_notfound = 'E:/learnphp_uploads/imgs/notfound.jpg';

function notfound($file){
    header('Content-Type: image/jpeg');
    readfile($file);
    exit;
}
session_write_close();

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
        header('Content-Type: ' . $att['mime_type']);
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . $size);
        readfile($path);        
    }else{
        notfound($path_notfound);  
    }
}else{
    notfound($path_notfound);
}
?>