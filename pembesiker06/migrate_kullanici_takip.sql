-- lists tablosuna kullanıcının girdiği kargo takip numarası için kolon
ALTER TABLE lists ADD COLUMN kullanici_takip_no VARCHAR(100) DEFAULT NULL;
