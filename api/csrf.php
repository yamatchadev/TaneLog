<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}
function makeCSRF(bool $update){
    if(isset($_SESSION['csrf']) && $update === false){
        $csrf = $_SESSION['csrf'];
    }else{
        $csrf = bin2hex(random_bytes(16));
        $_SESSION['csrf'] = $csrf;        
    }
    return $csrf;
}
function checkCSRF(string $csrf){
    if(hash_equals($_SESSION['csrf'],$csrf)){
        return true;
    }
    return false;
}
?>