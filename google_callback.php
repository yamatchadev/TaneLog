<?php
require_once 'google_client.php';
require_once 'db.php';
function headertologin(){
    header('Location: login.php');
    exit;
}
function loginsuruyo(PDO $pdo, string $userId){
    session_regenerate_id();
    $_SESSION['user_id'] = $userId;
    $stmt = $pdo->prepare("SELECT username,nickname FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $_SESSION['username'] = $user['username'];
    $_SESSION['nickname'] = $user['nickname']; 
    // Cookie設定
    $auto_login_token = bin2hex(random_bytes(32));
    $auto_login_token_hashed = hash('sha256', $auto_login_token);
    $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
    $stmt->execute([$auto_login_token_hashed, $userId]);
    $stmt->fetch(PDO::FETCH_ASSOC);
    if($stmt){
        setcookie('remember_token', $auto_login_token, [
                    'expires'  => time() + (60*60*24*30),
                    'path'     => '/',
                    'secure'   => true,
                    'httponly' => false,
                    'samesite' => 'Lax',
        ]);                
    }else{
        header('dberror.php');
        exit;
    }
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    // CSRF対策
    require_once __DIR__.'/api/csrf.php';
    $csrf = makeCSRF(true);
    if($csrf !== $_SESSION['csrf']){
        $_SESSION['error'] = 'もう一度お試しください。';
    }
    header('Location: timeline.php');
    exit;
}
if(isset($_GET['error'])){
    $_SESSION['error'] = '認証エラーです。';
    headertologin();
}
$client = connectgoogle();
if(!isset($_SESSION['google_oauth_state']) || !hash_equals($_SESSION['google_oauth_state'], $_GET['state'])){
    unset($_SESSION['google_oauth_state']);
    $_SESSION['error'] = '認証エラーです。';
    headertologin();
}
unset($_SESSION['google_oauth_state']);
$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
if(array_key_exists('error',$token)){
    $_SESSION['error'] = '認証エラーです。';
    headertologin();
}
$check = $client->verifyIdToken($token['id_token']);
if(!$check || $check['email_verified'] !== true){
    $_SESSION['error'] = '認証エラーです。';
    headertologin();
}
//すでにGoogle連携済みか
$stmt = $pdo->prepare("SELECT user_id FROM user_identities WHERE provider = ? AND provider_user_id = ?");
$stmt->execute(['google',$check['sub']]);
$userId = $stmt->fetchColumn();
if($userId){
    //連携済み
    loginsuruyo($pdo,$userId);
}else{
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$check['email']]);
    $userId = $stmt->fetchColumn();
    if($userId){
        $stmt = $pdo->prepare("INSERT INTO user_identities (user_id, provider, provider_user_id) VALUES (?,?,?)");
        $stmt->execute([$userId,'google',$check['sub']]);
        loginsuruyo($pdo,$userId);
    }else{
        $username = 'user-'.random_int(1,99999999);
        $nickname = $check['given_name'];
        $remember_token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("INSERT INTO users (username,nickname,email,remember_token) VALUES (?,?,?,?)");
        $stmt->execute([$username,$nickname,$check['email'],$remember_token]);
        setcookie('remember_token', $remember_token, [
                    'expires'  => time() + (60*60*24*30),
                    'path'     => '/',
                    'secure'   => true,
                    'httponly' => false,
                    'samesite' => 'Lax',
        ]);
        $userId = $pdo->lastInsertId();
        $stmt = $pdo->prepare("INSERT INTO user_identities (user_id, provider, provider_user_id) VALUES (?,?,?)");
        $stmt->execute([$userId,'google',$check['sub']]);
        loginsuruyo($pdo,$userId);
    }
}
?>
