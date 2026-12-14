-- ============================================================
-- YENİ ÖZELLİKLER İÇİN GEREKLİ SQL MİGRASYONLARI
-- Bu dosyayı phpMyAdmin'de veya MySQL CLI'da çalıştır.
-- Her ALTER TABLE IF NOT EXISTS desteklenmiyorsa hata alabilirsin,
-- o satırı atla (sütun zaten varsa sorun olmaz).
-- ============================================================


-- ────────────────────────────────────────────────────────────
-- 1. users_csv tablosu (CSV + Ana admin için tek kullanıcı tablosu)
--    Yoksa oluştur, varsa dokunma.
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users_csv` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `username`   varchar(100) NOT NULL,
  `password`   varchar(255) NOT NULL,
  `role`       enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ────────────────────────────────────────────────────────────
-- 2. alici_kodlar tablosu (1 alıcıya çoklu teslim kodu desteği)
--    alici_adresler tablosunun yerini aldı — daha basit yapı
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `alici_kodlar` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `alici_id`   int(11)      NOT NULL,
  `kod`        varchar(255) NOT NULL,
  `etiket`     varchar(100) DEFAULT NULL COMMENT 'Opsiyonel etiket',
  `created_at` timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_alici` (`alici_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ────────────────────────────────────────────────────────────
-- 3. telegram_ayarlar tablosu (admin panelden bot yönetimi)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `telegram_ayarlar` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `baslik`     varchar(100) NOT NULL DEFAULT 'Varsayılan',
  `bot_token`  varchar(255) NOT NULL,
  `chat_id`    varchar(100) NOT NULL,
  `aktif`      tinyint(1)   NOT NULL DEFAULT 1,
  `varsayilan` tinyint(1)   NOT NULL DEFAULT 0,
  `created_at` timestamp    NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp    NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ────────────────────────────────────────────────────────────
-- 4. Mevcut telegram.php'deki token/chatId'yi telegram_ayarlar'a aktar
--    (Sadece tablo boşsa çalışır)
-- ────────────────────────────────────────────────────────────
INSERT INTO `telegram_ayarlar` (`baslik`, `bot_token`, `chat_id`, `aktif`, `varsayilan`)
SELECT 'Varsayılan Bot', '8014339708:AAE2panX0R1A22sCGvLxZUHEKdsoxDvP8Jw', '-1003761987887', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `telegram_ayarlar` LIMIT 1);


-- ────────────────────────────────────────────────────────────
-- 5. Mevcut admin kullanıcısını users_csv'ye ekle
--    (users tablosundaki admin varsa, users_csv'de yoksa ekle)
--    Şifreyi sonra admin panelden değiştir!
-- ────────────────────────────────────────────────────────────
-- Önce users tablosundaki kullanıcıları kontrol et:
-- SELECT * FROM users;
-- Eğer users_csv boşsa ve users tablosunda kullanıcı varsa:
-- INSERT INTO users_csv (username, password, role)
-- SELECT username, '$2y$10$YENI_HASH', 'admin' FROM users
-- WHERE username NOT IN (SELECT username FROM users_csv);
-- NOT: Şifreyi admin panelden değiştirmen yeterli, otomatik taşıma process.php'de yapılıyor.


-- ────────────────────────────────────────────────────────────
-- ÖZET: Hangi tablolar zaten otomatik oluşturuluyor?
-- ────────────────────────────────────────────────────────────
-- ✅ alicilar          → alici_islem.php ve addbun.php'de CREATE IF NOT EXISTS
-- ✅ alici_adresler    → alici_islem.php ve addbun.php'de CREATE IF NOT EXISTS
-- ✅ telegram_ayarlar  → telegram_ayar.php'de CREATE IF NOT EXISTS
-- ✅ ziyaretci_log     → dashboard.php'de CREATE IF NOT EXISTS
--
-- ❗ Aşağıdakiler MANUEL oluşturulmalı (mevcut migration dosyalarına bak):
-- ❗ lists              → ana tablo, zaten var olmalı
-- ❗ users_csv          → bu dosyada yukarıda oluşturuluyor
-- ❗ user_data_csv      → CSV sistemi için, zaten var olmalı
-- ❗ kargo_sirketleri   → zaten var olmalı
-- ❗ kargo_takip        → zaten var olmalı
-- ❗ smtp_ayarlar       → zaten var olmalı
-- ❗ sablonlar          → zaten var olmalı
