<?php
echo 'DM機能はただいま実装途中です。完成までお待ちください。申し訳ございません。';
echo '<a href="/../timeline.php">戻る</a>';
require_once __DIR__.'/../api/logincheck.php';
require_once __DIR__.'/../db.php';
//ログインユーザーがメンバになっている会話を探す
$stmt = $pdo->prepare("SELECT * FROM conversation_members WHERE ");
?>
<br>
<a href="create_dm.php?talkuser_id=24">開発者とのDMを開く</a>