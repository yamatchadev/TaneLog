<?php
require_once __DIR__.'/../db.php';
require_once __DIR__.'/../r2_client.php';
$dir = 'E:/learnphp_uploads/attachments/';

function notfound(){
    header('Content-Type: image/jpeg');
    readfile('E:/learnphp_uploads/imgs/notfound.jpg');
    exit;
}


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

session_write_close();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id){
    http_response_code(400);
    exit('不正なリクエストです。');    }
$stmt=$pdo->prepare("SELECT * FROM attachments WHERE id = ?");
$stmt->execute([$id]);
$att=$stmt->fetch();
if($att){

    //r2かローカルか
    if($att['storage'] === 'r2'){
        //署名付きURLをつくる
        $cmd = $s3->getCommand('GetObject', [
            'Bucket' => $cfg['bucket'],
            'Key'    => $att['stored_name'],
        ]);
        $request = $s3->createPresignedRequest($cmd, '+1 hour');
        $url = (string) $request->getUri();
        header('Location: '.$url);
        exit;
    }
    $path = $dir.$att['stored_name'];
    
    if(file_exists($path)){        
        $size = filesize($path);
        $start = 0;
        $end = $size - 1;
        if(isset($_SERVER['HTTP_RANGE'])){
            $range = parse_range($_SERVER['HTTP_RANGE'],$size);
            if($range === null){
                http_response_code(416);
                header('Content-Range: bytes */'.$size);
                exit;
            }
            [$start, $end] = $range;  // 分割代入(まとめて受け取る)
            http_response_code(206);
            header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
            $length = $end - $start + 1;
        }else{
            $length = $size;
        }
        
        header('Content-Type: ' . $att['mime_type']);
        header('Accept-Ranges: bytes');
        header('Content-Length:' . $length);
        //ここからストリーミング開始
        while (ob_get_level()){
            ob_end_clean();
        }
        set_time_limit(0);
        $remaining = $length;
        $fp = fopen($path, 'rb');
        if($fp === false){
            http_response_code(500);
            exit;
        }
        fseek($fp, $start);
        while ($remaining > 0) {

            if(connection_aborted()){
                break;
            }
            $chunksize = min(1024*1024, $remaining);
            $chunk = fread($fp, $chunksize);
            if($chunk === false || $chunk === ''){
                break;       
            }
            echo $chunk;
            flush();
            $remaining = $remaining - strlen($chunk);

        }
        fclose($fp);

    }else{
        notfound();  
    }
}else{
    notfound();
}