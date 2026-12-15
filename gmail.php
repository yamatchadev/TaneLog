<?php

require 'vendor/autoload.php';

function sendGmail(string $to, string $subject, string $body, bool $isHtml = false): void
{
    require_once 'C:/yamatcha_env/secret.php';
    $client = new Google\Client();
    $client->setClientId($clientid);
    $client->setClientSecret($clientsecret);

    // 保存済みトークンを読み込む
    $tokenData = json_decode(file_get_contents('C:/yamatcha_env/token_gmail.json'), true);
    $client->setAccessToken($tokenData);

    // トークンが期限切れなら自動更新
    if ($client->isAccessTokenExpired()) {
        $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
        file_put_contents('C:/yamatcha_env/token_gmail.json', json_encode($client->getAccessToken()));
    }

    $service = new Google\Service\Gmail($client);

    // RFC 2822 形式のメールを作成
    $contentType = $isHtml ? 'text/html' : 'text/plain';
    $message  = "To: {$to}\r\n";
    $message .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $message .= "MIME-Version: 1.0\r\n";
    $message .= "Content-Type: {$contentType}; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n";
    $message .= "\r\n";
    $message .= chunk_split(base64_encode($body));

    // Gmail API 用にエンコード（URL-safe Base64）
    $encodedMessage = rtrim(strtr(base64_encode($message), '+/', '-_'), '=');

    $gmailMessage = new Google\Service\Gmail\Message();
    $gmailMessage->setRaw($encodedMessage);

    $service->users_messages->send('me', $gmailMessage);
    $mailresult = "true";
}

function sendMail(string $to, string $subject, string $body, bool $isHtml = false): bool{
    require_once 'C:/yamatcha_env/secret.php';
    
    try{
        $resend = Resend::client(RESEND_API_KEY);
        $result = $resend->emails->send([
            'from' => 'TaneLog <noreply@tanelog.app>',
            'to' => [$to],
            'subject' => $subject,
            $isHtml ? 'html' : 'text' => $body,
        ]);
        if(isset($result->id)){
            return true;
        }else{
            return false;
        }
    }catch(\Throwable $e) {
        error_log($e->getMessage());
        return false;
    }
}