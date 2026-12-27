<?php

declare(strict_types=1);

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            self::log($to, $subject, $body, 'skipped-invalid');
            return false;
        }

        $from = (string) config('mail.from', 'noreply@shoppane.local');
        $fromName = (string) config('mail.from_name', 'ShopPane');
        $driver = (string) config('mail.driver', 'log');

        self::log($to, $subject, $body, $driver);

        if ($driver === 'mail') {
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'From: ' . sprintf('%s <%s>', $fromName, $from),
            ];
            return @mail($to, $subject, $body, implode("\r\n", $headers));
        }

        if ($driver === 'smtp') {
            return self::sendSmtp($to, $subject, $body, $from, $fromName);
        }

        return true;
    }

    public static function sendSmtp(string $to, string $subject, string $body, string $from, string $fromName): bool
    {
        $host = trim((string) config('mail.smtp.host', ''));
        $port = (int) config('mail.smtp.port', 587);
        $username = (string) config('mail.smtp.username', '');
        $password = (string) config('mail.smtp.password', '');
        $encryption = strtolower((string) config('mail.smtp.encryption', 'tls'));

        if ($host === '') {
            self::log($to, $subject, 'SMTP host is not configured.', 'smtp-missing');
            return false;
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host;
        $fp = @fsockopen($remote, $port > 0 ? $port : 587, $errno, $errstr, 15);
        if (!is_resource($fp)) {
            self::log($to, $subject, 'SMTP connect failed: ' . $errstr, 'smtp-error');
            return false;
        }

        $read = static function () use ($fp): string {
            $data = '';
            while (!feof($fp)) {
                $line = fgets($fp, 512);
                if ($line === false) {
                    break;
                }
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $write = static function (string $command) use ($fp): void {
            fwrite($fp, $command . "\r\n");
        };

        $read();
        $write('EHLO shoppane');
        $read();
        if ($encryption === 'tls') {
            $write('STARTTLS');
            $read();
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $write('EHLO shoppane');
            $read();
        }
        if ($username !== '') {
            $write('AUTH LOGIN');
            $read();
            $write(base64_encode($username));
            $read();
            $write(base64_encode($password));
            $read();
        }
        $write('MAIL FROM:<' . $from . '>');
        $read();
        $write('RCPT TO:<' . $to . '>');
        $read();
        $write('DATA');
        $read();
        $headers = [
            'From: ' . sprintf('%s <%s>', $fromName, $from),
            'To: <' . $to . '>',
            'Subject: ' . $subject,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];
        $write(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.");
        $response = $read();
        $write('QUIT');
        fclose($fp);

        return str_starts_with(trim($response), '250');
    }

    private static function log(string $to, string $subject, string $body, string $driver): void
    {
        $dir = ROOT_PATH . '/storage';
        if (!is_dir($dir)) {
            return;
        }
        $line = sprintf(
            "[%s] driver=%s to=%s subject=%s\n%s\n----\n",
            date('c'),
            $driver,
            $to,
            $subject,
            $body
        );
        @file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
    }
}
