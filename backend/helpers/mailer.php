<?php
/**
 * Minimal mail helper for OTP delivery.
 * Supports:
 * - SMTP AUTH LOGIN (recommended for Gmail App Password)
 * - PHP mail() fallback
 */

function getMailSetting($name, $default = null) {
    if (defined($name)) {
        $constantValue = constant($name);
        if ($constantValue !== null && $constantValue !== '') {
            return $constantValue;
        }
    }
    $value = getenv($name);
    return ($value !== false && $value !== '') ? $value : $default;
}

function isTruthy($value) {
    if (is_bool($value)) {
        return $value;
    }
    $v = strtolower(trim((string)$value));
    return in_array($v, ['1', 'true', 'yes', 'on'], true);
}

function smtpReadResponse($socket) {
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $response .= $line;
        // RFC: last line starts with code + space.
        if (preg_match('/^\d{3}\s/', $line)) {
            break;
        }
    }
    return $response;
}

function smtpExpect($response, array $expectedCodes) {
    if (!preg_match('/^(\d{3})/m', (string)$response, $m)) {
        return [false, 'SMTP invalid response: ' . trim((string)$response)];
    }
    $code = (int)$m[1];
    if (!in_array($code, $expectedCodes, true)) {
        return [false, 'SMTP unexpected code ' . $code . ': ' . trim((string)$response)];
    }
    return [true, null];
}

function smtpCommand($socket, $command, array $expectedCodes) {
    if ($command !== null) {
        fwrite($socket, $command . "\r\n");
    }
    $response = smtpReadResponse($socket);
    [$ok, $error] = smtpExpect($response, $expectedCodes);
    return [$ok, $error, $response];
}

function sendEmailViaSmtp($to, $subject, $htmlBody) {
    $host = (string)getMailSetting('SMTP_HOST', 'smtp.gmail.com');
    $port = (int)getMailSetting('SMTP_PORT', 465);
    $secure = strtolower((string)getMailSetting('SMTP_SECURE', 'ssl')); // ssl|tls|none
    $username = (string)getMailSetting('SMTP_USERNAME', '');
    $password = (string)getMailSetting('SMTP_PASSWORD', '');
    $password = str_replace(' ', '', $password);
    $timeout = (int)getMailSetting('SMTP_TIMEOUT', 20);

    if ($username === '' || $password === '') {
        return [
            'success' => false,
            'error' => 'SMTP username/password is not configured'
        ];
    }

    $fromEmail = (string)getMailSetting('MAIL_FROM_ADDRESS', $username);
    $fromName = (string)getMailSetting('MAIL_FROM_NAME', 'TGDD Loyalty');

    $transport = ($secure === 'ssl') ? 'ssl://' : '';
    $remote = $transport . $host . ':' . $port;

    $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        return [
            'success' => false,
            'error' => 'SMTP connect failed: ' . $errstr . ' (' . $errno . ')'
        ];
    }

    stream_set_timeout($socket, $timeout);

    try {
        [$ok, $error] = smtpCommand($socket, null, [220]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        [$ok, $error] = smtpCommand($socket, 'EHLO localhost', [250]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        if ($secure === 'tls') {
            [$ok, $error] = smtpCommand($socket, 'STARTTLS', [220]);
            if (!$ok) {
                return ['success' => false, 'error' => $error];
            }
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                return ['success' => false, 'error' => 'Unable to enable TLS'];
            }
            [$ok, $error] = smtpCommand($socket, 'EHLO localhost', [250]);
            if (!$ok) {
                return ['success' => false, 'error' => $error];
            }
        }

        [$ok, $error] = smtpCommand($socket, 'AUTH LOGIN', [334]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        [$ok, $error] = smtpCommand($socket, base64_encode($username), [334]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        [$ok, $error] = smtpCommand($socket, base64_encode($password), [235]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        [$ok, $error] = smtpCommand($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        [$ok, $error] = smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        [$ok, $error] = smtpCommand($socket, 'DATA', [354]);
        if (!$ok) {
            return ['success' => false, 'error' => $error];
        }

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $encodedFromName . ' <' . $fromEmail . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit'
        ];

        $body = str_replace(["\r\n", "\r"], "\n", $htmlBody);
        $body = str_replace("\n.", "\n..", $body); // dot-stuffing
        $data = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $body) . "\r\n.\r\n";
        fwrite($socket, $data);

        $response = smtpReadResponse($socket);
        [$accepted, $acceptedError] = smtpExpect($response, [250]);
        if (!$accepted) {
            return ['success' => false, 'error' => $acceptedError];
        }

        smtpCommand($socket, 'QUIT', [221]);

        return [
            'success' => true,
            'transport' => 'smtp'
        ];
    } finally {
        fclose($socket);
    }
}

function sendEmailViaPhpMail($to, $subject, $htmlBody) {
    $fromEmail = (string)getMailSetting('MAIL_FROM_ADDRESS', 'noreply@tgdd.demo');
    $fromName = (string)getMailSetting('MAIL_FROM_NAME', 'TGDD Loyalty');

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= 'From: ' . $encodedFromName . ' <' . $fromEmail . ">\r\n";

    $sent = @mail($to, $encodedSubject, $htmlBody, $headers);
    if (!$sent) {
        return [
            'success' => false,
            'error' => 'PHP mail() returned false'
        ];
    }

    return [
        'success' => true,
        'transport' => 'mail'
    ];
}

function sendSystemEmail($to, $subject, $htmlBody) {
    $driver = strtolower((string)getMailSetting('MAIL_DRIVER', 'auto')); // auto|smtp|mail

    if ($driver === 'smtp') {
        return sendEmailViaSmtp($to, $subject, $htmlBody);
    }

    if ($driver === 'mail') {
        return sendEmailViaPhpMail($to, $subject, $htmlBody);
    }

    // auto mode
    $smtpUser = (string)getMailSetting('SMTP_USERNAME', '');
    $smtpPass = (string)getMailSetting('SMTP_PASSWORD', '');
    if ($smtpUser !== '' && $smtpPass !== '') {
        $smtp = sendEmailViaSmtp($to, $subject, $htmlBody);
        if ($smtp['success']) {
            return $smtp;
        }
    }

    return sendEmailViaPhpMail($to, $subject, $htmlBody);
}

function shouldExposeOtpDebug() {
    return isTruthy((string)getMailSetting('MAIL_ENABLE_OTP_DEBUG', '1'));
}
