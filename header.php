<?php
require_once 'C:/xampp/htdocs/tanelog/db.php';
require_once 'C:/xampp/htdocs/tanelog/api/header_logincheck.php';
$stmt = $pdo->prepare("SELECT created_at, header_title, id FROM articles ORDER BY created_at DESC LIMIT 1");
$stmt->execute();
$news = $stmt->fetch();
$recentnewsdate = mb_substr($news['created_at'], 0, 10);
$recentnews = $news['header_title'];
$recentnewsurl = "https://".$_SERVER['HTTP_HOST']."/article/content/".$news['id'].".php";

?>
<link rel="stylesheet" href="https://tanelog.app/css/style.css">
<style>
            .header-actions {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            /* サイドメニュー */
            .side-menu {
                position: fixed;
                top: 0;
                right: -300px;
                width: 260px;
                height: 100%;
                background-color: #2d3748;
                transition: right 0.3s ease;
                z-index: 99;
                box-shadow: -4px 0 10px rgba(0,0,0,0.1);
            }
            .side-menu.active {
                right: 0;
            }

            /* メニュー内の閉じるボタンエリア */
            .menu-close-wrapper {
                display: flex;
                justify-content: flex-end;
                padding: 15px 20px;
            }
            .close-btn {
                background: none;
                border: none;
                color: #a0aec0;
                font-size: 28px;
                cursor: pointer;
                line-height: 1;
                padding: 0;
            }
            .close-btn:hover {
                color: #fff;
            }

            .side-menu ul {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            .side-menu ul li a {
                display: block;
                padding: 16px 24px;
                color: #e2e8f0;
                text-decoration: none;
                font-size: 16px;
                border-bottom: 1px solid #4a5568;
                transition: background 0.2s;
            }
            .side-menu ul li a:hover {
                background-color: #4a5568;
                color: #fff;
            }
            .side-menu ul li.danger a {
                color: #feb2b2;
            }
            .side-menu ul li.danger a:hover {
                background-color: #9b2c2c;
                color: #fff;
            }
                        .menu-btn {
                width: 30px;
                height: 24px;
                background: none;
                border: none;
                cursor: pointer;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                padding: 0;
            }
            .menu-btn span {
                display: block;
                width: 100%;
                height: 3px;
                background-color: var(--text-color);
                border-radius: 2px;
                transition: background-color 0.3s;
            }

.btn-gradient-3d-orange {
    white-space: nowrap;
  display: inline-block;
  padding: 0.5em 1em;
  text-decoration: none;
  border-radius: 4px;
  color: #ffffff;
  background-image: linear-gradient(45deg, #FFC107 0%, #ff8b5f 100%);
  box-shadow: 0px 2px 2px rgba(0, 0, 0, 0.29);
  border-bottom: solid 3px #c58668;
}

.btn-gradient-3d-orange:active {
  transform: translateY(4px);
  box-shadow: 0px 0px 1px rgba(0, 0, 0, 0.2);
  border-bottom: none;
}
.btn-flat-border {
    white-space: nowrap;
  display: inline-block;
  padding: 0.5em 1em;
  text-decoration: none;
  color: #67c5ff;
  border: solid 2px #67c5ff;
  border-radius: 3px;
  transition: .4s;
}

.btn-flat-border:hover,
.btn-flat-border:focus-visible {
  background: #67c5ff;
  color: white;
}
@media (max-width: 480px) {
  .register-btn {
    display: none;
  }
}
</style>
<script src="https://tanelog.app/js/sidemenu.js"></script>
        <header>
            <div id="header-top">
                <h1><?= $recentnewsdate; ?> <?= $recentnews; ?><a href="<?= $recentnewsurl ?>">詳細</a></h1>
            </div>

            <div class="header-main-row">
                <div>
                    <a href="https://tanelog.app/"><img src="https://tanelog.app/img/tanelog.png" alt="TaneLog" id="headerLogo"></a>
                </div>
                <div class="header-actions">
                    <?php if($_SESSION['login'] === 0):?>
                        <a href="https://tanelog.app/index.php" class="btn-flat-border">ログイン</a>
                        <a href="https://tanelog.app/send_email.php" class="btn-gradient-3d-orange register-btn">新規登録</a>
                    <?php endif;?>
                    <button class="theme-toggle-btn" id="themeToggleBtn" aria-label="テーマ切り替え">🌙</button>
                    
                    <button class="menu-btn" id="menuBtn">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>
            </div>
        </header>

<nav class="side-menu" id="sideMenu">
    <div class="menu-close-wrapper">
        <button class="close-btn" id="closeBtn">&times;</button>
    </div>
    <ul>
        <li>
            <a href="<?= "https://".$_SERVER['HTTP_HOST']; ?>/article/">
                <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span>開発者記事</span>
            </a>
        </li>
        <?php if($_SESSION['login']):?>
            <li>
                <a href="<?= "https://".$_SERVER['HTTP_HOST']; ?>/mypage.php">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                    <span>マイページ</span>
                </a>
            </li>
            <li>
                <a href="<?= "https://".$_SERVER['HTTP_HOST']; ?>/dm/">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path xmlns="http://www.w3.org/2000/svg" d="M22 2L2 8.66667L11.5833 12.4167M22 2L15.3333 22L11.5833 12.4167M22 2L11.5833 12.4167"/></path>
                    </svg>
                    <span>ダイレクトメッセージ</span>
                </a>
            </li>
            <li>
                <a href="<?= "https://".$_SERVER['HTTP_HOST']; ?>/admin.php">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2 4 6v6c0 5.25 3.5 9.74 8 11 4.5-1.26 8-5.75 8-11V6z"/>
                    </svg>
                    <span>管理者ページ</span>
                </a>
            </li>
        <?php endif;?>
        <li>
            <a href="https://github.com/yamatchadev/TaneLog/">
                <svg class="menu-icon" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 .5C5.73.5.5 5.73.5 12c0 5.08 3.29 9.39 7.86 10.91.57.1.78-.25.78-.55 0-.27-.01-1.16-.02-2.11-3.2.7-3.88-1.36-3.88-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.15.08 1.76 1.18 1.76 1.18 1.02 1.75 2.68 1.25 3.34.95.1-.74.4-1.25.72-1.54-2.55-.29-5.24-1.28-5.24-5.7 0-1.26.45-2.29 1.18-3.09-.12-.29-.51-1.46.11-3.05 0 0 .96-.31 3.15 1.18a10.9 10.9 0 0 1 5.73 0c2.19-1.49 3.15-1.18 3.15-1.18.63 1.59.24 2.76.12 3.05.73.8 1.18 1.83 1.18 3.09 0 4.43-2.7 5.4-5.27 5.69.42.36.78 1.07.78 2.15 0 1.55-.01 2.8-.01 3.18 0 .3.21.66.79.55A10.52 10.52 0 0 0 23.5 12C23.5 5.73 18.27.5 12 .5z"/>
                </svg>
                <span>GitHub</span>
            </a>
        </li>
        <?php if($_SESSION['login']):?>
        <li>
            <a href="<?= "https://".$_SERVER['HTTP_HOST']; ?>/logout.php">
                <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>ログアウト</span>
            </a>
        </li>
        <?php else: ?>
            <li>
                <a href="<?= "https://".$_SERVER['HTTP_HOST']; ?>/index.php">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>ログイン・新規登録</span>
                </a>
            </li>
        <?php endif;?>
    </ul>
</nav>