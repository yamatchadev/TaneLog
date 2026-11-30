<html>
    <head>
        <link rel="stylesheet" href="css/style.css">
        <script src="js/sidemenu.js"></script>
        <link rel="stylesheet" href="css/style-light.css">
        <title>404 Not Found</title>
        <style>
                    /* エラー表示用のカードスタイル */
        .error-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 30px 25px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
            text-align: center;
        }
                /* 警告・注意を促すアイコン風デザイン */
        .error-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: #e53e3e; /* 警告色の赤 */
        }

        .error-card h1 {
            font-size: 20px;
            font-weight: bold;
            color: var(--text-color);
            margin: 0 0 20px 0;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }

        .error-card p {
            font-size: 15px;
            line-height: 1.8;
            color: var(--text-color);
            text-align: left; /* 文章は左寄りの方が読みやすいため */
            margin: 0 0 25px 0;
        }

        </style>
    </head>
    <body>
        <?php require_once 'header.php';?>
        <main class="container">
            <div class="error-card">
                <div class="error-icon">⚠️</div>
                <p>指定されたページが存在しません。</p>

            </div>
        </main>
    </body>
</html>