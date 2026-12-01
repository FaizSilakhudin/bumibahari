-- Migration: tambah kolom sewa_ruko_sumber ke revenue_sharing
-- Kolom ini menentukan ke mana sewa ruko dialokasikan di distribusi payroll:
--   'investor' (default) → masuk ke Total Bersih Investor (perilaku lama)
--   'pusat'              → masuk ke Admin Management Pusat

ALTER TABLE `revenue_sharing`
    ADD COLUMN `sewa_ruko_sumber` ENUM('investor','pusat') NOT NULL DEFAULT 'investor'
    AFTER `kasbon_keterangan`;
