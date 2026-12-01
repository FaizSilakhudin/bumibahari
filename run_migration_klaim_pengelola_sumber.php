<?php
/**
 * One-time migration: tambah nilai 'pengelola' ke enum sumber_dana di klaim_bulanan
 * Jalankan SEKALI di production, lalu hapus file ini.
 * URL: https://wartegbumibahari.co.id/run_migration_klaim_pengelola_sumber.php?token=wbb2026migrate
 */

if (($_GET['token'] ?? '') !== 'wbb2026migrate') {
    http_response_code(403);
    exit('Forbidden');
}

require __DIR__ . '/config/koneksi.php';

header('Content-Type: text/plain; charset=utf-8');

// Cek apakah 'pengelola' sudah ada di enum
$check = $conn->query("SHOW COLUMNS FROM `klaim_bulanan` LIKE 'sumber_dana'");
$col = $check ? $check->fetch_assoc() : null;
if ($col && strpos($col['Type'] ?? '', 'pengelola') !== false) {
    echo "SKIP: nilai 'pengelola' sudah ada di enum sumber_dana.\n";
    exit;
}

$sql = "ALTER TABLE `klaim_bulanan`
    MODIFY COLUMN `sumber_dana` ENUM('investor','warung','pusat','ruko','pengelola') NOT NULL DEFAULT 'warung'";

if ($conn->query($sql)) {
    echo "OK: nilai 'pengelola' berhasil ditambahkan ke enum sumber_dana di klaim_bulanan.\n";
} else {
    http_response_code(500);
    echo "ERROR: " . $conn->error . "\n";
    exit;
}

echo "Migration selesai. Hapus file ini dari server.\n";
