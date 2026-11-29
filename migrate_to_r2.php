<?php
// ローカルの添付ファイルをR2へ移すスクリプト(コマンドライン専用)
// 手動実行:  php migrate_to_r2.php
// 自動実行:  タスク スケジューラから5分おきに実行

if (PHP_SAPI !== 'cli') {
    header('Location: timeline.php');
    exit;
}

date_default_timezone_set('Asia/Tokyo');

const LOG_DIR     = 'E:/learnphp_uploads/logs/';
const ATTACH_DIR  = 'E:/learnphp_uploads/attachments/';
const TIME_BUDGET = 240;   // 1回の実行で使う最大秒数(超えたら残りは次回)

if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

// ログは月ごとにファイルを分ける(constでは関数を呼べないので、関数の中で組み立てる)
function write_log(string $level, string $message): void
{
    $file = LOG_DIR . 'migrate-' . date('Y-m') . '.log';
    $line = sprintf("[%s] [%-5s] %s\n", date('Y-m-d H:i:s'), $level, $message);
    file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    echo $line;   // 手動実行のときは画面にも出る
}

// 同時に2つ動かさない
$lock = fopen(LOG_DIR . 'migrate.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    write_log('INFO', '別の実行が動いているため終了します');
    exit;
}

$started = microtime(true);
$ok = 0;      // 成功
$ng = 0;      // 失敗(次回また試す)
$skip = 0;    // ローカルにファイルがなかった

try {
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/r2_client.php';   // $s3 と $cfg を作るファイル

    $files = $pdo->query(
        "SELECT * FROM attachments WHERE storage = 'local' ORDER BY id"
    )->fetchAll();

    // やることがなければ、ログも残さず静かに終わる(5分おきに空の記録が増えるのを防ぐ)
    if (!$files) {
        exit;
    }

    write_log('INFO', '開始: 対象 ' . count($files) . ' 件');

    foreach ($files as $f) {
        if (microtime(true) - $started > TIME_BUDGET) {
            write_log('INFO', '時間切れのため中断します(残りは次回)');
            break;
        }

        $id   = $f['id'];
        $path = ATTACH_DIR . basename($f['stored_name']);

        // ローカルにファイルがない行は、毎回拾い直さないよう印を付ける
        if (!is_file($path)) {
            $mark = $pdo->prepare(
                "UPDATE attachments SET storage = 'missing' WHERE id = ? AND storage = 'local'"
            );
            $mark->execute([$id]);
            write_log('WARN', "id={$id} ローカルにファイルがありません ({$path}) → storage=missing に変更");
            $skip++;
            continue;
        }

        try {
            $t    = microtime(true);
            $size = filesize($path);
            write_log('INFO', "id={$id} 開始 {$f['stored_name']} ({$size} bytes)");

            $s3->putObject([
                'Bucket'      => $cfg['bucket'],
                'Key'         => $f['stored_name'],
                'SourceFile'  => $path,
                'ContentType' => $f['mime_type'] ?: 'application/octet-stream',
            ]);

            // R2側のサイズがローカルと同じか確認してから、DBを切り替える
            $head   = $s3->headObject([
                'Bucket' => $cfg['bucket'],
                'Key'    => $f['stored_name'],
            ]);
            $remote = (int)$head['ContentLength'];

            if ($remote !== $size) {
                write_log('ERROR', "id={$id} サイズ不一致 local={$size} r2={$remote}");
                $ng++;
                continue;
            }

            $upd = $pdo->prepare(
                "UPDATE attachments SET storage = 'r2' WHERE id = ? AND storage = 'local'"
            );
            $upd->execute([$id]);

            write_log('INFO', sprintf('id=%d 成功 (%.1f秒)', $id, microtime(true) - $t));
            $ok++;
        } catch (\Throwable $e) {
            write_log('ERROR', "id={$id} 失敗: " . $e->getMessage());
            $ng++;
        }
    }

    write_log('INFO', sprintf(
        '終了: 成功%d 失敗%d スキップ%d (%.1f秒)',
        $ok, $ng, $skip, microtime(true) - $started
    ));
} catch (\Throwable $e) {
    write_log('ERROR', '予期しないエラー: ' . $e->getMessage());
    exit(1);
}