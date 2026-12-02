<?php
function enviar_correo(string $html, string $asunto): bool {
    $key = getenv('RESEND_API_KEY');
    $para = getenv('MAIL_TO');
    if (!$key || !$para) { return false; }
    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'from' => getenv('MAIL_FROM') ?: 'onboarding@resend.dev',
            'to' => [$para],
            'subject' => $asunto,
            'html' => $html,
        ]),
    ]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code >= 200 && $code < 300;
}
