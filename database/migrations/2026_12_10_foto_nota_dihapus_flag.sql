-- Migration: tambah flag foto_nota_dihapus ke laporan_cabang
-- Kolom ini di-SET = 1 oleh cleanup_foto_nota.php saat file foto dihapus,
-- supaya halaman riwayat bisa membedakan "belum pernah foto" vs "foto sudah dihapus".
ALTER TABLE `laporan_cabang`
  ADD COLUMN `foto_nota_dihapus` TINYINT(1) NOT NULL DEFAULT 0 AFTER `foto_nota4`;
