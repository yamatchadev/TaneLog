<?php
require_once 'db.php';
header('Content-Type: application/xml; charset=UTF-8');
$base = 'https://tanelog.app';
$stmt = $pdo->query("SELECT id, created_at FROM articles");
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

echo '<url><loc>'.$base.'/</loc></url>';
echo '<url><loc>'.$base.'/article/</loc></url>';
foreach ($articles as $a) {
    $url = $base.'/article/content/'.$a['id'].'.php';
    $lastmod = date('Y-m-d', strtotime($a['created_at']));
    echo '<url><loc>'.$url.'</loc><lastmod>'.$lastmod.'</lastmod></url>';

}
echo '</urlset>';