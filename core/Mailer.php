<?php

require_once __DIR__ . '/Env.php';

class Mailer
{
    private static ?array $config = null;

    public static function config(): array
    {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__) . '/config/mail.php';
        }
        return self::$config;
    }

    public static function isEnabled(): bool
    {
        $cfg = self::config();
        return !empty($cfg['enabled']) && !empty($cfg['host']) && filter_var($cfg['from_address'], FILTER_VALIDATE_EMAIL);
    }

    /**
     * Kirim email notifikasi HTML+CSS secara fail-safe (tidak melempar exception ke caller).
     */
    public static function sendNotification(string $toEmail, string $toName, array $data): bool
    {
        try {
            if (!self::isEnabled()) {
                return false;
            }

            $toEmail = trim($toEmail);
            if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                return false;
            }

            $subject = trim((string) ($data['subject'] ?? 'Notifikasi SPIRIT Academic'));
            if ($subject === '') {
                $subject = 'Notifikasi SPIRIT Academic';
            }

            $htmlBody = self::renderNotificationHtml(array_merge($data, [
                'recipient_name' => $toName !== '' ? $toName : $toEmail,
            ]));

            return self::sendSmtp($toEmail, $toName, $subject, $htmlBody);
        } catch (Throwable $e) {
            error_log('Mailer::sendNotification Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Render template email HTML + CSS responsif untuk notifikasi tugas akhir.
     */
    public static function renderNotificationHtml(array $data): string
    {
        $cfg = self::config();
        $appUrl = rtrim((string) ($cfg['app_url'] ?? 'http://localhost'), '/');
        if ($appUrl === '' || $appUrl === 'https://your.domain.com') {
            $appUrl = 'http://localhost';
        }

        $recipientName = htmlspecialchars((string) ($data['recipient_name'] ?? 'Pengguna'), ENT_QUOTES, 'UTF-8');
        $message       = htmlspecialchars((string) ($data['message'] ?? ''), ENT_QUOTES, 'UTF-8');
        $judulTa       = trim((string) ($data['judul'] ?? ''));
        $tipe          = strtolower(trim((string) ($data['tipe'] ?? 'lainnya')));
        $targetPath    = trim((string) ($data['target_url'] ?? ''));
        $rawKet        = trim((string) ($data['keterangan'] ?? ''));

        // Jangan tampilkan payload JSON internal di body email
        $keterangan = '';
        if ($rawKet !== '' && !str_starts_with($rawKet, '{') && !str_starts_with($rawKet, '[') && $rawKet !== trim((string) ($data['message'] ?? ''))) {
            $keterangan = htmlspecialchars($rawKet, ENT_QUOTES, 'UTF-8');
        }

        $badgeLabel = match ($tipe) {
            'sempro'  => 'Seminar Proposal',
            'skripsi' => 'Sidang Skripsi',
            default   => 'Tugas Akhir',
        };
        $badgeBg = match ($tipe) {
            'sempro'  => '#e0f2fe',
            'skripsi' => '#ede9fe',
            default   => '#f1f5f9',
        };
        $badgeColor = match ($tipe) {
            'sempro'  => '#0369a1',
            'skripsi' => '#6d28d9',
            default   => '#334155',
        };

        $actionUrl = $appUrl;
        if ($targetPath !== '') {
            $actionUrl = str_starts_with($targetPath, 'http://') || str_starts_with($targetPath, 'https://')
                ? $targetPath
                : $appUrl . '/' . ltrim($targetPath, '/');
        }
        $safeActionUrl = htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8');
        $safeLogoUrl = htmlspecialchars($appUrl . '/assets/img/logo.png', ENT_QUOTES, 'UTF-8');

        $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $hari = $hariList[(int) date('w')];
        $bulan = $bulanList[(int) date('n')];
        $timestamp = $hari . ', ' . date('d') . ' ' . $bulan . ' ' . date('Y') . ' • ' . date('H:i') . ' WIB';

        $deskripsiHtml = $judulTa !== ''
            ? 'Terdapat pembaruan terbaru terkait tugas akhir <strong>' . htmlspecialchars($judulTa, ENT_QUOTES, 'UTF-8') . '</strong>.'
            : 'Terdapat pembaruan terbaru pada aktivitas Seminar Proposal / Sidang Skripsi Anda.';

        $ketHtml = '';
        if ($keterangan !== '') {
            $ketHtml = "
        <p style=\"margin: 0 0 20px 0; font-size: 14px; color: #4b5563;\">
          {$keterangan}
        </p>";
        }

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
</head>
<body style="margin: 0; padding: 32px 16px; background-color: #f4f5f7; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1f2937;">

  <!-- Container Utama -->
  <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; border: 1px solid #e5e7eb; overflow: hidden;">
    
    <!-- HEADER + LOGO -->
    <tr>
      <td style="padding: 24px 32px; border-bottom: 1px solid #e5e7eb; background-color: #fafafa;">
        
        <!-- Bagian Logo -->
        <table cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 16px;">
          <tr>
            <td style="vertical-align: middle;">
              <img src="{$safeLogoUrl}" alt="Logo" height="32" style="display: block; border: 0; height: 32px; width: auto;">
            </td>
            <td style="vertical-align: middle; padding-left: 10px;">
              <span style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #2563eb;">
                SPIRIT Academic &bull; {$badgeLabel}
              </span>
            </td>
          </tr>
        </table>

        <!-- Judul Utama -->
        <h1 style="margin: 0; font-size: 20px; font-weight: 700; line-height: 1.4; color: #111827;">
          {$message}
        </h1>
      </td>
    </tr>

    <!-- DESKRIPSI -->
    <tr>
      <td style="padding: 28px 32px; font-size: 15px; line-height: 1.6; color: #374151;">
        <p style="margin: 0 0 16px 0;">
          Halo <strong>{$recipientName}</strong>,
        </p>
        
        <p style="margin: 0 0 20px 0;">
          {$deskripsiHtml}
        </p>
        {$ketHtml}

        <!-- Kotak Highlight Waktu (Menggunakan Table agar aman di Outlook) -->
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f8fafc; border-left: 4px solid #2563eb; margin-bottom: 24px;">
          <tr>
            <td style="padding: 12px 16px;">
              <p style="margin: 0; font-size: 13px; color: #64748b;">Waktu Pemberitahuan</p>
              <p style="margin: 4px 0 0 0; font-size: 15px; font-weight: 600; color: #0f172a;">
                {$timestamp}
              </p>
            </td>
          </tr>
        </table>

        <!-- Tombol Aksi -->
        <table cellpadding="0" cellspacing="0" border="0">
          <tr>
            <td style="background-color: #2563eb; border-radius: 6px;">
              <a href="{$safeActionUrl}" style="display: inline-block; padding: 11px 22px; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 600;">
                Buka Halaman Kegiatan
              </a>
            </td>
          </tr>
        </table>

      </td>
    </tr>

  </table>

</body>
</html>
HTML;
    }

    /**
     * Klien SMTP native PHP tanpa dependensi eksternal (mendukung TLS, SSL, dan Plain SMTP).
     */
    private static function sendSmtp(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        $cfg        = self::config();
        $host       = trim((string) $cfg['host']);
        $port       = (int) $cfg['port'];
        $encryption = strtolower(trim((string) $cfg['encryption']));
        $username   = (string) $cfg['username'];
        $password   = (string) $cfg['password'];
        $fromEmail  = (string) $cfg['from_address'];
        $fromName   = (string) $cfg['from_name'];
        $timeout    = max(3, (int) ($cfg['timeout'] ?? 10));

        if ($encryption !== '' && !in_array($encryption, ['ssl', 'tls'], true)) {
            throw new RuntimeException("Unsupported MAIL_ENCRYPTION '{$encryption}'. Use 'tls', 'ssl', or empty.");
        }

        $isEncrypted = in_array($encryption, ['ssl', 'tls'], true);
        $isLocalHost = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
        if ($username !== '' && $password !== '' && !$isEncrypted && !$isLocalHost) {
            throw new RuntimeException('Refusing SMTP AUTH LOGIN over unencrypted connection on non-local host.');
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ],
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new RuntimeException("SMTP connect failed ({$errno}): {$errstr}");
        }

        stream_set_timeout($socket, $timeout);

        try {
            self::expectCode($socket, [220]);

            $serverName = gethostname() ?: 'localhost';
            self::writeCommand($socket, "EHLO {$serverName}");
            $ehloResp = self::expectCode($socket, [250]);

            if ($encryption === 'tls') {
                if (stripos($ehloResp, 'STARTTLS') === false) {
                    throw new RuntimeException('SMTP server does not support STARTTLS.');
                }
                self::writeCommand($socket, 'STARTTLS');
                self::expectCode($socket, [220]);

                $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                    throw new RuntimeException('Failed to enable STARTTLS encryption.');
                }

                self::writeCommand($socket, "EHLO {$serverName}");
                self::expectCode($socket, [250]);
            }

            if ($username !== '' && $password !== '') {
                self::writeCommand($socket, 'AUTH LOGIN');
                self::expectCode($socket, [334]);
                self::writeCommand($socket, base64_encode($username));
                self::expectCode($socket, [334]);
                self::writeCommand($socket, base64_encode($password));
                self::expectCode($socket, [235]);
            }

            self::writeCommand($socket, "MAIL FROM:<{$fromEmail}>");
            self::expectCode($socket, [250]);

            self::writeCommand($socket, "RCPT TO:<{$toEmail}>");
            self::expectCode($socket, [250, 251]);

            self::writeCommand($socket, 'DATA');
            self::expectCode($socket, [354]);

            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $encodedToName   = $toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . "?= <{$toEmail}>" : "<{$toEmail}>";
            $encodedSubject  = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedBody     = chunk_split(base64_encode($htmlBody));

            $headers = [
                'Date: ' . date('r'),
                "From: {$encodedFromName} <{$fromEmail}>",
                "To: {$encodedToName}",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'X-Mailer: SPIRIT-Native-SMTP',
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . $encodedBody . "\r\n.";
            fwrite($socket, $payload . "\r\n");
            self::expectCode($socket, [250]);

            self::writeCommand($socket, 'QUIT');
            return true;
        } finally {
            @fclose($socket);
        }
    }

    private static function writeCommand($socket, string $command): void
    {
        fwrite($socket, $command . "\r\n");
    }

    private static function expectCode($socket, array $expectedCodes): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
            if (strlen($line) < 4) {
                break;
            }
        }

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('Unexpected SMTP response (' . $code . '): ' . trim($response));
        }

        return $response;
    }
}
