-- Migration: 2026_12_23_000001_cabang_brand
-- Branding per cabang: cabang tertentu bisa punya nama brand, logo, dan label
-- kolom "Sewa Ruko" sendiri (mis. Warteg Baruna Bahari / WBB Ancol).
-- Kolom NULL = pakai default WBB ("WARTEG BUMI BAHARI", assets/img/wbb.png, "Sewa Ruko").

ALTER TABLE `cabang`
    ADD COLUMN `nama_brand` VARCHAR(100) DEFAULT NULL,
    ADD COLUMN `logo_path`  VARCHAR(255) DEFAULT NULL,
    ADD COLUMN `label_sewa` VARCHAR(60)  DEFAULT NULL;

-- WBB Ancol = Warteg Baruna Bahari. Cek dulu nama cabangnya cocok sebelum dijalankan:
--   SELECT id_cabang, nama_cabang FROM cabang WHERE nama_cabang LIKE '%ANCOL%';
UPDATE `cabang`
   SET `nama_brand` = 'WARTEG BARUNA BAHARI',
       `logo_path`  = 'assets/img/brand/baruna-bahari.png',
       `label_sewa` = 'Revenue Sewa 15%'
 WHERE `nama_cabang` LIKE '%ANCOL%';
