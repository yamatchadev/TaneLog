<?php
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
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
require_once __DIR__.'/../db.php';
require_once __DIR__.'/check.php';
$room = dmcheck($pdo,$_SESSION['user_id'],$_POST['room_id']);
if(is_null($room)){
    $_SESSION['error'] = 'DMの送信にエラーが発生しました。';
    header('Location: timeline.php');
    exit;
}
//本文の検証 エラー出したとき文章戻したほうがいい？長文打った後に消されたら発狂ものだよな
function senderror(string $error){
    $_SESSION['old_body'] = mb_strlen($_POST['body']) > 10000 ? mb_substr($_POST['body'], 0, 10000) : $_POST['body']; //10000文字上限、出すときはhtmlspecialchars必須
    $_SESSION['error'] = $error;
    header('Location: talkroom.php?room_id='.$_POST['room_id']);
    exit;
}
if(!is_string($_POST['body'])){
    senderror('文字を入力してください。');
}
if(mb_check_encoding($_POST['body'],'UTF-8')){
    senderror('文字コードエラーです。もう一度お試しください。');
}
$body_clean = mb_trim($_POST['body']);
if($body_clean === ''){
    senderror('文字を入力してください。');
}

if(mb_strlen($body_clean) > 1000){
    senderror('文字数上限は1000字以下です。');
}


//挿入
try{
    $pdo->beginTransaction();

    //メッセージ登録
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, conversation_id, body) VALUES (?,?,?)");
    $stmt->execute([$_SESSION['user_id'],$room['id'],$body_clean]);

    //グループの最終送信日時更新
    $stmt = $pdo->prepare("UPDATE latest_msg_at FROM conversations WHERE id = ?");
    $stmt->execute([$room['id']]);

    //実行する
    $pdo->commit();
    header('Location: talkroom.php?room_id='.$_POST['room_id']);
    exit;
}catch(PDOException $e){
    //エラー起きたら
    $pdo->rollBack();
    error_log('DM送信エラー：'.$e->getMessage());
    senderror('送信エラーです。もう一度お試しください。');
}
