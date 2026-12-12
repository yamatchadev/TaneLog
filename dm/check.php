<?php
//DM諸操作の前のチェック

function dmcheck(PDO $pdo, int $user_id, string $room_id){

    //ルームIDが存在するか
    $stmt = $pdo->prepare("SELECT * FROM conversations WHERE room_id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch(); 

    if(!$room){
        return null;
    }
    //ログインユーザーが会話のメンバーか
    //conversation_idはconversationsのID
    $stmt = $pdo->prepare("SELECT EXISTS(SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ?) AS is_exists;");
    $stmt->execute([$room['id'],$user_id]);
    $is_member = $stmt->fetch();
    if(!$is_member['is_exists']){
        return null;
    }
    //成功
    return $room; 
}
