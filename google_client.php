<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}
require_once 'C:/yamatcha_env/google_login_secret.php';
require_once 'vendor/autoload.php';
function connectgoogle(){
    try{

        $client = new Google\Client();
        $client->setClientId(CLIENT_ID);
        $client->setClientSecret(CLIENT_SECRET);
        $client->setRedirectUri('https://tanelog.app/google_callback.php');
        $client->setScopes(['openid','email','profile']);
        
        return $client;
    }catch(\Throwable $e){
        error_log($e->getMessage());
        return false;
    }
}
