<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}
require_once 'google_client.php';
$client = connectgoogle();
$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;
$client->setState($state);
$url = $client->createAuthUrl();

header('Location: '.$url);
exit;
?>
