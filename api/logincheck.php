<?php
require_once __DIR__ . '/../db.php';
// ゲストは認めない
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

if(!isset($_SESSION['user_id']) || $_SESSION['user_id'] === 1) {
    if(!isset($_COOKIE['remember_token'])){ //remember_tokenがないとき
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: /login.php');
        exit;
    }else{
        
        $token = hash('sha256',$_COOKIE['remember_token']);
        try{
            $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ?");
            $stmt->execute([$token]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);            
        }catch(PDOException $e){
            error_log($e->getMessage());
            header('Location:/../dberror.php');
            exit;
        }

        if(!$user){ // DBにない
            //echo "クッキーのトークンがDBと一致しません。";
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            header('Location: /login.php');
            exit;
        }else{
            // DBにある
            require_once __DIR__.'/csrf.php';
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nickname'] = $user['nickname'];
        }
    }   
}
require_once __DIR__.'/csrf.php';
$_SESSION['csrf'] = makeCSRF(false);
$stmt = $pdo->prepare("SELECT username,nickname FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$_SESSION['username'] = $user['username'];
$_SESSION['nickname'] = $user['nickname']; 

?>