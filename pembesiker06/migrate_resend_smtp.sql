-- ============================================================
-- Resend SMTP ayarını güncelle
-- Veritabanı: sahibind28_2366
-- phpMyAdmin veya mysql CLI ile çalıştır
-- ============================================================

-- 1. smtp_username2 kolonu yoksa ekle
ALTER TABLE `smtp_ayarlar`
    ADD COLUMN IF NOT EXISTS `smtp_username2` varchar(255) DEFAULT NULL AFTER `smtp_secure`;

-- 2. Mevcut Resend kaydını (id=7) yeni API key ve from adresiyle güncelle
UPDATE `smtp_ayarlar` SET
    `baslik`         = 'Resend',
    `smtp_host`      = 'smtp.resend.com',
    `smtp_username`  = 'resend',
    `smtp_password`  = 're_biWWj3F7_ExzmXJygARzTCvjuRj1jNP9D',
    `smtp_port`      = 587,
    `smtp_secure`    = 'tls',
    `smtp_username2` = 'noreply@sahibindensatis.org'
WHERE `id` = 7;

-- 3. Kontrol
SELECT id, baslik, smtp_host, smtp_username, smtp_port, smtp_secure, smtp_username2
FROM `smtp_ayarlar`;
