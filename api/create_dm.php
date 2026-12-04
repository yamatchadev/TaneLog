<?php

require_once __DIR__.'/logincheck.php';
require_once __DIR__.'/../db.php';

if(isset($_GET['talkuser_id'])){
    $talkuser_id = filter_var($_GET['talkuser_id'], FILTER_VALIDATE_INT);
    if($talkuser_id == false){
        exit("IDが無効です。");
    }
    if($_SESSION['user_id'] === $talkuser_id){
        exit("自分自身とDMをすることはできません。");
    }
    $stmt = $pdo->prepare("SELECT conversation_id FROM conversation_members WHERE user_id IN (?, ?) GROUP BY conversation_id HAVING COUNT(*) = 2");
    $stmt->execute([$_SESSION['user_id'],$talkuser_id]);
    $conv_id = $stmt->fetchColumn();
    if(!$conv_id){
        // 新しくDMつくる(存在するユーザーか確認)
        $user_exist = $pdo->prepare("SELECT EXISTS(SELECT * FROM users WHERE id = ?) AS is_exists;");
        $user_exist ->execute([$talkuser_id]);
        $user_exist = $user_exist->fetch();
        if(!$user_exist['is_exists']){
            exit("指定されたユーザーは存在しません。");
        }

        $createdm = $pdo->prepare("INSERT INTO conversations () VALUE ()");
    }else{
        // 既存のDMに移動
    }
}
