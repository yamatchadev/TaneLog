<?php
require_once __DIR__.'/logincheck.php';
require_once __DIR__.'/../db.php';

$stmt = $pdo->prepare("SELECT * FROM conversation_members WHERE ")