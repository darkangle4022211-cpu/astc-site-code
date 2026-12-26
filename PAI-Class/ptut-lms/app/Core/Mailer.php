<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Mail abstraction. Supports SMTP transport and a "log" transport that
 * persists every email into MongoDB (default) so the full feature set
 * (preview, history, resend) works without an SMTP server configured.
 */
class Mailer
{
    public static function send(string $to, string $subject, string $htmlBody, array $options = []): array
    {
        $settings = Setting::get('email', []);
        $transport = $settings['transport'] ?? config('mail.defaultTransport');

        $fromAddress = $settings['fromAddress'] ?? config('mail.fromAddress');
        $fromName = $settings['fromName'] ?? config('mail.fromName');

        $record = [
            'to' => $to,
            'from' => $fromAddress,
            'fromName' => $fromName,
            'subject' => $subject,
            'html' => $htmlBody,
            'text' => strip_tags($htmlBody),
            'options' => $options,
            'status' => $transport === 'smtp' ? 'sending' : 'sent',
            'transport' => $transport,
            'sentAt' => Database::now(),
        ];

        if ($transport === 'smtp') {
            $result = self::viaSmtp($to, $subject, $htmlBody, $fromAddress, $fromName, $settings);
            $record['status'] = $result['ok'] ? 'sent' : 'failed';
            $record['error'] = $result['error'] ?? null;
        }

        $record['_id'] = Database::instance()->insert('emails', $record);
        return normalize($record);
    }

    public static function viaSmtp(string $to, string $subject, string $html, string $fromAddress, string $fromName, array $settings): array
    {
        $smtp = $settings['smtp'] ?? config('mail.smtp');
        $host = $smtp['host'] ?? '';
        $port = (int)($smtp['port'] ?? 587);
        $user = $smtp['username'] ?? '';
        $pass = $smtp['password'] ?? '';
        $secure = $smtp['secure'] ?? 'tls';

        if (!$host) {
            return ['ok' => false, 'error' => 'SMTP host not configured.'];
        }

        try {
            $conn = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 10);
            if (!$conn) {
                return ['ok' => false, 'error' => "Connection failed: $errstr ($errno)"];
            }
            $read = function () use ($conn): string {
                $data = '';
                while (($line = fgets($conn, 515)) !== false) {
                    $data .= $line;
                    if (isset($line[3]) && $line[3] === ' ') {
                        break;
                    }
                }
                return $data;
            };
            $write = function (string $cmd) use ($conn): void {
                fwrite($conn, $cmd . "\r\n");
            };
            $read();
            $write("EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
            $read();
            if ($secure === 'tls') {
                $write('STARTTLS');
                $read();
                if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    fclose($conn);
                    return ['ok' => false, 'error' => 'TLS negotiation failed.'];
                }
                $write("EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
                $read();
            }
            if ($user) {
                $write('AUTH LOGIN');
                $read();
                $write(base64_encode($user));
                $read();
                $write(base64_encode($pass));
                $read();
            }
            $write("MAIL FROM:<$fromAddress>");
            $read();
            $write("RCPT TO:<$to>");
            $read();

            $boundary = 'ptut_' . bin2hex(random_bytes(8));
            $headers = "From: {$fromName} <$fromAddress>\r\n"
                . "To: <$to>\r\n"
                . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
            $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . strip_tags($html)
                . "\r\n--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n" . $html
                . "\r\n--$boundary--\r\n";

            $write('DATA');
            $read();
            $write($headers . "\r\n" . $body . "\r\n.");
            $read();
            $write('QUIT');
            fclose($conn);
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
