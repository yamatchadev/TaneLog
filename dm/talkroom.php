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
    //相手の情報取得
    $stmt = $pdo->prepare("SELECT u.id, u.username, u.nickname, u.icon_path FROM conversation_members AS cm 
                           JOIN users AS u ON cm.user_id = u.id WHERE cm.conversation_id = ? AND cm.user_id != ?");
    $stmt->execute([$room['id'],$_SESSION['user_id']]);
    $partners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!$partners){
        $partners = ['id' => 0, 'username' => 'deleted_user', 'nickname' => '退会したユーザー', 'icon_path' => null];
    }
    //メッセージ取得
    $stmt = $pdo->prepare("SELECT m.id,m.sender_id,m.body,m.sent_at, u.nickname FROM messages AS m
                           LEFT JOIN users as u ON m.sender_id = u.id
                           WHERE m.conversation_id = ?
                           ORDER BY m.sent_at DESC, m.id DESC LIMIT 50");
    $stmt->execute([$room['id']]);
    $messages = $stmt->fetchAll();
    if(empty($messages)){
        $info = 'まだトークがありません。話しかけてみましょう！';
    }else{
        $messages = array_reverse($messages);
    }
}else{
    var_dump($error);
}
?>
<!DOCTYPE HTML>
<html>
    <head>
        <title><?php if(!isset($_SESSION['error'])){ echo htmlspecialchars($partners[0]['nickname'])."(@".$partners[0]['username'].")さんとのDM";}else{echo 'エラー - TaneLog';} ?></title>
    </head>
    <body>
        <main class="container">
            <?php if(!isset($info)):?>
            <?php foreach($messages as $m): ?>
                <p><?= $m['sender_id'] ?></p>
                <p><?= $m['body'] ?></p>
                <p><?= $m['sent_at'] ?></p>
            <?php endforeach;endif;?>
            <div class="send-form">
                <?php if(isset($info)):?>
                    <p><?= $info ?></p>
                <?php endif;?>
                <?php if(isset($_SESSION['error'])):?>
                    <p><?= $_SESSION['error']; ?></p>            
                <?php unset($_SESSION['error']);else:?>                
                    <form action="send.php" method="post">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                        <input type="hidden" name="room_id" value="<?= $_GET['room_id'] ?>">
                        <textarea type="text" name="body" value="<?php if(isset($_SESSION['body'])){echo htmlspecialchars($_SESSION['body']);unset($_SESSION['body']);}?>" rows="3"></textarea>
                        <button type="submit">送信</button>
                    </form>            
                <?php endif;?>
            </div>            
            <a href="https://tanelog.app">戻る</a>
        </main>


    </body>
</html>