<?php

/** @return array<string, mixed> */
function mail_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config/mail.php';
        if (!file_exists($file)) {
            $cfg = ['enabled' => false];
        } else {
            $cfg = require $file;
        }
    }
    return $cfg;
}

function mail_set_last_error(string $message): void
{
    $GLOBALS['mail_last_error'] = $message;
}

function mail_last_error(): string
{
    return (string) ($GLOBALS['mail_last_error'] ?? '');
}

function mail_config_status(): string
{
    $cfg = mail_config();
    if (empty($cfg['enabled'])) {
        return 'disabled';
    }
    if (empty($cfg['host']) || empty($cfg['username']) || empty($cfg['from_email'])) {
        return 'incomplete';
    }
    if (empty($cfg['password'])) {
        return 'no_password';
    }
    return 'ok';
}

function is_mail_configured(): bool
{
    return mail_config_status() === 'ok';
}

function send_mail(string $to, string $subject, string $body): bool
{
    mail_set_last_error('');

    $status = mail_config_status();
    if ($status === 'disabled') {
        mail_set_last_error('Mail is disabled in config/mail.php');
        return false;
    }
    if ($status === 'no_password') {
        mail_set_last_error('password_empty');
        return false;
    }
    if ($status !== 'ok') {
        mail_set_last_error('Mail config incomplete');
        return false;
    }

    try {
        return smtp_send_mail($to, $subject, $body);
    } catch (Throwable $e) {
        mail_set_last_error($e->getMessage());
        error_log('Mail send failed: ' . $e->getMessage());
        return false;
    }
}

function smtp_send_mail(string $to, string $subject, string $body): bool
{
    $cfg = mail_config();
    $host = (string) $cfg['host'];
    $port = (int) ($cfg['port'] ?? 587);
    $encryption = strtolower((string) ($cfg['encryption'] ?? 'tls'));
    $username = (string) $cfg['username'];
    $password = str_replace(' ', '', (string) $cfg['password']);
    $fromEmail = (string) $cfg['from_email'];
    $fromName = app_mail_from_name();

    $remoteHost = $encryption === 'ssl' ? 'ssl://' . $host : $host;
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);

    $socket = @stream_socket_client(
        $remoteHost . ':' . $port,
        $errno,
        $errstr,
        30,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if (!$socket) {
        throw new RuntimeException("无法连接 SMTP（{$host}:{$port}）：{$errstr} ({$errno})");
    }

    stream_set_timeout($socket, 30);

    smtp_expect($socket, [220]);
    smtp_cmd($socket, 'EHLO ' . gethostname());
    smtp_expect($socket, [250]);

    if ($encryption === 'tls') {
        smtp_cmd($socket, 'STARTTLS');
        smtp_expect($socket, [220]);
        $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        }
        if (!stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
            throw new RuntimeException('STARTTLS 失败，可尝试将 encryption 改为 ssl、port 改为 465');
        }
        smtp_cmd($socket, 'EHLO ' . gethostname());
        smtp_expect($socket, [250]);
    }

    smtp_cmd($socket, 'AUTH LOGIN');
    smtp_expect($socket, [334]);
    smtp_cmd($socket, base64_encode($username));
    smtp_expect($socket, [334]);
    smtp_cmd($socket, base64_encode($password));
    smtp_expect($socket, [235]);

    $fromHeader = $fromName !== ''
        ? '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>'
        : $fromEmail;

    smtp_cmd($socket, 'MAIL FROM:<' . $fromEmail . '>');
    smtp_expect($socket, [250]);
    smtp_cmd($socket, 'RCPT TO:<' . $to . '>');
    smtp_expect($socket, [250, 251]);
    smtp_cmd($socket, 'DATA');
    smtp_expect($socket, [354]);

    $subjectEncoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $bodyEncoded = chunk_split(base64_encode($body), 76, "\r\n");
    $headers = [
        'Date: ' . date('r'),
        'From: ' . $fromHeader,
        'To: <' . $to . '>',
        'Subject: ' . $subjectEncoded,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $bodyEncoded . "\r\n.";
    fwrite($socket, $message . "\r\n");
    smtp_expect($socket, [250]);

    smtp_cmd($socket, 'QUIT');
    fclose($socket);

    return true;
}

/** @param resource $socket */
function smtp_cmd($socket, string $cmd): void
{
    fwrite($socket, $cmd . "\r\n");
}

/** @param resource $socket */
/** @param int[] $codes */
function smtp_expect($socket, array $codes): void
{
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $codes, true)) {
        throw new RuntimeException(trim($response));
    }
}
