<?php
require_once __DIR__.'/logincheck.php';
require_once __DIR__.'/../db.php';
require_once __DIR__.'/notify_function.php';
require_once __DIR__.'/../vendor/autoload.php';
function deleteTagsForNotify(string $html): string
{
    static $purifier = null;

    if ($purifier === null) {
        // キャッシュ保存先（公開ディレクトリの外が理想です）
        $cacheDir = 'C:/tanelog_files/cache/htmlpurifier';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0775, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');

        // 許可するタグと属性（これ以外はすべて除去されます）
        $config->set('HTML.Allowed', '');

        // style内で許可するCSSプロパティ
        $config->set('CSS.AllowedProperties', '');

        // 中身が空のタグを除去（<p></p> など）
        $config->set('AutoFormat.RemoveEmpty', true);

        $config->set('Cache.SerializerPath', $cacheDir);

        $purifier = new HTMLPurifier($config);
    }

    return $purifier->purify($html);
}

if(isset($_POST['content_id'])){
    $stmt = $pdo->prepare("SELECT id, user_id, content FROM posts WHERE content_id = ?");
    $stmt->execute([$_POST['content_id']]);
    $post = $stmt->fetch();
    
    if(isset($post)){
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post['id'], $_SESSION['user_id']]);
        $existlikes = $stmt->fetchColumn();

        if($existlikes == 0){            
            try{
                //いいねしてなかったら登録
                $stmt = $pdo->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'],$post['id']]);
                $status = "liked";
                $notify_content = deleteTagsForNotify($post['content']);
                $content_preview = mb_strlen($notify_content) > 30
                                    ? mb_substr($notify_content, 0, 30) . '…'
                                    : $notify_content;
                $url = '/detail.php?contentid='.$_POST['content_id'];
                sendPushNotification(
                    $pdo,
                    [$post['user_id']],
                    'TaneLog',
                    $_SESSION['nickname'].'さんがあなたの投稿にいいねしました：'.$content_preview,
                    $url);

            }catch(PDOException $e){
                error_log('Push notification failed:'.$e->getMessage());
                $status = "not";
            }

        }else{
            //いいね済みだったら消す
            $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$_SESSION['user_id'], $post['id']]);
            $status = "not";
        }

        //いいね数数えます
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
        $stmt->execute([$post['id']]);
        $likes_count = $stmt->fetchColumn();
        header("Content-Type: application/json");
        echo json_encode(["status" => $status, "count" => $likes_count]);
    }
}

?>