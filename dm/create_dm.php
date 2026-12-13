<?php

require_once __DIR__.'/../api/logincheck.php';
require_once __DIR__.'/../db.php';

if(isset($_GET['talkuser_id'])){
    $loginuser_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
    $talkuser_id = filter_var($_GET['talkuser_id'], FILTER_VALIDATE_INT);
    if($talkuser_id === false){
        exit("IDが無効です。");
    }
    if($loginuser_id === $talkuser_id){
        exit("自分自身とDMをすることはできません。");
    }
    $stmt = $pdo->prepare("SELECT conversation_id FROM conversation_members WHERE user_id IN (?, ?) GROUP BY conversation_id HAVING COUNT(*) = 2");
    $stmt->execute([$loginuser_id,$talkuser_id]);
    $conv_id = $stmt->fetchColumn();
    if(!$conv_id){
        // 新しくDMつくる(存在するユーザーか確認)

        $user_exist = $pdo->prepare("SELECT EXISTS(SELECT 1 FROM users WHERE id = ?) AS is_exists;");
        $user_exist ->execute([$talkuser_id]);
        $user_exist = $user_exist->fetch();
        if(!$user_exist['is_exists']){
            exit("指定されたユーザーは存在しません。");
        }
        //トランザクション
        try{
            $pdo->beginTransaction();
            $room_id = bin2hex(random_bytes(16));
            $createdm = $pdo->prepare("INSERT INTO conversations (room_id, type) VALUE (?, ?)");
            $createdm ->execute([$room_id,'direct']);
            $room_sql_id = $pdo->lastInsertId(); //conversation_id用
            $joindm = $pdo->prepare("INSERT INTO conversation_members (user_id, conversation_id) VALUE (?, ?), (?, ?)");
            $joindm ->execute([$loginuser_id, $room_sql_id, $talkuser_id, $room_sql_id]);
            $pdo->commit();            
        }catch(PDOException $e){
            $pdo->rollBack();
            echo 'エラーが発生しました。';
            error_log($e->getMessage());
            exit;
        }

    }else{
        // 既存のDMに移動
        $room_id = $pdo->prepare("SELECT room_id FROM conversations WHERE id = ?");
        $room_id ->execute([$conv_id]);
        $room_id = $room_id->fetchColumn();

    }
    $url = 'talkroom.php?room_id='.$room_id;
    header('Location: '.$url);
    exit;
}
