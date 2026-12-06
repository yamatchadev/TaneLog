<html>
    <head>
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
            text-align: center;
            margin: 0 0 25px 0;
        }

        </style>
        <script src="https://tanelog.yamatcha.net/js/theme.js"></script>
    </head>
    <body>
        <?php require_once 'C:/xampp/htdocs/TaneLog/header.php';?>
        <main class="container">
            <div class="error-card">
                <div class="error-icon">⚠️</div>
                <p>指定されたページが存在しません。
                <br>The page you accessed is not found.</p>
                <a href="https://tanelog.yamatcha.net/">タイムラインに戻る</a>
            </div>
        </main>
    </body>
</html>