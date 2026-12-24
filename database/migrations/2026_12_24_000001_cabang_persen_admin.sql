-- Migration: 2026_12_24_000001_cabang_persen_admin
-- Persentase Admin Fee Management per cabang. NULL = default 3%.
-- WBB Ancol (Warteg Baruna Bahari) memakai 5%.

ALTER TABLE `cabang`
    ADD COLUMN `persen_admin` DECIMAL(5,2) DEFAULT NULL;

UPDATE `cabang` SET `persen_admin` = 5.00 WHERE `nama_cabang` LIKE '%ANCOL%';
