<?php
require_once __DIR__.'/../api/logincheck.php';

//初期化
$error = null;

//GETが正しいか
if(!isset($_GET['room_id']) || !is_string($_GET['room_id']) || strlen($_GET['room_id']) !== 32 || !ctype_xdigit($_GET['room_id'])){
    $error = 'トークルームが見つかりません。';
}else{
    
    require_once __DIR__.'/../db.php';
    require_once __DIR__.'/check.php';
    $room = dmcheck($pdo,$_SESSION['user_id'],$_GET['room_id']);
    if(is_null($room)){
        $error = 'トークルームが見つかりません。';
    }
}
//メッセージ取得
if(is_null($error)){
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE conversation_id = ? ORDER BY sent_at ASC, id ASC");
    $stmt->execute([$room['id']]);
    $messages = $stmt->fetchAll();
    if(empty($messages)){
        $info = 'まだトークがありません。話しかけてみましょう！';
        var_dump($info);
    }else{
        var_dump($messages);
    }
}else{
    var_dump($error);
}
?>
<!DOCTYPE HTML>
<html>
    <head>
        <title></title>
    </head>
    <body>
        <form action="send.php" method="post">
            <input type="hidden" name="room_id" value="<?= $_GET['room_id'] ?>">
            <input type="text" name="body">
            <button type="submit">送信</button>
        </form>
    </body>
</html>