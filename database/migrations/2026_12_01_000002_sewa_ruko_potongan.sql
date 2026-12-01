-- Migration: tambah kolom sewa_ruko_potongan ke revenue_sharing
-- Kolom ini menyimpan nominal sewa ruko yang dialihkan (ke investor atau pusat).
-- sewa_ruko_sumber menentukan arah pengalihan, sewa_ruko_potongan adalah nominalnya.

ALTER TABLE `revenue_sharing`
    ADD COLUMN `sewa_ruko_potongan` DECIMAL(15,2) NOT NULL DEFAULT 0
    AFTER `sewa_ruko_sumber`;
