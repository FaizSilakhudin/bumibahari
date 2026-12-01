<?php
/**
 * One-time migration: tambah kolom sewa_ruko_sumber ke revenue_sharing
 * Jalankan SEKALI di production, lalu hapus file ini.
 * URL: https://wartegbumibahari.co.id/run_migration_sewa_ruko_sumber.php?token=wbb2026migrate
 */

if (($_GET['token'] ?? '') !== 'wbb2026migrate') {
    http_response_code(403);
    exit('Forbidden');
}

require __DIR__ . '/config/koneksi.php';

header('Content-Type: text/plain; charset=utf-8');

$steps = [];

// Cek apakah kolom sudah ada
$check = $conn->query("SHOW COLUMNS FROM `revenue_sharing` LIKE 'sewa_ruko_sumber'");
if ($check && $check->num_rows > 0) {
    echo "SKIP: kolom sewa_ruko_sumber sudah ada di revenue_sharing.\n";
    exit;
}

$sql = "ALTER TABLE `revenue_sharing`
    ADD COLUMN `sewa_ruko_sumber` ENUM('investor','pusat') NOT NULL DEFAULT 'investor'
    AFTER `kasbon_keterangan`";

if ($conn->query($sql)) {
    echo "OK: kolom sewa_ruko_sumber berhasil ditambahkan ke revenue_sharing.\n";
} else {
    http_response_code(500);
    echo "ERROR: " . $conn->error . "\n";
    exit;
}

echo "Migration selesai. Hapus file ini dari server.\n";
