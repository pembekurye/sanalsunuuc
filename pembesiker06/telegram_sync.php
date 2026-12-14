<?php
require 'conn.php';
if (!isset($_SESSION['username']) || empty($_SESSION['is_admin'])) {
    header('Location: index.php'); exit;
}

// Varsayılan aktif botu bul
$stmt = $conn->query("SELECT * FROM telegram_ayarlar WHERE varsayilan=1 AND aktif=1 LIMIT 1");
$tg = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$tg) {
    $tg = $conn->query("SELECT * FROM telegram_ayarlar WHERE aktif=1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
}

if (!$tg) {
    header('Location: telegram_ayar.php?msg=nobot'); exit;
}

$token   = addslashes($tg['bot_token']);
$chatId  = addslashes($tg['chat_id']);
$baslik  = addslashes($tg['baslik']);

$content = <<<PHP
<?php
// internal/telegram.php
// Bu dosya admin panelinden otomatik oluşturulmuştur.
// Son güncelleme: {$tg['updated_at']} — Bot: {$baslik}

class TelegramBot {
    private \$botToken;
    private \$chatId;

    public function __construct(\$botToken, \$chatId) {
        \$this->botToken = \$botToken;
        \$this->chatId   = \$chatId;
    }

    public function sendMessage(\$message, \$parseMode = 'HTML') {
        \$url = "https://api.telegram.org/bot{\$this->botToken}/sendMessage";
        \$postData = [
            'chat_id'                  => \$this->chatId,
            'text'                     => \$message,
            'parse_mode'               => \$parseMode,
            'disable_web_page_preview' => true,
        ];
        \$ch = curl_init();
        curl_setopt(\$ch, CURLOPT_URL, \$url);
        curl_setopt(\$ch, CURLOPT_POST, true);
        curl_setopt(\$ch, CURLOPT_POSTFIELDS, http_build_query(\$postData));
        curl_setopt(\$ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt(\$ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt(\$ch, CURLOPT_TIMEOUT, 10);
        \$result   = curl_exec(\$ch);
        \$httpCode = curl_getinfo(\$ch, CURLINFO_HTTP_CODE);
        curl_close(\$ch);
        if (\$httpCode != 200) {
            error_log("Telegram mesaj gönderilemedi: " . \$result);
            return false;
        }
        return json_decode(\$result, true);
    }

    public function sendPhoto(\$photoUrl, \$caption = '') {
        \$url = "https://api.telegram.org/bot{\$this->botToken}/sendPhoto";
        \$postData = [
            'chat_id'    => \$this->chatId,
            'photo'      => \$photoUrl,
            'caption'    => \$caption,
            'parse_mode' => 'HTML',
        ];
        \$ch = curl_init();
        curl_setopt(\$ch, CURLOPT_URL, \$url);
        curl_setopt(\$ch, CURLOPT_POST, true);
        curl_setopt(\$ch, CURLOPT_POSTFIELDS, http_build_query(\$postData));
        curl_setopt(\$ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt(\$ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt(\$ch, CURLOPT_TIMEOUT, 10);
        \$result = curl_exec(\$ch);
        curl_close(\$ch);
        return json_decode(\$result, true);
    }
}

// Aktif bot: {$baslik}
\$botToken = '{$token}';
\$chatId   = '{$chatId}';
\$telegram = new TelegramBot(\$botToken, \$chatId);
PHP;

$targetFile = __DIR__ . '/../internal/telegram.php';
if (file_put_contents($targetFile, $content) !== false) {
    header('Location: telegram_ayar.php?synced=1');
} else {
    header('Location: telegram_ayar.php?sync_error=1');
}
exit;
