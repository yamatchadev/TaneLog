<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    if (!isset($_COOKIE['remember_token'])) {
        $_SESSION['login'] = 0;
        $_SESSION['user_id'] = 1;
        exit;
    }else{
        require_once 'db.php';
        $token = hash('sha256', $_COOKIE['remember_token']);
        $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            $_SESSION['login'] = 0;
            $_SESSION['user_id'] = 1;
            exit;
        }

        $_SESSION['user_id'] = $user['id'];
        }
}
$_SESSION['login'] = 1;
?>