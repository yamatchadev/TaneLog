<?php
require_once '../../db.php';
require_once '../../api/newscheck.php';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>動画が全部読み込まれるまで再生できない問題を直す | TaneLog</title>

  <link rel="stylesheet" id="theme-link" href="../../css/style-light.css">
  <link rel="stylesheet" href="../css/article.css">

  <style>
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background-color: var(--bg-color);
      color: var(--text-color);
    }
    header {
      display: flex;
      flex-direction: column;
      gap: 8px;
      justify-content: space-between;
      align-items: center;
      padding: 12px 20px;
      background-color: var(--card-bg);
      border-bottom: 1px solid var(--border-color);
      position: sticky;
      top: 0;
      z-index: 50;
      transition: background-color 0.3s, border-color 0.3s;
    }
    .header-main-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      width: 100%;
    }
    header img { margin-top: 5px; height: 45px; }
    .header-actions { display: flex; align-items: center; gap: 15px; }
    .theme-toggle-btn {
      background: none; border: none; font-size: 20px;
      cursor: pointer; padding: 4px; line-height: 1; user-select: none;
    }
    .theme-toggle-btn:hover { background: none; transform: scale(1.1); }
    .menu-btn {
      width: 30px; height: 24px; background: none; border: none;
      cursor: pointer; display: flex; flex-direction: column;
      justify-content: space-between; padding: 0;
    }
    .menu-btn span {
      display: block; width: 100%; height: 3px;
      background-color: var(--text-color); border-radius: 2px;
      transition: background-color 0.3s;
    }
    .side-menu {
      position: fixed; top: 0; right: -300px; width: 260px; height: 100%;
      background-color: #2d3748; transition: right 0.3s ease;
      z-index: 99; box-shadow: -4px 0 10px rgba(0,0,0,0.1);
    }
    .side-menu.active { right: 0; }
    .menu-close-wrapper { display: flex; justify-content: flex-end; padding: 15px 20px; }
    .close-btn {
      background: none; border: none; color: #a0aec0;
      font-size: 28px; cursor: pointer; line-height: 1; padding: 0;
    }
    .close-btn:hover { color: #fff; }
    .side-menu ul { list-style: none; padding: 0; margin: 0; }
    .side-menu ul li a {
      display: block; padding: 16px 24px; color: #e2e8f0;
      text-decoration: none; font-size: 16px;
      border-bottom: 1px solid #4a5568; transition: background 0.2s;
    }
    .side-menu ul li a:hover { background-color: #4a5568; color: #fff; }
    .side-menu ul li.danger a { color: #feb2b2; }
    .side-menu ul li.danger a:hover { background-color: #9b2c2c; color: #fff; }
    header h1 {
      font-weight: normal; margin: 0; padding: 0;
      font-size: 0.8rem; letter-spacing: 0.1em;
    }
    @media screen and (max-width:700px) {
      header h1 { font-size: 0.7em; }
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-8px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* ── 記事内の補足スタイル ── */
    .callout {
      background: var(--bg-color);
      border-left: 4px solid var(--primary-color);
      border-radius: 0 8px 8px 0;
      padding: 14px 18px;
      margin: 20px 0;
      font-size: 14px;
      line-height: 1.7;
    }
    .callout strong { color: var(--primary-color); }
    .flow-diagram {
      background: var(--bg-color);
      border: 1px solid var(--border-color);
      border-radius: 8px;
      padding: 20px;
      margin: 20px 0;
      font-family: monospace;
      font-size: 13px;
      line-height: 2;
      overflow-x: auto;
      white-space: pre;
    }
    table.summary {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
      font-size: 14px;
    }
    table.summary th, table.summary td {
      border: 1px solid var(--border-color);
      padding: 10px 14px;
      text-align: left;
    }
    table.summary th {
      background: var(--bg-color);
      color: var(--primary-color);
      font-weight: bold;
    }
  </style>
</head>
<body>

  <?php require '../../header.php'; ?>

  <main class="article-layout">

    <div class="article-thumbnail">
      <img src="../thumbnail/<?= basename(__FILE__, '.php') ?>.png" alt="記事サムネイル">
    </div>

    <div class="article-meta">
      <span class="article-category">実装解説</span>
      <span class="article-tags">
        <span class="tag">PHP</span>
        <span class="tag">HTTP Range</span>
        <span class="tag">Cloudflare R2</span>
        <span class="tag">動画配信</span>
      </span>
    </div>

    <h1 class="article-title">動画が全部読み込まれるまで再生できない問題を直す — Range Request対応とCloudflare R2への移行</h1>
    <p class="article-date">2026年11月29日</p>

    <hr class="article-divider">

    <div class="article-body">

      <h2>背景：再生ボタンを押しても、全部読み込むまで始まらない</h2>
      <p>TaneLogに添付した動画を再生しようとすると、再生ボタンを押したあと、動画を最後まで読み込むまで再生が始まりませんでした。原因を調べると、問題は2つありました。</p>
      <ul>
        <li>配信を担当する<code>serve_file.php</code>が<strong>Range Requestに対応しておらず</strong>、ファイルを丸ごと返していた</li>
        <li>配信元が自宅サーバーで、<strong>回線の上り速度が遅かった</strong></li>
      </ul>
      <p>この記事では、前者を<code>Range</code>ヘッダーの実装で、後者を<strong>Cloudflare R2</strong>への移行で解決した流れをまとめます。</p>

      <div class="callout">
        <strong>原因の切り分け方</strong><br>
        ブラウザの開発者ツール（F12）のNetworkタブで、動画のリクエストのステータスを見ます。<code>200</code>でファイル全体をダウンロードしていれば、サーバーがRangeに対応していません。<code>206</code>なら対応しています。
      </div>

      <h2>Range Requestとは</h2>
      <p>動画プレーヤーは、動画を先頭から少しずつ、必要な範囲だけ取得しながら再生します。そのために使うのがHTTPの<code>Range</code>ヘッダーです。</p>

      <div class="flow-diagram">ブラウザ                              サーバー
─────────────────────────────────────────────────
GET /api/serve_file.php?id=5
Range: bytes=0-               ──▶  「先頭から欲しい」

                              ◀──  206 Partial Content
                                   Accept-Ranges: bytes
                                   Content-Range: bytes 0-1048575/52428800
                                   Content-Length: 1048576
                                   （本体は先頭1MBだけ）</div>

      <p><code>Content-Range</code>の読み方は、「全体52428800バイトのうち、0〜1048575バイト目を送る」です。シークバーを動かしたときも、ブラウザは<code>Range: bytes=開始位置-</code>で途中からだけ取りにいけます。</p>
      <p>サーバーがRangeを無視して<code>200</code>で全体を返すと、ブラウザは最後まで待つしかありません。これが今回の症状の正体でした。</p>

      <h2>全体の構成</h2>
      <p>最終的な構成は次のとおりです。ログイン確認だけは今までどおり自分のサーバーで行い、動画の本体はR2から直接配信します。</p>

      <div class="flow-diagram">ブラウザ                serve_file.php                 Cloudflare R2
──────────────────────────────────────────────────────────────────
GET ?id=5         ──▶   ログイン確認
                        attachments から行を取得
                        storage = 'r2' ?
                  ◀──   302 Location: 署名付きURL

GET 署名付きURL
Range: bytes=0-   ───────────────────────────────▶   Rangeを処理
                  ◀───────────────────────────────   206 Partial Content</div>

      <p><code>storage</code>が<code>'local'</code>のファイルは、<code>serve_file.php</code>自身がRangeを処理して返します。</p>

      <h2>登場するファイル</h2>
      <table class="summary">
        <tr>
          <th>ファイル</th>
          <th>役割</th>
        </tr>
        <tr>
          <td><code>api/serve_file.php</code></td>
          <td>添付の配信。ログイン確認後、R2なら署名付きURLへリダイレクト、ローカルならRange対応で自分で返す</td>
        </tr>
        <tr>
          <td><code>download.php</code></td>
          <td>ダウンロード用。R2なら元のファイル名を指定した署名付きURLへリダイレクト</td>
        </tr>
        <tr>
          <td><code>r2_client.php</code> / <code>r2_config.php</code></td>
          <td>R2クライアントの作成と、認証情報の保管（<code>r2_config.php</code>は<code>.gitignore</code>へ）</td>
        </tr>
        <tr>
          <td><code>migrate_to_r2.php</code></td>
          <td>ローカルのファイルをR2へ移す。コマンドライン専用で、5分ごとに自動実行</td>
        </tr>
        <tr>
          <td><code>upload_chunk.php</code></td>
          <td>変更なし。アップロード直後の保存先はローカル（<code>storage = 'local'</code>）</td>
        </tr>
        <tr>
          <td><code>attachments</code>テーブル</td>
          <td><code>storage</code>列を追加（<code>'local'</code> / <code>'r2'</code> / <code>'missing'</code>）</td>
        </tr>
      </table>

      <h2>1. serve_file.php — Range Requestに対応する</h2>

      <h3>問題のコード</h3>
      <pre><code>header('Content-Type: ' . $att['mime_type']);
readfile($path);</code></pre>
      <p><code>readfile()</code>はファイルを丸ごと出力します。<code>Range</code>ヘッダーは見ておらず、常に<code>200</code>で全体を返していました。<code>Accept-Ranges</code>も<code>Content-Length</code>も付けていないので、ブラウザは「途中から取れるのか」すら分かりません。</p>

      <h3>Rangeヘッダーを数字にする</h3>
      <p>Rangeヘッダーは<code>$_SERVER['HTTP_RANGE']</code>に入っています。形は3種類あります。ファイルが1000バイトのときの読み替えは次のとおりです。</p>
      <table class="summary">
        <tr>
          <th>ヘッダー</th>
          <th>意味</th>
          <th>送る範囲</th>
        </tr>
        <tr>
          <td><code>bytes=0-499</code></td>
          <td>0〜499バイト目</td>
          <td>0〜499</td>
        </tr>
        <tr>
          <td><code>bytes=500-</code></td>
          <td>500バイト目から最後まで</td>
          <td>500〜999</td>
        </tr>
        <tr>
          <td><code>bytes=-200</code></td>
          <td>最後の200バイト</td>
          <td>800〜999</td>
        </tr>
        <tr>
          <td><code>bytes=900-5000</code></td>
          <td>終了位置がファイルの外</td>
          <td>900〜999（はみ出しは切る）</td>
        </tr>
        <tr>
          <td><code>bytes=1000-</code></td>
          <td>開始位置がファイルの外</td>
          <td>不正（416を返す）</td>
        </tr>
      </table>
      <p>この読み替えを、関数<code>parse_range</code>にまとめました。戻り値は<code>[開始, 終了]</code>で、不正なときは<code>null</code>です。</p>

      <pre><code>function parse_range(string $header, int $size): ?array
{
    // 形式チェック: bytes=数字?-数字?
    if (!preg_match('/^bytes=(\d*)-(\d*)$/', $header, $m)) {
        return null;
    }
    // 'bytes=-' のように両方空は不正
    if ($m[1] === '' &amp;&amp; $m[2] === '') {
        return null;
    }

    if ($m[1] === '') {
        // bytes=-200 → 末尾から200バイト
        $start = max(0, $size - (int)$m[2]);
        $end   = $size - 1;
    } else {
        // bytes=500-999 / bytes=500-
        $start = (int)$m[1];
        $end   = ($m[2] === '') ? $size - 1 : min((int)$m[2], $size - 1);
    }

    // 範囲として成立しない場合
    if ($start >= $size || $start > $end) {
        return null;
    }

    return [$start, $end];
}</code></pre>

      <p>書くときに気をつけた点は3つです。</p>
      <ul>
        <li><strong><code>=== ''</code>で空かどうかを見る</strong>：<code>empty()</code>だと文字列の<code>'0'</code>も空扱いになり、<code>bytes=0-499</code>が「開始位置なし」と誤判定されます</li>
        <li><strong><code>max(0, ...)</code></strong>：<code>bytes=-200</code>でファイルが100バイトしかないと、引き算の結果が負になります。下限を0にして、ファイル全体を返す扱いにします</li>
        <li><strong><code>min(..., $size - 1)</code></strong>：終了位置がファイルの外にはみ出した指定を、最後のバイトで切ります</li>
      </ul>

      <div class="callout">
        <strong>サーバーに組み込む前に、関数だけテストする</strong><br>
        <code>range_test.php</code>という別ファイルに、上の表のパターンと不正な入力を12ケース並べて、<code>PASS</code>/<code>FAIL</code>を表示させました。動画で試すと、ヘッダーと本体のどちらが悪いのか分かりにくいので、関数だけを先に固めるのが近道です。
      </div>

      <h3>206を返す</h3>
      <p>Rangeがあったときだけ、ステータスと<code>Content-Range</code>を変えます。<code>$start</code>と<code>$end</code>には先に既定値（ファイル全体）を入れておくと、Rangeがないときも同じ式で<code>Content-Length</code>を計算できます。</p>

      <pre><code>$start = 0;
$end   = $size - 1;

if (isset($_SERVER['HTTP_RANGE'])) {
    $range = parse_range($_SERVER['HTTP_RANGE'], $size);
    if ($range === null) {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
    [$start, $end] = $range;
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}
$length = $end - $start + 1;

header('Content-Type: ' . $att['mime_type']);
header('Accept-Ranges: bytes');
header('Content-Length: ' . $length);</code></pre>

      <div class="callout">
        <strong><code>Content-Length</code>は「全体」ではなく「送るバイト数」</strong><br>
        0〜499バイト目を送るなら500バイトなので、<code>終了 - 開始 + 1</code>です。引き算だけだと1バイトずれます。また<code>header()</code>は同じ名前のヘッダーを後から呼んだもので上書きするので、全体のサイズを別の場所で出していると、せっかくの値が消えます。<code>Content-Length</code>を出す場所は1か所にします。
      </div>

      <h3>範囲だけ送る</h3>
      <p><code>readfile()</code>の代わりに、<code>fopen</code>・<code>fseek</code>・<code>fread</code>で、範囲の分だけを読んで送ります。</p>

      <pre><code>while (ob_get_level()) {
    ob_end_clean();
}
set_time_limit(0);

$remaining = $length;
$fp = fopen($path, 'rb');
fseek($fp, $start);
while ($remaining > 0) {
    if (connection_aborted()) {
        break;
    }
    $chunk = fread($fp, min(1024 * 1024, $remaining));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    flush();
    $remaining -= strlen($chunk);
}
fclose($fp);</code></pre>

      <ul>
        <li><strong><code>fseek</code>は1回だけ</strong>：<code>fread</code>で読むたびに位置は自動で進むので、ループの前で開始位置に合わせれば足ります</li>
        <li><strong><code>min(1MB, 残り)</code></strong>：1回に読む量を残りバイト数で頭打ちにすると、範囲の終端でぴったり止まります</li>
        <li><strong><code>ob_end_clean()</code>はループの外</strong>：出力バッファが有効だと<code>flush()</code>しても送られません。ループの中に入れると、バッファに溜めた分が送られずに捨てられて、動画が壊れます</li>
        <li><strong>空文字や<code>false</code>で<code>break</code></strong>：ファイルが欠けていて読めないと、<code>$remaining</code>が減らず、ループが終わらなくなります</li>
        <li><strong><code>set_time_limit(0)</code></strong>：既定の30秒で処理が打ち切られると、長い動画が途中で止まります</li>
        <li><strong><code>connection_aborted()</code></strong>：シークなどでブラウザが接続を切ったら、すぐ終わらせます</li>
        <li><strong><code>session_write_close()</code></strong>：PHPのセッションはリクエストの間ロックされます。認証が済んだらすぐ解放しないと、動画の配信中に同じユーザーの他のページが開けなくなります</li>
      </ul>

      <div class="callout">
        <strong>ファイル末尾の <code>?&gt;</code> は書かない</strong><br>
        閉じタグの後ろに空白や改行が残ると、それがレスポンスの末尾に混ざります。<code>Content-Length</code>を厳密に出していると、1バイト余るだけでChromeが<code>ERR_CONTENT_LENGTH_MISMATCH</code>で動画を拒否することがあります。PHPだけのファイルは、閉じタグを書かないのが定番です。
      </div>

      <div class="callout">
        <strong>MP4のmoovが末尾にある場合</strong><br>
        スマホ撮影などのMP4は、再生に必要な情報（moov）がファイル末尾にあることがあります。Range対応のサーバーなら、ブラウザは末尾だけ先に取りにいけるので、全部を待たずに再生できます。<code>ffmpeg -i in.mp4 -c copy -movflags +faststart out.mp4</code>でmoovを先頭に移すと開始がさらに早くなりますが、今回は未実装です。
      </div>

      <p>確認は、Networkタブで動画のリクエストが<code>206</code>になり、再生ボタンですぐ始まること、シークバーを途中に動かしてもすぐ再生できることです。</p>

      <h2>2. 回線の遅さへの対策 — Cloudflare R2に移す</h2>
      <p>Range対応で「全部待つ」状態はなくなりましたが、自宅サーバーの上り回線が遅いと、動画の配信そのものが遅いままです。配信をCloudflare R2に任せることにしました。</p>

      <h3>なぜR2か</h3>
      <ul>
        <li><strong>S3互換のAPI</strong>なので、AWSの公式SDKがそのまま使える</li>
        <li>インターネットへの<strong>出力（egress）に料金がかからない</strong>。動画の配信は転送量が課金の中心になりがちなので、相性がよい</li>
        <li>無料枠（ストレージ10GBなど）があり、TaneLogの動画（約3GB）は収まる</li>
      </ul>
      <p>料金の仕組みは変更されることがあるので、利用前にCloudflareの公式ページで確認してください。また、利用額に上限は設定されないので、ダッシュボードの<strong>予算アラート</strong>を低めの金額で設定しておくと安心です。</p>

      <div class="callout">
        <strong>速くなるのは「視聴」だけ</strong><br>
        アップロードは、ブラウザ → 自宅サーバー → R2 の順に流れるので、自宅の上り回線を1回は使います。ただし動画1本につき1回だけで、何度も繰り返される視聴はR2が引き受けます。
      </div>

      <table class="summary">
        <tr>
          <th>通信</th>
          <th>移行前</th>
          <th>移行後</th>
        </tr>
        <tr>
          <td>視聴</td>
          <td>自宅回線の上りで配信</td>
          <td>R2から直接配信（速くなる）</td>
        </tr>
        <tr>
          <td>アップロード</td>
          <td>ブラウザ → 自宅サーバー</td>
          <td>ブラウザ → 自宅サーバー → R2（上りを1回だけ使う）</td>
        </tr>
      </table>

      <h3>設計：バケットは非公開のまま、署名付きURLで配る</h3>
      <p>TaneLogの添付は、ログインしている人にだけ見せたいものです。バケットを公開して、動画のURLを直接ページに埋めると、URLを知っている人は誰でも見られてしまいます。</p>
      <p>そこで、バケットは<strong>非公開</strong>のままにして、<code>serve_file.php</code>でログインを確認したうえで、<strong>有効期限つきの署名付きURL</strong>を作ってリダイレクトします。以降のやりとりはブラウザとR2が直接行い、Range（206）の処理もR2が担当します。自分で書いたRange処理は、ローカル配信用として残ります。</p>

      <h3>準備</h3>
      <ol>
        <li>R2にバケットを作る（公開設定はしない）</li>
        <li>APIトークンを作る。権限は「オブジェクトの読み取りと書き込み」にして、対象は作ったバケットだけに絞る（キーが漏れても、被害がこのバケットで済む）</li>
        <li>次の4つを控える：アカウントID、アクセスキーID、シークレットアクセスキー、バケット名（シークレットは再表示できないので、その場で保存する）</li>
        <li>プロジェクトで<code>composer require aws/aws-sdk-php</code>を実行する</li>
      </ol>

      <div class="callout">
        <strong>「トークンの値」と「アクセスキー」は別物</strong><br>
        トークンの作成完了画面には、長い「トークンの値」も表示されます。これはCloudflare自身のAPIを操作するためのもので、S3互換APIでは使いません。使うのは、アクセスキーIDとシークレットアクセスキーのペアです。
      </div>

      <h3>クライアントの作成</h3>
      <p>認証情報は<code>r2_config.php</code>に配列で<code>return</code>します。<code>db.php</code>と同じく<code>.gitignore</code>に追加して、リポジトリに入れないようにします。</p>

      <pre><code>return [
    'account_id' => 'アカウントID',
    'key'        => 'アクセスキーID',
    'secret'     => 'シークレットアクセスキー',
    'bucket'     => 'バケット名',
];</code></pre>

      <p>クライアントを作る部分は<code>r2_client.php</code>に切り出して、使う側は<code>require_once</code>で読み込みます。同じ設定を複数のファイルにコピーしないためです。</p>

      <pre><code>require_once __DIR__ . '/vendor/autoload.php';
use Aws\S3\S3Client;

$cfg = require __DIR__ . '/r2_config.php';

$s3 = new S3Client([
    'region'      => 'auto',
    'version'     => 'latest',
    'endpoint'    => "https://{$cfg['account_id']}.r2.cloudflarestorage.com",
    'credentials' => ['key' => $cfg['key'], 'secret' => $cfg['secret']],
]);</code></pre>

      <p>PHPの関数の中からは、関数の外で作った変数（<code>$s3</code>や<code>$cfg</code>）が見えません。関数の中で使うときは、<strong>引数で渡す</strong>ようにします。</p>

      <h3>つまずき：cURL error 60</h3>
      <p>XAMPP on Windowsで最初に出会うのが、次のエラーです。</p>
      <pre><code>cURL error 60: SSL certificate OpenSSL verify result:
unable to get local issuer certificate (20)</code></pre>
      <p>PHPが「接続先を信頼してよいか」を確認するための証明書の一覧（CAバンドル）を持っていないのが原因です。R2やキーの設定の問題ではありません。次の手順で直します。</p>
      <ol>
        <li><code>php --ini</code>で、読み込まれている<code>php.ini</code>のパスを確認する</li>
        <li>curl公式サイトから<code>cacert.pem</code>をダウンロードして保存する</li>
        <li><code>php.ini</code>の<code>curl.cainfo</code>と<code>openssl.cafile</code>の行頭の<code>;</code>を外し、保存した<code>cacert.pem</code>のパスを設定する</li>
        <li>ブラウザ経由（Apache）でも使うなら、Apacheを再起動する</li>
      </ol>
      <p>コマンドライン用とApache用で、読み込まれる<code>php.ini</code>が別のファイルの場合があります。<code>php --ini</code>の結果は、コマンドライン側のものだけです。</p>

      <div class="callout">
        <strong>証明書の確認を無効にしてはいけない</strong><br>
        SDKの設定に<code>'http' => ['verify' => false]</code>を入れる方法が検索で出てきますが、使わないでください。通信の相手が本物かどうかを確認しなくなり、アクセスキーやアップロードしたファイルを、途中で盗まれる可能性が生まれます。
      </div>

      <h3>DB：保存先を1行ずつ持たせる</h3>
      <pre><code>ALTER TABLE attachments
  ADD COLUMN storage VARCHAR(10) NOT NULL DEFAULT 'local';</code></pre>
      <p>全体を一気に切り替える方式にしなかったのは、移行の途中に<strong>一部のファイルだけR2にある状態</strong>が必ず生まれるからです。1行ずつ保存先を持たせると、移行できたものから順に切り替えられ、失敗したものはローカルのまま見られます。問題が起きたら、その行の値を戻すだけで元の配信に戻せます。</p>
      <p><code>DEFAULT 'local'</code>なので、既存の行は自動で<code>'local'</code>になります。値は3つです。</p>
      <ul>
        <li><code>local</code>：ローカルにある（移行前）</li>
        <li><code>r2</code>：R2へ移行済み</li>
        <li><code>missing</code>：移行しようとしたが、ローカルにファイルがなかった行</li>
      </ul>

      <h3>serve_file.phpにR2への分岐を足す</h3>
      <pre><code>if ($att['storage'] === 'r2') {
    require_once __DIR__ . '/../r2_client.php';   // api/ の中なので1つ上

    $cmd = $s3->getCommand('GetObject', [
        'Bucket' => $cfg['bucket'],
        'Key'    => $att['stored_name'],
    ]);
    $request = $s3->createPresignedRequest($cmd, '+1 hour');
    header('Location: ' . (string) $request->getUri());
    exit;
}</code></pre>

      <ul>
        <li>分岐は、ローカルの<code>file_exists()</code>を調べるより<strong>前</strong>に置きます。R2へ移したあと、ローカルのファイルを消しても動くようにするためです</li>
        <li><code>exit</code>は必須です。忘れると、リダイレクトの後ろの処理まで実行されます</li>
        <li><code>getUri()</code>はオブジェクトを返すので、<code>(string)</code>で文字列にします</li>
        <li><code>require_once</code>のパスは、ファイルの場所に合わせます。<code>api/</code>の中なら<code>../</code>が必要で、プロジェクト直下のファイルなら要りません</li>
      </ul>

      <div class="callout">
        <strong>署名付きURLの有効期限をどう決めるか</strong><br>
        ブラウザは最初に受け取ったURLを使い続け、シークするたびに、そのURLへ新しいリクエストを送ります。期限が短すぎると、動画を一時停止したまま放置して、あとで再開したときに<code>403</code>で止まります。長すぎると、URLが漏れたときに長い間誰でも見られます。動画の長さを考えて、1時間にしました。
      </div>

      <p>確認は、Networkタブで<code>serve_file.php</code>が<code>302</code>になり、そのあとに<code>r2.cloudflarestorage.com</code>へのリクエストが<code>206</code>で続くことです。</p>

      <h3>download.php — 元のファイル名でダウンロードさせる</h3>
      <p>R2へリダイレクトするようにすると、ダウンロードしたファイルの名前の先頭に、区別用のランダムな文字列（<code>stored_name</code>）が付いたままになりました。ブラウザは、レスポンスに<code>Content-Disposition</code>がないと、URLの末尾をファイル名にするためです。</p>
      <p>署名付きURLを作るときに<code>ResponseContentDisposition</code>を渡すと、R2のレスポンスに<code>Content-Disposition</code>が付き、元の名前で保存されます。</p>

      <pre><code>$disposition = "attachment; filename*=UTF-8''"
             . rawurlencode($file['original_name']);

if ($file['storage'] === 'r2') {
    $cmd = $s3->getCommand('GetObject', [
        'Bucket'                     => $cfg['bucket'],
        'Key'                        => $file['stored_name'],
        'ResponseContentDisposition' => $disposition,
    ]);
    // createPresignedRequest → Location でリダイレクト → exit
}

// ローカル配信の側
header('Content-Disposition: ' . $disposition);</code></pre>

      <p>同じ文字列を2か所に直書きすると、片方だけ直し忘れる原因になるので、変数にまとめて両方で使います。日本語のファイル名は、<code>filename*=UTF-8''</code>と<code>rawurlencode</code>の形で渡します。</p>

      <div class="callout">
        <strong>署名付きURLを作ったあとで、URLの文字列を書き換えない</strong><br>
        署名はURLのパラメータも含めて計算されます。あとから自分でパラメータを足すと署名が合わなくなり、<code>403</code>になります。指定は必ず<code>getCommand</code>の配列に入れます。
      </div>

      <h2>3. 既存ファイルの移行と自動化 — migrate_to_r2.php</h2>
      <p>ローカルにあるファイルをR2へ移し、成功したら<code>storage</code>を<code>'r2'</code>に切り替えるスクリプトです。1ファイルごとに、次の流れで処理します。</p>

      <div class="flow-diagram">1. attachments から storage = 'local' の行を取る
2. ローカルにファイルがなければ storage = 'missing' にして次へ
3. putObject でR2へアップロードする
4. headObject でR2側のサイズを取り、ローカルと比べる
5. 一致したら storage = 'r2' に更新する
   不一致・失敗なら 'local' のまま残す（次回また試す）</div>

      <pre><code>$s3->putObject([
    'Bucket'      => $cfg['bucket'],
    'Key'         => $f['stored_name'],
    'SourceFile'  => $path,
    'ContentType' => $f['mime_type'] ?: 'application/octet-stream',
]);

$head = $s3->headObject([
    'Bucket' => $cfg['bucket'],
    'Key'    => $f['stored_name'],
]);

if ((int)$head['ContentLength'] !== filesize($path)) {
    write_log('ERROR', "id={$id} サイズ不一致");
    continue;   // 壊れたまま r2 に切り替えない
}

$upd = $pdo->prepare(
    "UPDATE attachments SET storage = 'r2'
     WHERE id = ? AND storage = 'local'"
);
$upd->execute([$id]);</code></pre>

      <ul>
        <li><code>SourceFile</code>にパスを渡すと、ファイルを丸ごとメモリに読み込まずに送れます</li>
        <li>R2側のキーは<code>stored_name</code>をそのまま使うので、DBとの対応づけが簡単です</li>
        <li>サイズが違ったときの<code>continue</code>が重要です。ここで打ち切らないと、壊れたファイルのまま<code>storage</code>が<code>'r2'</code>に切り替わります</li>
        <li><code>UPDATE</code>の条件に<code>storage = 'local'</code>を入れて、二重に更新しないようにしています</li>
      </ul>

      <h3>新規アップロードの扱い：保存はローカル、移行は5分ごとに自動で</h3>
      <p>新しくアップロードされるファイルをR2に上げる方法は2つ考えました。</p>
      <table class="summary">
        <tr>
          <th>方式</th>
          <th>内容</th>
          <th>問題点</th>
        </tr>
        <tr>
          <td>A</td>
          <td><code>upload_chunk.php</code>の最後（チャンクの結合後）でR2に上げる</td>
          <td>Apache経由のPHPは既定で30秒で打ち切られるので、大きな動画だと、結合後からDB登録までの間に止まる可能性がある。最後のリクエストだけ長く待たされる</td>
        </tr>
        <tr>
          <td>B</td>
          <td>今までどおりローカルに保存し、あとでまとめてR2へ移す</td>
          <td>移るまでの数分間は、自宅サーバーから配信される</td>
        </tr>
      </table>
      <p><strong>Bを採用しました。</strong><code>upload_chunk.php</code>をほとんど変えずに済み、<code>INSERT</code>は結合が終わってから行われるので、移行スクリプトが見るのは必ず完成したファイルだけです。失敗しても<code>storage</code>は<code>'local'</code>のままなので、次の実行で自動的にやり直しになります。<code>storage</code>列を作ったことで成り立つ設計で、何度実行しても安全です。</p>

      <h3>定期実行のための工夫</h3>
      <ul>
        <li><strong>コマンドライン限定</strong>：<code>PHP_SAPI !== 'cli'</code>のときは実行せず、ブラウザから叩かれても動かないようにします。ファイルが公開フォルダの中にあるためです</li>
        <li><strong>二重起動の防止</strong>：<code>flock($lock, LOCK_EX | LOCK_NB)</code>で、前の実行が終わらないうちに次が始まっても、同じファイルを二重にアップロードしないようにします</li>
        <li><strong>1回の実行は、件数ではなく時間で区切る</strong>：<code>LIMIT 5</code>のような件数制限だと、失敗が続く行が先頭を占領して、後ろの行がいつまでも処理されません。240秒の予算を超えたら中断し、残りは次回に回します</li>
        <li><strong>ローカルにファイルがない行は<code>'missing'</code>にする</strong>：<code>'local'</code>のままだと毎回拾われて、5分ごとに同じ警告が出続けます</li>
        <li><strong>対象が0件のときは、ログも残さずに終わる</strong>：5分ごとに空の記録が増えるのを防ぎます</li>
      </ul>

      <h3>ログの書き方</h3>
      <p>タスク スケジューラから動かすと画面がないので、<code>echo</code>だけでは何も残りません。ログが唯一の手がかりになります。</p>

      <pre><code>function write_log(string $level, string $message): void
{
    $file = LOG_DIR . 'migrate-' . date('Y-m') . '.log';
    $line = sprintf("[%s] [%-5s] %s\n", date('Y-m-d H:i:s'),
                    $level, $message);
    file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    echo $line;   // 手動実行のときは画面にも出す
}</code></pre>

      <ul>
        <li><code>FILE_APPEND</code>は末尾に追記する指定です。付け忘れると、実行のたびにログが消えます</li>
        <li><code>LOCK_EX</code>で、手動実行とスケジューラが重なったときも、行が混ざりません</li>
        <li>ログファイルは月ごとに分けます。<code>const</code>には関数の呼び出しを書けないので、ファイル名は関数の中で組み立てます</li>
        <li>保存先は公開フォルダの外にします。<code>htdocs</code>の中だと、URLを指定してブラウザから読めてしまいます</li>
        <li><code>date_default_timezone_set('Asia/Tokyo')</code>を忘れると、XAMPPの設定によっては、時刻が日本時間とずれます</li>
        <li>アクセスキーや署名付きURLはログに書きません。どのファイルの失敗か分かるように、必ずidを含めます</li>
        <li>関数名を<code>log</code>にしないでください。PHPの対数関数と衝突して、エラーになります</li>
      </ul>

      <h3>Windowsのタスク スケジューラに登録する</h3>
      <ol>
        <li>「基本タスクの作成」で毎日のタスクを作り、プロパティのトリガー編集で「タスクを繰り返す間隔」を5分、継続時間を「無期限」にする</li>
        <li>操作は「プログラムの開始」で、プログラムに<code>C:\xampp\php\php-win.exe</code>、引数にスクリプトのパス、開始フォルダにプロジェクトのフォルダを指定する</li>
        <li>「設定」タブの「タスクがすでに実行中の場合に適用される規則」を、<strong>「新しいインスタンスを開始しない」</strong>にする（<code>flock</code>と合わせた二重の安全策）</li>
      </ol>

      <div class="callout">
        <strong>5分ごとにコマンドプロンプトが一瞬出る問題</strong><br>
        <code>php.exe</code>はコンソール用のプログラムなので、ログイン中のデスクトップ上で起動するたびに、黒い画面が出ます。XAMPPには画面を出さない<code>php-win.exe</code>が入っているので、それに変えると直ります。もう1つの方法は、タスクの設定で「ユーザーがログオンしているかどうかにかかわらず実行する」を選ぶことです（Windowsのパスワードが必要です）。画面が出なくなったぶん、動いているかの確認は<strong>ログの最新行の時刻</strong>で行います。
      </div>

      <p>動作確認は、小さな添付の<code>storage</code>を<code>'local'</code>に戻してからタスクを手動で実行し、ログに成功の行が出て、<code>storage</code>が<code>'r2'</code>に戻ることを見ます。対象が0件のときは何も記録されないので、普段のログだけでは動作確認ができません。</p>

      <h2>まとめ</h2>
      <ul>
        <li>「全部読み込むまで再生できない」の原因は、サーバーがRange Requestに対応していないことだった。Networkタブで<code>200</code>か<code>206</code>かを見れば切り分けられる</li>
        <li>Rangeは<code>$_SERVER['HTTP_RANGE']</code>を読み、<code>206</code>・<code>Content-Range</code>・<code>Content-Length</code>（送るバイト数）を返し、<code>fseek</code>と<code>fread</code>で範囲だけ送る</li>
        <li>配信の遅さは、R2への移行で解決した。バケットは非公開のままにして、ログイン確認後に署名付きURLへリダイレクトする</li>
        <li>保存先を<code>storage</code>列で1行ずつ持たせると、段階的な移行と、いつでも元に戻せる運用ができる</li>
        <li>新規アップロードは変更せず、5分ごとの移行スクリプトで追従させる。サイズ確認、<code>flock</code>、時間で区切る処理、ログで、放置しても安全にする</li>
        <li>ダウンロード時の元のファイル名は、署名付きURLの<code>ResponseContentDisposition</code>で指定する</li>
      </ul>

      <h2>今後の課題</h2>
      <ul>
        <li><strong>投稿削除時のファイル削除</strong>：今の削除は<code>deleted = 1</code>を立てる論理削除なので、R2とローカルのファイルが残る。復元機能を作るかどうかと、削除がGETのリンクになっている問題（CSRF）もあわせて検討する</li>
        <li><strong>ローカルのファイルを消すタイミング</strong>：数日から1〜2週間運用して問題がなければ、<code>storage = 'r2'</code>の行だけを対象に消す。R2が唯一のコピーになるので、バックアップも考える</li>
        <li><strong>faststart</strong>：アップロード時にmoovを先頭へ移して、再生開始をさらに早くする</li>
        <li><strong>ブラウザからR2への直接アップロード</strong>：自宅の上りを使わずに済むが、署名付きURLとマルチパートアップロードの実装が必要になる</li>
      </ul>

    </div>

    <hr class="article-divider">
    <a class="back-link" href="../">← 記事一覧に戻る</a>

  </main>

  <footer class="site-footer">
    <p>&copy; 2025 TaneLog</p>
  </footer>

  <script>
    const menuBtn        = document.getElementById('menuBtn');
    const closeBtn       = document.getElementById('closeBtn');
    const sideMenu       = document.getElementById('sideMenu');
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const headerLogo     = document.getElementById('headerLogo');
    const themeLink      = document.getElementById('theme-link');

    function updateToggleBtnIcon(theme) {
      themeToggleBtn.textContent = theme === 'dark' ? '☀️' : '🌙';
    }

    const currentTheme = localStorage.getItem('theme') || 'light';
    updateToggleBtnIcon(currentTheme);
    if (headerLogo) headerLogo.src = currentTheme === 'dark' ? '../../img/logo_dark.png' : '../../img/tanelog.png';
    if (themeLink)  themeLink.href  = currentTheme === 'dark' ? '../../css/style-dark.css' : '../../css/style-light.css';

    themeToggleBtn.addEventListener('click', () => {
      const isDark   = themeLink.href.includes('style-dark.css');
      const newTheme = isDark ? 'light' : 'dark';
      themeLink.href  = newTheme === 'dark' ? '../../css/style-dark.css' : '../../css/style-light.css';
      updateToggleBtnIcon(newTheme);
      if (headerLogo) headerLogo.src = newTheme === 'dark' ? '../../img/logo_dark.png' : '../../img/tanelog.png';
      localStorage.setItem('theme', newTheme);
    });

    menuBtn.addEventListener('click',  () => sideMenu.classList.add('active'));
    closeBtn.addEventListener('click', () => sideMenu.classList.remove('active'));
  </script>

</body>
</html>