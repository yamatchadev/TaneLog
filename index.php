<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}
$register_error = $_SESSION['register_error'] ?? null;
unset($_SESSION['register_error']); 
$debug = "";
require_once __DIR__.'/db.php';
// すでにログイン済みだったらtimeline.phpに遷移
if(isset($_SESSION['user_id']) && $_SESSION['user_id'] !== 1) {
    if(isset($_SESSION['redirect_after_login'])){
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        header('Location:'.$_SESSION['redirect_after_login']);
        unset($_SESSION['redirect_after_login']);
        exit;
    }else{
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        header('Location: timeline.php');
        exit;
    }
} elseif(isset($_COOKIE['remember_token'])) {

    
    $token = hash('sha256',$_COOKIE['remember_token']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($user){
        $_COOKIE['remember_token'] = array();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nickname'] = $user['nickname'];
        $newtoken = bin2hex(random_bytes(32));
        setcookie('remember_token', $newtoken, [
                    'expires'  => time() + (60*60*24*30),
                    'path'     => '/',
                    'secure'   => true,
                    'httponly' => false,
                    'samesite' => 'Lax',
        ]);       
        $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([hash('sha256',$newtoken),$user['id']]);
        if($stmt){
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            header('Location: timeline.php');      
            exit;      
        }else{
            $error = "DBへのトークン登録に失敗しました。";
        }

    }elseif($_SERVER['REQUEST_METHOD'] === 'POST'){

        $email = $_POST['email'];
        $pass = $_POST['pass'];

        // メールアドレスでユーザーを検索
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        // SNSログイン（パスワードがNULLの時はエラー）
        // ユーザーが存在して、パスワードが一致するか確認
        if ($user['password'] !== null && $user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nickname'] = $user['nickname'];
            // Cookie設定
            $auto_login_token = bin2hex(random_bytes(32));
            $auto_login_token_hashed = hash('sha256', $auto_login_token);
            $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$auto_login_token_hashed, $user['id']]);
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
                $error = 'もう一度お試しください。';
                exit;
            }
            if(isset($_SESSION['redirect_after_login'])){

                header('Location:'.$_SESSION['redirect_after_login']);
                exit;
            }else{
                header('Location: timeline.php');
                exit;
            }
    } else {
        $error = 'メールアドレスまたはパスワードが違います。';
    }        
}else{
    $debug = "クッキー上のトークンがデータベースにありません。";
}
}elseif($_SERVER['REQUEST_METHOD'] === 'POST'){
    $debug = "クッキーがありません。";
        require_once 'db.php';
        $email = $_POST['email'];
        $pass = $_POST['pass'];

        // メールアドレスでユーザーを検索
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        // ユーザーが存在して、パスワードが一致するか確認
        if ($user['password'] !== null && $user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nickname'] = $user['nickname'];
            // Cookie設定
            $auto_login_token = bin2hex(random_bytes(32));
            $auto_login_token_hashed = hash('sha256', $auto_login_token);
            $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$auto_login_token_hashed, $user['id']]);
            setcookie('remember_token', $auto_login_token, [
                'expires'  => time() + (60*60*24*30),
                'path'     => '/',
                'secure'   => true,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            // CSRF対策
            require_once __DIR__.'/api/csrf.php';
            $csrf = makeCSRF(true);
            if($csrf !== $_SESSION['csrf']){
                $error = 'もう一度お試しください。';
                exit;
            }
            if(isset($_SESSION['redirect_after_login'])){
                header('Location:'.$_SESSION['redirect_after_login']);
                exit;
            }else{
                header('Location: timeline.php');
                exit;
            }
        } else {
            $error = 'メールアドレスまたはパスワードが違います。';
        }        
    } else{
        $debug = "ポストなしクッキーなし";
    }

// ランダム背景を決める
$dirPath = './background/*';
$files = glob($dirPath);
if($files !== false && count($files) > 0) {
    $randomIndex = array_rand($files);
    $randombackground = $files[$randomIndex];
}
?>
<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>TaneLog - 学ぶ人のための投稿・交流アプリ</title>
        <meta name="description" content="TaneLogはPHPを学ぶ人のための投稿・交流アプリです。学習ログをタイムラインに投稿したり、記事を書いて知識をストックしたり、いいね・リプライで他の学習者とつながれます。">
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#fef8e5">
        <link rel="apple-touch-icon" href="/icon/icon-192.png">
        <link rel="stylesheet" href="css/style.css">
        <script type="application/ld+json">
        {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": "タネログ",
        "alternateName": ["TaneRog","tanerog","たねろぐ", "TaneLog", "Tanelog"],
        "url": "https://tanelog.app"
        }
        </script>
        <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js');
            });
        }
        </script>
        
        <style>
            /* ==== テーマ共通定義 ==== */
            :root {
                --primary-color: #6A8B65;
                --primary-dark: #546d50;
                --bg-color: #f4f6f9;
                --card-bg: #ffffff;
                --text-color: #333333;
                --text-muted: #6b7280;
                --border-color: #e2e8f0;
                --input-bg: #ffffff;
                --shadow-soft: 0 10px 30px rgba(79, 93, 149, 0.12);
            }

            * { box-sizing: border-box; }

            body {
                margin: 0;
                background-color: var(--bg-color);
                color: var(--text-color);
            }

            a { color: var(--primary-color); }

            /* ==== ヒーローセクション(背景写真 + ログインカード) ==== */
            .hero {
                position: relative;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 40px 20px;
                background-image: url('<?= $randombackground ?>');
                background-size: cover;
                background-position: center;
            }
            .hero::before {
                content: "";
                position: absolute;
                inset: 0;
                background: rgba(20, 24, 40, 0.45);
                backdrop-filter: blur(3px);
            }
            .hero-inner {
                position: relative;
                z-index: 1;
                display: flex;
                flex-wrap: wrap;
                gap: 40px;
                align-items: center;
                justify-content: center;
                max-width: 900px;
                width: 100%;
            }

            /* 紹介文パネル */
            .intro {
                flex: 1 1 340px;
                color: #ffffff;
                padding: 10px;
            }
            .intro .eyebrow {
                display: inline-block;
                font-size: 13px;
                font-weight: bold;
                letter-spacing: 0.05em;
                background: rgba(255, 255, 255, 0.15);
                border: 1px solid rgba(255, 255, 255, 0.3);
                border-radius: 999px;
                padding: 4px 12px;
                margin-bottom: 16px;
            }
            .intro h1 {
                font-size: 40px;
                line-height: 1.2;
                margin: 0 0 16px;
            }
            .intro p {
                font-size: 16px;
                line-height: 1.7;
                color: rgba(255, 255, 255, 0.9);
                margin: 0 0 24px;
                max-width: 440px;
            }
            .intro-links a {
                color: #ffffff;
                text-decoration: underline;
                font-size: 14px;
            }

            /* ログインカード(既存デザインを踏襲) */
            .login-card {
                background: var(--card-bg);
                border-radius: 12px;
                padding: 30px;
                box-shadow: 0px 0px 30px 0px rgba(0, 0, 0, 0.32);
                width: 100%;
                max-width: 400px;
                flex: 0 1 400px;
                border: 1px solid var(--border-color);
            }
            .login-card-header {
                display: flex;
                justify-content: center; /* 水平方向の中央揃え */
                align-items: center;     /* 垂直方向の中央揃え */
                height: 50px;           /* 必要に応じて高さを指定 */
            }
            .logo {
                width: 200px;
                color: var(--primary-color);
                margin: auto;
                font-size: 28px;
            }
            .login-card h2 {
                font-size: 18px;
                margin-bottom: 20px;
                color: var(--text-color);
                opacity: 0.9;
            }
            .form-group {
                margin-bottom: 15px;
            }
            label {
                display: block;
                margin-bottom: 6px;
                font-size: 14px;
                font-weight: bold;
                color: var(--text-color);
                opacity: 0.8;
            }
            input {
                width: 100%;
                padding: 10px 12px;
                background-color: var(--input-bg);
                border: 1px solid var(--border-color);
                color: var(--text-color);
                border-radius: 6px;
                font-size: 15px;
            }
            input:focus {
                outline: none;
                border-color: var(--primary-color);
            }
            button {
                width: 100%;
                background-color: var(--primary-color);
                color: white;
                border: none;
                padding: 12px;
                border-radius: 6px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
                margin-top: 10px;
            }
            button:hover {
                background-color: var(--primary-dark);
            }
            .error-msg {
                background-color: #fff5f5;
                color: #c53030;
                border: 1px solid #fed7d7;
                padding: 10px;
                border-radius: 6px;
                margin-bottom: 15px;
                font-size: 14px;
            }
            .link-p {
                text-align: center;
                margin-top: 20px;
                font-size: 14px;
                color: var(--text-color);
                opacity: 0.7;
            }
            .link-p a {
                color: var(--primary-color);
                text-decoration: none;
                font-weight: bold;
            }
            .panels {
                position: relative;
                transition: height 0.4s ease;
            }
            .panel {
                position: absolute;
                top: 0; left: 0;
                width: 100%;
                opacity: 0;
                visibility: hidden;          /* Tabキーで隠れた入力欄に飛ばないように */
                /*transform: translateY(20px);*/
                transition: opacity 0.3s ease, transform 0.4s ease, visibility 0.3s;
            }
            .panel.active {
                opacity: 1;
                visibility: visible;
                transform: translateX(0);
            }

            /* ==== 機能紹介セクション ==== */
            .features {
                max-width: 1000px;
                margin: 0 auto;
                padding: 70px 20px;
            }
            .features h2.section-title {
                text-align: center;
                font-size: 26px;
                color: var(--text-color);
                margin-bottom: 8px;
            }
            .features p.section-sub {
                text-align: center;
                color: var(--text-muted);
                margin-bottom: 40px;
                font-size: 15px;
            }
            .feature-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 24px;
            }
            .feature-card {
                background: var(--card-bg);
                border: 1px solid var(--border-color);
                border-radius: 12px;
                padding: 24px;
                box-shadow: var(--shadow-soft);
            }
            .feature-card .icon {
                width: 44px;
                height: 44px;
                border-radius: 10px;
                background: rgba(79, 93, 149, 0.1);
                color: var(--primary-color);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                font-weight: bold;
                margin-bottom: 16px;
            }
            .feature-card h3 {
                font-size: 17px;
                margin: 0 0 8px;
                color: var(--text-color);
            }
            .feature-card p {
                font-size: 14px;
                line-height: 1.6;
                color: var(--text-muted);
                margin: 0;
            }

            /* ==== フッター ==== */
            footer {
                text-align: center;
                padding: 30px 20px;
                font-size: 13px;
                color: var(--text-muted);
                border-top: 1px solid var(--border-color);
            }
            footer a {
                color: var(--primary-color);
                text-decoration: none;
                font-weight: bold;
            }

            @media (max-width: 640px) {
                .intro h1 { font-size: 30px; }
                .hero-inner { gap: 30px; }
            }
            .register-btn {
                width: 100%;
                background-color: var(--primary-color);
                color: white;
                border: none;
                padding: 12px;
                border-radius: 6px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
                margin-top: 10px;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 46px;
            }
            .register-btn:disabled {
                background-color: #b8c4b5;
                cursor: not-allowed;
            }
            .register-btn:hover:not(:disabled) {
                background-color: var(--primary-dark);
            }
            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }
            .loading {
                width: 24px;
                height: 24px;
                border-radius: 50%;
                border: 0.25rem solid rgba(255, 255, 255, 0.2);
                border-top-color: rgb(255, 255, 255);
                animation: spin 1s infinite linear;
            }

            .gsi-material-button {
                -moz-user-select: none;
                -webkit-user-select: none;
                -ms-user-select: none;
                -webkit-appearance: none;
                background-color: WHITE;
                background-image: none;
                border: 1px solid #747775;
                -webkit-border-radius: 20px;
                border-radius: 20px;
                -webkit-box-sizing: border-box;
                box-sizing: border-box;
                color: #1f1f1f;
                cursor: pointer;
                font-family: 'Roboto', arial, sans-serif;
                font-size: 14px;
                height: 40px;
                letter-spacing: 0.25px;
                outline: none;
                overflow: hidden;
                padding: 0 12px;
                position: relative;
                text-align: center;
                -webkit-transition: background-color .218s, border-color .218s, box-shadow .218s;
                transition: background-color .218s, border-color .218s, box-shadow .218s;
                vertical-align: middle;
                white-space: nowrap;
                width: auto;
                max-width: 400px;
                min-width: min-content;
            }

            .gsi-material-button:hover{
                background-color: WHITE;
                background-image: none;
            }

            .gsi-material-button .gsi-material-button-icon {
                height: 20px;
                margin-right: 10px;
                min-width: 20px;
                width: 20px;
            }

            .gsi-material-button .gsi-material-button-content-wrapper {
                -webkit-align-items: center;
                align-items: center;
                display: flex;
                -webkit-flex-direction: row;
                flex-direction: row;
                -webkit-flex-wrap: nowrap;
                flex-wrap: nowrap;
                height: 100%;
                justify-content: space-between;
                position: relative;
                width: 100%;
            }

            .gsi-material-button .gsi-material-button-contents {
                -webkit-flex-grow: 1;
                flex-grow: 1;
                font-family: 'Roboto', arial, sans-serif;
                font-weight: 500;
                overflow: hidden;
                text-overflow: ellipsis;
                vertical-align: top;
            }

            .gsi-material-button .gsi-material-button-state {
                -webkit-transition: opacity .218s;
                transition: opacity .218s;
                bottom: 0;
                left: 0;
                opacity: 0;
                position: absolute;
                right: 0;
                top: 0;
            }

            .gsi-material-button:disabled {
                cursor: default;
                background-color: #ffffff61;
                border-color: #1f1f1f1f;
            }

            .gsi-material-button:disabled .gsi-material-button-contents {
                opacity: 38%;
            }

            .gsi-material-button:disabled .gsi-material-button-icon {
                opacity: 38%;
            }

            .gsi-material-button:not(:disabled):active .gsi-material-button-state, 
            .gsi-material-button:not(:disabled):focus .gsi-material-button-state {
                background-color: #303030;
                opacity: 12%;
            }

            .gsi-material-button:not(:disabled):hover {
                -webkit-box-shadow: 0 1px 2px 0 rgba(60, 64, 67, .30), 0 1px 3px 1px rgba(60, 64, 67, .15);
                box-shadow: 0 1px 2px 0 rgba(60, 64, 67, .30), 0 1px 3px 1px rgba(60, 64, 67, .15);
            }

            .gsi-material-button:not(:disabled):hover .gsi-material-button-state {
                background-color: #303030;
                opacity: 8%;
            }
            .sns-login{
                margin-top: 10px;
                text-align: center;
            }
        </style>
    </head>
    <body>

        <section class="hero">
            <div class="hero-inner">
                <div class="intro">
                    <span class="eyebrow">プログラミング学習者向けSNS</span>
                    <h1>TaneLog</h1>
                    <p>
                        学んだことをタイムラインに投稿し、記事にまとめてストックし、
                        いいね・リプライで他の学習者とつながる。
                        学ぶ人のための、小さなコミュニティです。
                    </p>
                    <p class="intro-links">
                        <a href="#features">できることを見る ↓</a>
                    </p>
                </div>

                <div class="login-card">
                    <div class="login-card-header"><img src="img/tanelog_login.png" alt="TaneLog Logo" class="logo">
                </div>
                <div class="panels" id="panels">
                    <div class="panel <?php if(!isset($register_error)){ echo 'active';}?>" id="login-panel">
                        <h2>ログイン</h2>

                        <?php if (isset($error)): ?>
                            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['redirect_after_login'])):?>
                            <div class="error-msg">このページにアクセスするにはログインしてください。</div>
                        <?php endif; ?>
                        <?php if(isset($_SESSION['error'])):?>
                            <div class="error-msg"><?= $_SESSION['error'] ?></div>
                        <?php unset($_SESSION['error']);?>
                        <?php endif;?> 
                        <form action="index.php" method="post">
                            <div class="form-group">
                                <label>メールアドレス</label>
                                <input type="email" name="email" placeholder="example@email.com" required value="<?php if(isset($email)) {echo htmlspecialchars($email);} ?>">
                            </div>
                            <div class="form-group">
                                <label>パスワード</label>
                                <input type="password" name="pass" placeholder="••••••••" required>
                            </div>
                            <button type="submit">ログイン</button>
                        </form>
                    
                        <!-- Googleボタン -->
                        <div class="sns-login">
                            <button class="gsi-material-button" onclick=location.href="google_login.php">
                                <div class="gsi-material-button-state"></div>
                                <div class="gsi-material-button-content-wrapper">
                                    <div class="gsi-material-button-icon">
                                        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" xmlns:xlink="http://www.w3.org/1999/xlink" style="display: block;">
                                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"></path>
                                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"></path>
                                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"></path>
                                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"></path>
                                            <path fill="none" d="M0 0h48v48H0z"></path>
                                        </svg>
                                    </div>
                                    <span class="gsi-material-button-contents">Googleでログイン</span>
                                    <span style="display: none;">Sign in with Google</span>
                                </div>
                            </button>
                        </div>
                        <p class="link-p">または <a href="" id="to-register">新規登録</a></p>
                    </div>
                    <!--ここから新規登録-->
                    <div class="panel <?php if(isset($register_error)){ echo 'active';}?>" id="register-panel">
                        <h2>新規登録</h2>

                        <?php if (!empty($register_error)): ?>
                            <div class="error-msg"><?= htmlspecialchars($register_error) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($_SESSION['info'])):?>
                            <div class="info-msg"><?= $info ?></div>
                        <?php endif;?>
                        <form action="send_email.php" method="post">
                            <div class="form-group">
                                <label>メールアドレス</label>
                                <input type="email" name="email" placeholder="example@email.com" required value="<?php if(isset($_SESSION['email'])){echo htmlspecialchars($_SESSION['email']);}?>">
                            </div>
                            <button type="submit" class="register-btn" disabled>次へ</button>
                        </form>
                        <!-- Googleボタン -->
                        <div class="sns-login">
                            <button class="gsi-material-button" onclick=location.href="google_login.php">
                                <div class="gsi-material-button-state"></div>
                                <div class="gsi-material-button-content-wrapper">
                                    <div class="gsi-material-button-icon">
                                        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" xmlns:xlink="http://www.w3.org/1999/xlink" style="display: block;">
                                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"></path>
                                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"></path>
                                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"></path>
                                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"></path>
                                            <path fill="none" d="M0 0h48v48H0z"></path>
                                        </svg>
                                    </div>
                                    <span class="gsi-material-button-contents">Googleで新規登録</span>
                                    <span style="display: none;">Sign up with Google</span>
                                </div>
                            </button>
                        </div>
                        <p class="link-p">すでにアカウントをお持ちですか？ <a href="" id="to-login">ログイン</a></p>
                    </div>                    
                </div>

                </div>
            </div>
        </section>

        <section class="features" id="features">
            <h2 class="section-title">TaneLogでできること</h2>
            <p class="section-sub">学習・発信・交流をひとつの場所で</p>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="icon">投</div>
                    <h3>自由な投稿デザイン</h3>
                    <p>文字色・太字・斜体・下線・中央揃えなど、投稿のデザインを自由に変更でき、唯一無二の投稿が生まれます。</p>
                </div>
                <div class="feature-card">
                    <div class="icon">記</div>
                    <h3>記事を書いて残す</h3>
                    <p>まとまった知識は記事として誰でも執筆でき、あとから読み返せる形でストックできます。ほかのユーザーからの意見も手に入ります。</p>
                </div>
                <div class="feature-card">
                    <div class="icon">交</div>
                    <h3>いいね・リプライで交流</h3>
                    <p>他の学習者の投稿にいいねやリプライを送り、励まし合いながら学べます。</p>
                </div>
                <div class="feature-card">
                    <div class="icon">美</div>
                    <h3>添付ファイルは無圧縮・無劣化</h3>
                    <p>投稿に添付した画像、動画、その他どんなファイルでも無圧縮・無劣化で、思い出が色褪せません。</p>
                </div>
                <div class="feature-card">
                    <div class="icon">投</div>
                    <h3>自由度の高い投稿デザイン</h3>
                    <p>投稿に添付した画像、動画、その他どんなファイルでも無圧縮・無劣化で、思い出が色褪せません。</p>
                </div>
            </div>
        </section>

        <footer>
            &copy; <?= date('Y') ?> TaneLog &middot; <a href="https://yamatcha.net/">プロジェクト一覧</a>
        </footer>
        <script>
            const panels = document.getElementById('panels');
            const loginPanel = document.getElementById('login-panel');
            const registerPanel = document.getElementById('register-panel');

            function show(target, other) {
                other.classList.remove('active');
                target.classList.add('active');
                panels.style.height = target.offsetHeight + 'px';
            }

            document.getElementById('to-register').addEventListener('click', function (e) {
                e.preventDefault();
                show(registerPanel, loginPanel);
            });

            document.getElementById('to-login').addEventListener('click', function (e) {
                e.preventDefault();
                show(loginPanel, registerPanel);
            });

            window.addEventListener('load', function () {
                panels.style.height = document.querySelector('.panel.active').offsetHeight + 'px';
            });

           let button = registerPanel.querySelector("button");
           let emailInput = registerPanel.querySelector("input[name='email']");

            function updateButton() {
                button.disabled = emailInput.value.trim() === "";
            }

            emailInput.addEventListener("input", updateButton);
            updateButton(); // 最初に1回実行しておく
            button.addEventListener("click", () => {
                button.innerHTML = `<div class="loading"></div>`;
                setTimeout(() => {
                    button.innerText = "再度お試しください"
                }, 10000);
            });  
        </script>
    </body>
</html>