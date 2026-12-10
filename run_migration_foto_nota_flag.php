<?php
/**
 * One-time migration: tambah kolom foto_nota_dihapus ke laporan_cabang
 * Jalankan SEKALI di production, lalu hapus file ini.
 * URL: https://wartegbumibahari.co.id/run_migration_foto_nota_flag.php?token=wbb2026migrate
 */

if (($_GET['token'] ?? '') !== 'wbb2026migrate') {
    http_response_code(403);
    exit('Forbidden');
}

require __DIR__ . '/config/koneksi.php';

header('Content-Type: text/plain; charset=utf-8');

$check = $conn->query("SHOW COLUMNS FROM `laporan_cabang` LIKE 'foto_nota_dihapus'");
if ($check && $check->num_rows > 0) {
    echo "SKIP: kolom foto_nota_dihapus sudah ada di laporan_cabang.\n";
    exit;
}

$sql = "ALTER TABLE `laporan_cabang`
  ADD COLUMN `foto_nota_dihapus` TINYINT(1) NOT NULL DEFAULT 0 AFTER `foto_nota4`";

if ($conn->query($sql)) {
    echo "OK: kolom foto_nota_dihapus berhasil ditambahkan ke laporan_cabang.\n";
} else {
    http_response_code(500);
    echo "ERROR: " . $conn->error . "\n";
    exit;
}

echo "Migration selesai. Hapus file ini dari server.\n";
