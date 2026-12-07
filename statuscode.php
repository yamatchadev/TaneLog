<?php
if(isset($_GET['code'])){
    $statuscode = (int)$_GET['code'];
    http_response_code($statuscode);
    echo 'ステータスコード: '.$statuscode.'で応答しました！';
}
?>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<h1>応答させたいステータスコードを入力してね！</h1>
<form action="statuscode.php" method="get">
    <input type="text" inputmode="numeric" pattern="\d{3}" maxlength="3" placeholder="例: 123" name="code">
    <button type="submit">送信</button>
</form>

<a href="https://ja.wikipedia.org/wiki/HTTP%E3%82%B9%E3%83%86%E3%83%BC%E3%82%BF%E3%82%B9%E3%82%B3%E3%83%BC%E3%83%89" target="_blank" rel="noreferrer noopener">ステータスコード一覧</a>
<a href="timeline.php">タイムラインに戻る</a>