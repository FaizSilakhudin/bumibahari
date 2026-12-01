-- Migration: tambah nilai 'pengelola' ke enum sumber_dana di klaim_bulanan
-- Nominal 'pengelola' memotong Net Profit dan dikembalikan ke sisi pengelola
-- (menambah Net Profit Pengelola di distribusi revenue sharing).

ALTER TABLE `klaim_bulanan`
    MODIFY COLUMN `sumber_dana` ENUM('investor','warung','pusat','ruko','pengelola') NOT NULL DEFAULT 'warung';
