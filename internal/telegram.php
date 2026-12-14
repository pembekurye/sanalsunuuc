<?php
// internal/telegram.php
// Gelişmiş Telegram bot sistemi:
//  - Retry mekanizması (exponential backoff)
//  - Rate limit koruması
//  - Çoklu chat/bot desteği
//  - Mesaj loglama (telegram_log tablosu)
//  - Uzun mesajları otomatik böler

class TelegramBot {
    private string $botToken;
    private string $chatId;
    private int    $maxRetries;
    private int    $timeout;

    // Telegram mesaj karakter limiti
    const MAX_MSG_LENGTH = 4096;

    public function __construct(string $botToken, string $chatId, int $maxRetries = 3, int $timeout = 10) {
        $this->botToken   = $botToken;
        $this->chatId     = $chatId;
        $this->maxRetries = $maxRetries;
        $this->timeout    = $timeout;
    }

    /**
     * Metin mesajı gönder. Mesaj çok uzunsa otomatik böler.
     */
    public function sendMessage(string $message, string $parseMode = 'HTML'): bool {
        if (empty($this->botToken) || empty($this->chatId)) return false;

        // Çok uzun mesajları böl
        $chunks = $this->splitMessage($message, self::MAX_MSG_LENGTH);
        $success = true;
        foreach ($chunks as $chunk) {
            if (!$this->sendMessageChunk($chunk, $parseMode)) {
                $success = false;
            }
            // Birden fazla parça varsa kısa bekleme
            if (count($chunks) > 1) usleep(300000); // 0.3s
        }
        return $success;
    }

    /**
     * Tek bir mesaj parçasını retry ile gönder.
     */
    private function sendMessageChunk(string $message, string $parseMode): bool {
        $url      = "https://api.telegram.org/bot{$this->botToken}/sendMessage";
        $postData = [
            'chat_id'                  => $this->chatId,
            'text'                     => $message,
            'parse_mode'               => $parseMode,
            'disable_web_page_preview' => true,
        ];

        $attempt = 0;
        $delay   = 1; // saniye

        while ($attempt < $this->maxRetries) {
            $attempt++;
            $result   = $this->curlPost($url, $postData);
            $httpCode = $result['http_code'];
            $body     = $result['body'];

            if ($httpCode === 200) {
                $this->log('sent', $message, null);
                return true;
            }

            // Rate limit (429) → Retry-After başlığını veya varsayılan 30s bekle
            if ($httpCode === 429) {
                $decoded    = json_decode($body, true);
                $retryAfter = $decoded['parameters']['retry_after'] ?? 30;
                error_log("Telegram rate limit. {$retryAfter}s bekleniyor. (Deneme $attempt/{$this->maxRetries})");
                sleep((int)$retryAfter);
                continue;
            }

            // 5xx sunucu hatası → exponential backoff
            if ($httpCode >= 500) {
                error_log("Telegram sunucu hatası HTTP $httpCode. {$delay}s sonra tekrar. (Deneme $attempt/{$this->maxRetries})");
                sleep($delay);
                $delay *= 2;
                continue;
            }

            // 4xx (token hatalı, chat bulunamadı vb.) → retry faydasız
            error_log("Telegram kalıcı hata HTTP $httpCode: $body");
            $this->log('failed', $message, "HTTP $httpCode: $body");
            return false;
        }

        error_log("Telegram mesaj gönderilemedi, {$this->maxRetries} deneme tükendi.");
        $this->log('failed', $message, "Max retry ({$this->maxRetries}) aşıldı");
        return false;
    }

    /**
     * Fotoğraf gönder.
     */
    public function sendPhoto(string $photoUrl, string $caption = ''): bool {
        if (empty($this->botToken) || empty($this->chatId)) return false;

        $url      = "https://api.telegram.org/bot{$this->botToken}/sendPhoto";
        $postData = [
            'chat_id'    => $this->chatId,
            'photo'      => $photoUrl,
            'caption'    => mb_substr($caption, 0, 1024), // caption limiti
            'parse_mode' => 'HTML',
        ];

        $result = $this->curlPost($url, $postData);
        if ($result['http_code'] === 200) return true;

        error_log("Telegram sendPhoto hatası HTTP {$result['http_code']}: {$result['body']}");
        return false;
    }

    /**
     * Belge/dosya gönder.
     */
    public function sendDocument(string $filePath, string $caption = ''): bool {
        if (empty($this->botToken) || empty($this->chatId)) return false;
        if (!file_exists($filePath)) return false;

        $url      = "https://api.telegram.org/bot{$this->botToken}/sendDocument";
        $postData = [
            'chat_id' => $this->chatId,
            'document' => new CURLFile($filePath),
            'caption'  => mb_substr($caption, 0, 1024),
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode === 200;
    }

    /**
     * Bot'un çalışıp çalışmadığını test et.
     */
    public function test(): array {
        if (empty($this->botToken)) return ['ok' => false, 'error' => 'Token boş'];
        $result = $this->curlPost("https://api.telegram.org/bot{$this->botToken}/getMe", []);
        if ($result['http_code'] === 200) {
            $data = json_decode($result['body'], true);
            return ['ok' => true, 'bot' => $data['result'] ?? []];
        }
        return ['ok' => false, 'error' => "HTTP {$result['http_code']}: {$result['body']}"];
    }

    // ── Yardımcı metodlar ────────────────────────────────────────────────────

    private function curlPost(string $url, array $postData): array {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => is_array($postData) ? http_build_query($postData) : $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            error_log("Telegram cURL hatası: $curlErr");
            return ['http_code' => 0, 'body' => $curlErr];
        }
        return ['http_code' => $httpCode, 'body' => $body];
    }

    /**
     * HTML parse_mode'da güvenli mesaj bölme.
     * Basit yaklaşım: satır sonlarından böl, tag'leri kırmamaya çalış.
     */
    private function splitMessage(string $message, int $maxLen): array {
        if (mb_strlen($message) <= $maxLen) return [$message];

        $chunks = [];
        while (mb_strlen($message) > $maxLen) {
            // maxLen içinde son \n'i bul
            $pos = mb_strrpos(mb_substr($message, 0, $maxLen), "\n");
            if ($pos === false || $pos < $maxLen / 2) {
                $pos = $maxLen;
            }
            $chunks[] = mb_substr($message, 0, $pos);
            $message  = mb_substr($message, $pos);
        }
        if ($message !== '') $chunks[] = $message;
        return $chunks;
    }

    /**
     * Gönderim logunu DB'ye yaz (tablo yoksa sessizce geç).
     */
    private function log(string $durum, string $mesaj, ?string $hata): void {
        try {
            global $conn;
            if (!$conn) return;

            // Tablo yoksa oluştur
            $conn->exec("CREATE TABLE IF NOT EXISTS `telegram_log` (
                `id`         INT AUTO_INCREMENT PRIMARY KEY,
                `durum`      ENUM('sent','failed') NOT NULL,
                `chat_id`    VARCHAR(50),
                `mesaj`      TEXT,
                `hata`       TEXT,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_durum (durum),
                INDEX idx_tarih (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $conn->prepare("INSERT INTO telegram_log (durum, chat_id, mesaj, hata) VALUES (?,?,?,?)")
                 ->execute([$durum, $this->chatId, mb_substr($mesaj, 0, 1000), $hata]);
        } catch (Exception $e) {
            // Loglama hatası ana akışı durdurmasın
        }
    }
}

// ── Bot ayarlarını yükle ──────────────────────────────────────────────────────
$botToken = null;
$chatId   = null;
$_tgExtra = []; // Ek bildirim hedefleri (opsiyonel)

try {
    $dbConn = $conn ?? $pdo ?? null;
    if ($dbConn) {
        // Tablo var mı?
        $tableCheck = $dbConn->query("SHOW TABLES LIKE 'telegram_ayarlar'")->fetch();
        if ($tableCheck) {
            $tgStmt = $dbConn->query(
                "SELECT bot_token, chat_id FROM telegram_ayarlar
                 WHERE aktif = 1
                 ORDER BY varsayilan DESC, id ASC
                 LIMIT 1"
            );
            $tgRow = $tgStmt ? $tgStmt->fetch(PDO::FETCH_ASSOC) : null;
            if ($tgRow) {
                $botToken = $tgRow['bot_token'];
                $chatId   = $tgRow['chat_id'];
            }
        }
    }
} catch (Exception $e) {
    error_log("Telegram DB okuma hatası: " . $e->getMessage());
}

// DB'de bulunamazsa hardcoded fallback
if (empty($botToken)) {
    $botToken = '8014339708:AAE2panX0R1A22sCGvLxZUHEKdsoxDvP8Jw';
    $chatId   = '-1003761987887';
}

// Global telegram nesnesi (retry=3, timeout=10s)
$telegram = new TelegramBot($botToken, $chatId, 3, 10);
