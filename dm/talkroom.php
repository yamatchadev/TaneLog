<?php
require_once __DIR__.'/../db.php';
$stmt = $pdo->prepare("SELECT * FROM conversations WHERE room_id = ?");
$stmt->execute([$_GET['room_id']]);
$info = $stmt->fetch();
var_dump($info);