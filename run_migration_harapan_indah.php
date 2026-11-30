<?php
// Script migrasi satu kali — jalankan via browser, lalu HAPUS file ini.
// Akses: https://wartegbumibahari.co.id/run_migration_harapan_indah.php?token=wbb2026migrate

if (($_GET['token'] ?? '') !== 'wbb2026migrate') {
    http_response_code(403);
    exit('Akses ditolak.');
}

require __DIR__ . '/config/koneksi.php';

$steps = [];

// Set tanggal_aktif untuk WBB Harapan Indah (id=154)
$cek = $conn->query("SELECT id_cabang, nama_cabang, tanggal_aktif FROM `cabang` WHERE id_cabang = 154");
$row = $cek ? $cek->fetch_assoc() : null;

if (!$row) {
    $steps[] = ['err', 'Cabang id=154 tidak ditemukan.'];
} elseif ($row['tanggal_aktif'] === '2026-11-27') {
    $steps[] = ['skip', "#{$row['id_cabang']} {$row['nama_cabang']} — tanggal_aktif sudah '2026-11-27', dilewati."];
} else {
    $r = $conn->query("UPDATE `cabang` SET `tanggal_aktif` = '2026-11-27' WHERE id_cabang = 154");
    if ($r) {
        $steps[] = ['ok', "SET tanggal_aktif = 2026-11-27 untuk #{$row['id_cabang']} {$row['nama_cabang']} — {$conn->affected_rows} baris diupdate."];
    } else {
        $steps[] = ['err', 'UPDATE gagal: ' . $conn->error];
    }
}

header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Migration: Harapan Indah tanggal_aktif</title>
<style>body{font-family:monospace;padding:24px;background:#0f1f16;color:#e2f3e9;}
h2{color:#2f9e5c;}.ok{color:#4ade80;}.err{color:#f87171;}.warn{color:#fbbf24;}.skip{color:#94a3b8;}
pre{background:#152a1e;padding:14px;border-radius:8px;border-left:4px solid #2f9e5c;}</style>
</head><body>
<h2>Migration: WBB Harapan Indah — tanggal_aktif</h2>
<pre><?php
foreach ($steps as [$type, $msg]) {
    $icon = $type === 'ok' ? '✓' : ($type === 'err' ? '✗' : ($type === 'warn' ? '⚠' : '—'));
    echo "<span class=\"$type\">$icon $msg</span>\n";
}
$ok = !in_array('err', array_column($steps, 0));
?></pre>
<p style="color:#94a3b8;font-size:.85rem;">
  <?= $ok ? '✓ Selesai. <strong style="color:#f87171;">Hapus file ini sekarang!</strong>' : '✗ Ada error — periksa log.' ?>
</p>
</body></html>
