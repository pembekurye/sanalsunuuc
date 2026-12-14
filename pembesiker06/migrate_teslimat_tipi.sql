-- lists tablosuna teslimat_tipi sütunu ekle
-- Değerler: 'adresli' veya 'kodlu'
ALTER TABLE lists ADD COLUMN teslimat_tipi ENUM('adresli', 'kodlu') NOT NULL DEFAULT 'adresli';
