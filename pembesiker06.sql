-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Anamakine: localhost:3306
-- Üretim Zamanı: 04 Şub 2026, 17:59:22
-- Sunucu sürümü: 10.11.14-MariaDB-0ubuntu0.24.04.1
-- PHP Sürümü: 8.4.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `berdanada33`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `alicilar`
--

CREATE TABLE `alicilar` (
  `id` int(11) NOT NULL,
  `ad_soyad` varchar(255) NOT NULL,
  `telefon` varchar(30) DEFAULT NULL,
  `teslim_kodu` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `alicilar`
--

INSERT INTO `alicilar` (`id`, `ad_soyad`, `telefon`, `teslim_kodu`, `created_at`) VALUES
(5, 'Bartın Kayan', '+90 (501) 672 0617', NULL, '2026-04-26 13:28:22'),
(6, 'Hasan Tolga Kayar', '+90 (501) 672 0617', NULL, '2026-04-26 13:28:39'),
(7, 'Erdem Demir', '05534748118', NULL, '2026-04-29 09:07:44'),
(8, 'Ahmet Çakır', '05534748118', NULL, '2026-06-01 13:09:46'),
(11, 'Cenan Çetin', '5533126734', NULL, '2026-06-12 12:13:51');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `alici_adresler`
--

CREATE TABLE `alici_adresler` (
  `id` int(11) NOT NULL,
  `alici_id` int(11) NOT NULL,
  `etiket` varchar(100) DEFAULT NULL,
  `adres_tipi` enum('adresli','kodlu') NOT NULL DEFAULT 'adresli',
  `deger` varchar(500) NOT NULL,
  `varsayilan` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `alici_adresler`
--

INSERT INTO `alici_adresler` (`id`, `alici_id`, `etiket`, `adres_tipi`, `deger`, `varsayilan`, `created_at`) VALUES
(1, 2, 'sd', 'kodlu', 'D32 227 009 70s', 1, '2026-04-24 16:33:05');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `alici_kodlar`
--

CREATE TABLE `alici_kodlar` (
  `id` int(11) NOT NULL,
  `alici_id` int(11) NOT NULL,
  `kod` varchar(255) NOT NULL,
  `etiket` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `alici_kodlar`
--

INSERT INTO `alici_kodlar` (`id`, `alici_id`, `kod`, `etiket`, `created_at`) VALUES
(175, 6, 'D12 455 816 57', NULL, '2026-07-27 14:36:51'),
(176, 6, 'D30 268 317 06', NULL, '2026-07-27 14:37:09'),
(178, 5, 'D28 931 752 62', 'bartın kayan', '2026-07-27 14:38:15'),
(179, 5, 'D72 157 522 0', 'bartın kayan', '2026-07-27 14:38:44'),
(180, 6, 'Kodunuz Birazdan Oluşturulacaktır.', NULL, '2026-07-28 15:59:40'),
(181, 8, 'D32 348 174 00', NULL, '2026-07-28 19:04:57'),
(182, 8, 'D38 388 729 81', NULL, '2026-07-28 19:05:26'),
(183, 7, 'D92 296 723 8', NULL, '2026-07-28 19:05:46'),
(184, 7, 'D32 127 198 74', NULL, '2026-07-28 19:06:11');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kargo_sirketleri`
--

CREATE TABLE `kargo_sirketleri` (
  `id` int(11) NOT NULL,
  `sirket_adi` varchar(50) NOT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) DEFAULT 1,
  `varsayilan` tinyint(1) DEFAULT 0,
  `olusturulma_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  `sube_sorgu_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `kargo_sirketleri`
--

INSERT INTO `kargo_sirketleri` (`id`, `sirket_adi`, `logo_url`, `aktif`, `varsayilan`, `olusturulma_tarihi`, `sube_sorgu_url`) VALUES
(1, 'MNG (DHL) Kargo', 'assets/img/kargo-logos/mng.png', 0, 0, '2025-07-25 02:49:54', 'https://www.dhlecommerce.com.tr/subelerimiz'),
(2, 'Aras Kargo', 'assets/img/kargo-logos/aras.png', 1, 0, '2025-07-25 02:49:54', 'https://www.araskargo.com.tr/subelerimiz'),
(3, 'Yurtiçi Kargo', 'assets/img/kargo-logos/yurtici.png', 1, 1, '2025-07-25 02:49:54', 'https://www.yurticikargo.com/tr/online-servisler/sube-sorgula'),
(4, 'PTT Kargo', 'assets/img/kargo-logos/ptt.png', 0, 0, '2025-07-25 02:49:54', 'https://enyakinptt.ptt.gov.tr/'),
(5, 'Sürat Kargo', 'assets/img/kargo-logos/surat.png', 0, 0, '2025-07-25 02:49:54', 'https://www.suratkargo.com.tr/BizeUlasin/Subelerimiz'),
(6, 'UPS', 'assets/img/kargo-logos/ups.png', 0, 0, '2025-07-25 02:49:54', 'https://www.ups.com.tr/subelerimiz.aspx');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kargo_takip`
--

CREATE TABLE `kargo_takip` (
  `id` int(11) NOT NULL,
  `ilan_id` int(10) UNSIGNED NOT NULL,
  `takip_kodu` varchar(50) NOT NULL,
  `son_durum` text DEFAULT NULL,
  `son_durum_json` longtext DEFAULT NULL,
  `teslim_durumu` varchar(50) DEFAULT NULL,
  `teslim_tarihi` varchar(100) DEFAULT NULL,
  `son_guncelleme` timestamp NULL DEFAULT NULL,
  `bildirim_gonderildi` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `son_durum_kodu` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kargo_takip_hata`
--

CREATE TABLE `kargo_takip_hata` (
  `takip_kodu` varchar(50) NOT NULL,
  `hata_sayisi` int(11) DEFAULT 0,
  `son_hata` timestamp NULL DEFAULT NULL,
  `bekle_kadar` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `lists`
--

CREATE TABLE `lists` (
  `id` int(10) UNSIGNED NOT NULL,
  `ilan_urun_ismi` varchar(255) NOT NULL,
  `ilan_kodu` varchar(255) NOT NULL,
  `kargo_takip_kodu` varchar(255) DEFAULT NULL,
  `ilan_gorseli` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `kargo_adres_teslim` varchar(255) DEFAULT NULL,
  `kargo_numara_teslim` varchar(255) DEFAULT NULL,
  `urun_fiyati` varchar(255) DEFAULT NULL,
  `kargo_alici_isim` varchar(255) DEFAULT NULL,
  `kargo_takip_durumu` varchar(255) DEFAULT NULL,
  `iban_number` varchar(255) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `account_name` varchar(255) DEFAULT NULL,
  `payment_status` varchar(255) DEFAULT NULL,
  `kargo_sirketi` varchar(50) DEFAULT NULL,
  `kargo_sirketi_id` int(11) DEFAULT NULL,
  `teslimat_tipi` enum('adresli','kodlu') NOT NULL DEFAULT 'adresli',
  `kullanici_takip_no` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `lists`
--

INSERT INTO `lists` (`id`, `ilan_urun_ismi`, `ilan_kodu`, `kargo_takip_kodu`, `ilan_gorseli`, `created_at`, `updated_at`, `kargo_adres_teslim`, `kargo_numara_teslim`, `urun_fiyati`, `kargo_alici_isim`, `kargo_takip_durumu`, `iban_number`, `bank_name`, `account_name`, `payment_status`, `kargo_sirketi`, `kargo_sirketi_id`, `teslimat_tipi`, `kullanici_takip_no`) VALUES
(1032, 'HP VİCTUS | RTX 4050 6GB | AMD 8845HS | 1TB SSD | 16GB RAM |', '1330654801', 'Kargoya Verildi', 'https://i0.shbdn.com/photos/65/48/01/x5_13306548010u2.jpg', '2026-07-26 18:32:16', '2026-07-28 13:23:28', 'D10 080 462 07', '05534748118', '36000', 'Hasan Hüseyin KAYA', 'teslim_edildi', 'TR370011100000000148587740', 'Finansbank', 'Murat Bayır', 'completed', 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1033, 'PlayStation 5 dijital + dualsense edge', '1330486557', NULL, '../urun/images/PlayStation_5_dijital___dualsense_edge_1330486557.jpeg', '2026-07-26 18:37:23', NULL, 'D10 565 187 30', '05534748118', '41000', 'Erdem Demir', NULL, NULL, NULL, NULL, NULL, 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1038, 'PS5 sıfır ayarında 2 aylık cihaz', '1331024138', NULL, 'https://i0.shbdn.com/photos/02/41/38/x5_1331024138ud3.jpg', '2026-07-28 20:06:02', '2026-07-28 20:08:30', 'D12 455 816 57', '905016720617', '34000', 'Hasan Tolga Kayar', NULL, 'TR380001004020940588745002', 'Ziraat Bankası', 'Yunus uluk', 'confirmed', 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1039, 'ASUS TUF Gaming F15 (FX507VV)', '1330863102', NULL, '../urun/images/ASUS_TUF_Gaming_F15__FX507VV__1330863102.jpeg', '2026-07-28 20:32:58', '2026-07-28 21:09:23', 'D92 296 723 8', '05534748118', '54000', 'Erdem Demir', NULL, 'TR320006200023900006670416', 'Garanti BBVA', 'Şeyma Dilmaç', 'confirmed', 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1040, 'Msı Katana 17 Sınıfının En İyisi', '1330861432', NULL, '../urun/images/Msi_Katana_17_Sinifinin_En_Iyisi_1330861432.jpeg', '2026-07-28 20:34:00', NULL, 'D32 127 198 74', '05534748118', '78000', 'Erdem Demir', NULL, NULL, NULL, NULL, NULL, 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1042, 'ps5 oyun konsolu', '1331050929', NULL, 'https://i0.shbdn.com/photos/05/09/29/x5_13310509294mp.jpg', '2026-07-28 21:27:45', '2026-07-29 09:00:50', 'D30 268 317 06', '905016720617', '39000', 'Hasan Tolga Kayar', NULL, 'TR610006701000000099060347', 'Yapı Kredi', 'Mehtap yüce', 'confirmed', 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1047, 'Tüm aksesuarları ile play station 5 hasarsız az kullanılmış', '1330987994', NULL, 'https://i0.shbdn.com/photos/98/79/94/x5_1330987994h8w.jpg', '2026-07-29 10:34:50', NULL, 'D12 455 816 57', '905016720617', '50000', 'Hasan Tolga Kayar', NULL, NULL, NULL, NULL, NULL, 'Yurtiçi Kargo', 3, 'kodlu', NULL),
(1058, 'MSI Laptop', '1330812753', NULL, '../urun/images/MSI_Laptop_1330812753.jpeg', '2026-07-29 18:37:18', NULL, 'D32 127 198 74', '05534748118', '68000', 'Erdem Demir', NULL, NULL, NULL, NULL, NULL, 'Yurtiçi Kargo', 3, 'kodlu', NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `mail_log`
--

CREATE TABLE `mail_log` (
  `id` int(11) NOT NULL,
  `alici_mail` varchar(255) NOT NULL,
  `sablon_adi` varchar(255) DEFAULT NULL,
  `smtp_adi` varchar(255) DEFAULT NULL,
  `baslik` varchar(255) DEFAULT NULL,
  `durum` enum('başarılı','hata') NOT NULL,
  `hata_mesaji` text DEFAULT NULL,
  `gonderim_tarihi` datetime DEFAULT current_timestamp(),
  `ilan_kodu` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `sablonlar`
--

CREATE TABLE `sablonlar` (
  `id` int(11) NOT NULL,
  `baslik` varchar(255) NOT NULL,
  `sablon_yolu` varchar(500) NOT NULL,
  `mail_basligi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `sablonlar`
--

INSERT INTO `sablonlar` (`id`, `baslik`, `sablon_yolu`, `mail_basligi`) VALUES
(1, 'Sahibinden 1', 'sablonlar/sahibinden.html', 'Sahibinden İlanınız Satıldı!'),
(6, 'tamamlandı', 'sablonlar/custom_sablon_68f92ea57c69e0.10544343.html', 'Ürününüz Teslim Alındı – Ödemeniz Hazırlanıyor'),
(7, 'bunu kullanın', 'sablonlar/custom_sablon_6984cc448c5bc1.31015025.html', 'Satış İşleminiz İçin Onay Bekleniyor - sahibinden.com');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `smtp_ayarlar`
--

CREATE TABLE `smtp_ayarlar` (
  `id` int(11) NOT NULL,
  `baslik` varchar(255) NOT NULL,
  `smtp_host` varchar(255) NOT NULL,
  `smtp_username` varchar(255) NOT NULL,
  `smtp_password` varchar(255) NOT NULL,
  `smtp_port` int(11) NOT NULL,
  `smtp_secure` enum('tls','ssl') NOT NULL,
  `smtp_username2` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `smtp_ayarlar`
--

INSERT INTO `smtp_ayarlar` (`id`, `baslik`, `smtp_host`, `smtp_username`, `smtp_password`, `smtp_port`, `smtp_secure`, `smtp_username2`) VALUES
(7, 'Sahibinden', 'smtp.resend.com', 'resend', 're_AX7HJhEt_9u4QttsLvzCLf4rw7kxxjCVH', 465, 'ssl', NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `telegram_ayarlar`
--

CREATE TABLE `telegram_ayarlar` (
  `id` int(11) NOT NULL,
  `baslik` varchar(100) NOT NULL DEFAULT 'Varsayılan',
  `bot_token` varchar(255) NOT NULL,
  `chat_id` varchar(100) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `varsayilan` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `telegram_ayarlar`
--

INSERT INTO `telegram_ayarlar` (`id`, `baslik`, `bot_token`, `chat_id`, `aktif`, `varsayilan`, `created_at`, `updated_at`) VALUES
(1, 'grup', '8014339708:AAE2panX0R1A22sCGvLxZUHEKdsoxDvP8Jw', '-1003768694013', 1, 1, '2026-04-24 17:18:01', '2026-04-24 17:33:22');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `telegram_log`
--

CREATE TABLE `telegram_log` (
  `id` int(11) NOT NULL,
  `durum` enum('sent','failed') NOT NULL,
  `chat_id` varchar(50) DEFAULT NULL,
  `mesaj` text DEFAULT NULL,
  `hata` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `telegram_log`
--

INSERT INTO `telegram_log` (`id`, `durum`, `chat_id`, `mesaj`, `hata`, `created_at`) VALUES


-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(256) DEFAULT NULL,
  `password` mediumtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `users`
--

INSERT INTO `users` (`id`, `username`, `password`) VALUES
(1, 'admin', 'b32796d68205b768438bd57e82a9ef25d3798447c168fa26e2cc85e400d05c1a');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users_csv`
--

CREATE TABLE `users_csv` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `users_csv`
--

INSERT INTO `users_csv` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$12$SZI0BP4rYVg.fRn/yE4haOum7kjuxuziLD/Tb9emNleK4D7z1pMgi', 'admin', '2025-08-20 23:07:07'),
(15, 'pembekurye', '$2y$12$SsoJKubaMlgZD.avYAxDRuPhwy3O5YX6hvL4Wkc9An3lUIQAAoKBG', 'admin', '2026-04-24 20:41:43'),
(16, 'pembe', '$2y$12$B2cPz8oiuJ0BSsyCALXttOnE99woRHFWvWXsUaUYbdaHrLiCYiewO', 'admin', '2026-04-26 14:48:37'),
(18, 'erdemdemir', '$2y$12$ASFPD.eMl87ch1Th3sp1.uZ.Iuvb/VHwfSgiKu7sUbOq57bW/oTLG', 'admin', '2026-07-08 12:25:56'),
(19, 'tolgayılmaz', '$2y$12$BXWXxj0Qsdzaz.k/LVf.MeuB2X89sPpPO5oJHSG1faflssosAWQwK', 'admin', '2026-07-08 12:26:13');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `user_data_csv`
--

CREATE TABLE `user_data_csv` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `url` text DEFAULT NULL,
  `title` text DEFAULT NULL,
  `item_id` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `images` text DEFAULT NULL,
  `price` varchar(255) DEFAULT NULL,
  `seller` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `user_data_csv`
--

INSERT INTO `user_data_csv` (`id`, `user_id`, `url`, `title`, `item_id`, `phone`, `images`, `price`, `seller`, `created_at`) VALUES


--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `alicilar`
--
ALTER TABLE `alicilar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `alici_adresler`
--
ALTER TABLE `alici_adresler`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alici` (`alici_id`);

--
-- Tablo için indeksler `alici_kodlar`
--
ALTER TABLE `alici_kodlar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alici` (`alici_id`);

--
-- Tablo için indeksler `kargo_sirketleri`
--
ALTER TABLE `kargo_sirketleri`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `kargo_takip`
--
ALTER TABLE `kargo_takip`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `takip_kodu_unique` (`takip_kodu`),
  ADD KEY `ilan_id` (`ilan_id`),
  ADD KEY `idx_takip_kodu` (`takip_kodu`);

--
-- Tablo için indeksler `kargo_takip_hata`
--
ALTER TABLE `kargo_takip_hata`
  ADD PRIMARY KEY (`takip_kodu`);

--
-- Tablo için indeksler `lists`
--
ALTER TABLE `lists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ilan_kodu` (`ilan_kodu`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_kargo_sirketi_id` (`kargo_sirketi_id`);

--
-- Tablo için indeksler `mail_log`
--
ALTER TABLE `mail_log`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `sablonlar`
--
ALTER TABLE `sablonlar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `smtp_ayarlar`
--
ALTER TABLE `smtp_ayarlar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `telegram_ayarlar`
--
ALTER TABLE `telegram_ayarlar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `telegram_log`
--
ALTER TABLE `telegram_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_durum` (`durum`),
  ADD KEY `idx_tarih` (`created_at`);

--
-- Tablo için indeksler `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `users_csv`
--
ALTER TABLE `users_csv`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Tablo için indeksler `user_data_csv`
--
ALTER TABLE `user_data_csv`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Tablo için indeksler `ziyaretci_log`
--
ALTER TABLE `ziyaretci_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ilan_kodu` (`ilan_kodu`),
  ADD KEY `idx_ip` (`ip`),
  ADD KEY `idx_tarih` (`ziyaret_tarihi`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `alicilar`
--
ALTER TABLE `alicilar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `alici_adresler`
--
ALTER TABLE `alici_adresler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `alici_kodlar`
--
ALTER TABLE `alici_kodlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=185;

--
-- Tablo için AUTO_INCREMENT değeri `kargo_sirketleri`
--
ALTER TABLE `kargo_sirketleri`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Tablo için AUTO_INCREMENT değeri `kargo_takip`
--
ALTER TABLE `kargo_takip`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- Tablo için AUTO_INCREMENT değeri `lists`
--
ALTER TABLE `lists`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1059;

--
-- Tablo için AUTO_INCREMENT değeri `mail_log`
--
ALTER TABLE `mail_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `sablonlar`
--
ALTER TABLE `sablonlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Tablo için AUTO_INCREMENT değeri `smtp_ayarlar`
--
ALTER TABLE `smtp_ayarlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Tablo için AUTO_INCREMENT değeri `telegram_ayarlar`
--
ALTER TABLE `telegram_ayarlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `telegram_log`
--
ALTER TABLE `telegram_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=277;

--
-- Tablo için AUTO_INCREMENT değeri `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `users_csv`
--
ALTER TABLE `users_csv`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Tablo için AUTO_INCREMENT değeri `user_data_csv`
--
ALTER TABLE `user_data_csv`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5653;

--
-- Tablo için AUTO_INCREMENT değeri `ziyaretci_log`
--
ALTER TABLE `ziyaretci_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2545;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `kargo_takip`
--
ALTER TABLE `kargo_takip`
  ADD CONSTRAINT `fk_kargo_takip_ilan` FOREIGN KEY (`ilan_id`) REFERENCES `lists` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `kargo_takip_ibfk_1` FOREIGN KEY (`ilan_id`) REFERENCES `lists` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `lists`
--
ALTER TABLE `lists`
  ADD CONSTRAINT `fk_lists_kargo_sirketi` FOREIGN KEY (`kargo_sirketi_id`) REFERENCES `kargo_sirketleri` (`id`) ON DELETE SET NULL;

--
-- Tablo kısıtlamaları `user_data_csv`
--
ALTER TABLE `user_data_csv`
  ADD CONSTRAINT `user_data_csv_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users_csv` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
