<?php
require_once __DIR__.'/../api/notify_function.php';
require_once __DIR__.'/../api/csrf.php';
require_once __DIR__.'/../db.php';
require_once __DIR__.'/check.php';
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header('Location: /../timeline.php');
    exit;
}


if(!isset($_POST['csrf']) || !checkCSRF($_POST['csrf'])){
    $_SESSION['error'] = '認証エラーです。';
    header('Location: /../timeline.php');
    exit;
}
require_once __DIR__.'/../api/logincheck.php';
if(!isset($_POST['room_id']) || !is_string($_POST['room_id']) || strlen($_POST['room_id']) !== 32 || !ctype_xdigit($_POST['room_id'])){
    $_SESSION['error'] = 'トークルームが見つかりません。';
    header('Location: /../timeline.php');
    exit;
}

if(!isset($_POST['body'])){
    $_SESSION['error'] = 'DMの送信にエラーが発生しました。';
    header('Location: talkroom.php?room_id='.$_POST['room_id']);
    exit;
}
//ルーム存在チェック

$room = dmcheck($pdo,$_SESSION['user_id'],$_POST['room_id']);
if(is_null($room)){
    $_SESSION['error'] = 'DMの送信にエラーが発生しました。';
    header('Location: /../timeline.php');
    exit;
}
//本文の検証 エラー出したとき文章戻したほうがいい？長文打った後に消されたら発狂ものだよな
function senderror(string $error, bool $is_string){
    if($is_string){
        $_SESSION['old_body'] = mb_strlen($_POST['body']) > 10000 ? mb_substr($_POST['body'], 0, 10000) : $_POST['body']; //10000文字上限、出すときはhtmlspecialchars必須
    }
    $_SESSION['error'] = $error;
    header('Location: talkroom.php?room_id='.$_POST['room_id']);
    exit;
}
if(!is_string($_POST['body'])){
    senderror('文字を入力してください。', false);
}
if(!mb_check_encoding($_POST['body'],'UTF-8')){
    senderror('文字コードエラーです。もう一度お試しください。', true);
}
$body_clean = mb_trim($_POST['body']);
if($body_clean === ''){
    senderror('文字を入力してください。',true);
}

if(mb_strlen($body_clean) > 1000){
    senderror('文字数上限は1000字以下です。', true);
}


//挿入
try{
    $pdo->beginTransaction();
    //自分以外のユーザーIDを取得（通知用）
    $stmt=$pdo->prepare("SELECT u.id FROM conversation_members AS cm JOIN users AS u ON cm.user_id = u.id WHERE cm.conversation_id = ? AND cm.user_id != ?");
    $stmt->execute([$room['id'],$_SESSION['user_id']]);
    $partners = $stmt->fetchAll(PDO::FETCH_COLUMN);
    //メッセージ登録
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, conversation_id, body) VALUES (?,?,?)");
    $stmt->execute([$_SESSION['user_id'],$room['id'],$body_clean]);

    //グループの最終送信日時更新
    $stmt = $pdo->prepare("UPDATE conversations SET latest_msg_at = NOW() WHERE id = ?");
    $stmt->execute([$room['id']]);

    //実行する
    $pdo->commit();

}catch(PDOException $e){
    if(!$pdo->inTransaction()){
        error_log($e->getMessage());
        header('Location:/../dberror.php');
        exit;
    }
    //エラー起きたら
    $pdo->rollBack();
    error_log('DM送信エラー：'.$e->getMessage());
    senderror('送信エラーです。もう一度お試しください。',true);
    exit;
}
try{
    //通知
    $title = $room['name'] ?? $_SESSION['nickname'];
    $notify_content = $body_clean;
    if($room['type'] === 'group'){
        $content = mb_strlen($notify_content) > 30
                    ? mb_substr($notify_content, 0, 30) . '…'
                    : $notify_content;        
        $content_preview = $_SESSION['nickname'].': '.$content;
    }else{
        $content_preview = mb_strlen($notify_content) > 30
                        ? mb_substr($notify_content, 0, 30) . '…'
                        : $notify_content;        
    }

    $url = '/dm/talkroom.php?room_id='.$room['room_id'];
    sendPushNotification($pdo,$partners,$title,$content_preview,$url);

}catch(Throwable $e){
    error_log($e->getMessage());
}
header('Location: talkroom.php?room_id='.$room['room_id']);
exit;    