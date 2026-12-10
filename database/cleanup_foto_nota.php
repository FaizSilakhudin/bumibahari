<?php
/**
 * Cleanup foto nota: hapus file fisik + NULL-kan kolom foto_nota*
 * untuk laporan yang tanggalnya > 2 bulan lalu.
 *
 * Data laporan (angka penjualan, pengeluaran, dll.) TIDAK disentuh sama sekali.
 * Kolom foto_nota_dihapus di-SET = 1 supaya halaman riwayat bisa tampilkan
 * keterangan "Foto sudah dihapus".
 *
 * Jalankan via cron aaPanel setiap bulan — contoh perintah:
 *   php /www/wwwroot/wartegbumibahari.co.id/database/cleanup_foto_nota.php
 *
 * Log tersimpan di: database/backups/cleanup_foto_nota.log
 * JANGAN akses via browser — script ini diblokir untuk request HTTP.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya bisa dijalankan via CLI/cron, bukan browser.');
}

require __DIR__ . '/../config/koneksi.php';

$upload_dir = __DIR__ . '/../uploads/nota/';
$log_file   = __DIR__ . '/backups/cleanup_foto_nota.log';
$batas      = date('Y-m-d', strtotime('-2 months'));

$log = function (string $msg) use ($log_file): void {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    file_put_contents($log_file, $line, FILE_APPEND | LOCK_EX);
    echo $line;
};

$log('=== Cleanup foto nota mulai === (hapus tanggal < ' . $batas . ')');

$st = $conn->prepare("
    SELECT id, tanggal, id_cabang,
           foto_nota1, foto_nota2, foto_nota3, foto_nota4
    FROM laporan_cabang
    WHERE tanggal < ?
      AND foto_nota_dihapus = 0
      AND (foto_nota1 IS NOT NULL OR foto_nota2 IS NOT NULL
           OR foto_nota3 IS NOT NULL OR foto_nota4 IS NOT NULL)
    ORDER BY tanggal ASC
");
$st->bind_param('s', $batas);
$st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$st->close();

$jml_laporan = count($rows);
$log("Ditemukan $jml_laporan laporan dengan foto untuk dibersihkan.");

$total_hapus  = 0;
$total_skip   = 0;
$total_gagal  = 0;

foreach ($rows as $r) {
    $id = (int) $r['id'];

    for ($i = 1; $i <= 4; $i++) {
        $fname = trim((string) ($r["foto_nota$i"] ?? ''));
        if ($fname === '') continue;

        // Blokir path traversal
        $fname = basename($fname);
        $path  = $upload_dir . $fname;

        if (!file_exists($path)) {
            $log("  Skip (file tidak ada): $fname [laporan id=$id tgl={$r['tanggal']}]");
            $total_skip++;
            continue;
        }

        if (unlink($path)) {
            $log("  Hapus: $fname [laporan id=$id tgl={$r['tanggal']}]");
            $total_hapus++;
        } else {
            $log("  GAGAL hapus: $fname [laporan id=$id]");
            $total_gagal++;
        }
    }

    // NULL-kan kolom foto dan set flag — terlepas dari berhasil tidaknya unlink,
    // supaya baris tidak dicoba lagi di run berikutnya.
    $upd = $conn->prepare("
        UPDATE laporan_cabang
        SET foto_nota1 = NULL, foto_nota2 = NULL,
            foto_nota3 = NULL, foto_nota4 = NULL,
            foto_nota_dihapus = 1
        WHERE id = ?
    ");
    $upd->bind_param('i', $id);
    $upd->execute();
    $upd->close();
}

$log("Selesai: $total_hapus file dihapus, $total_skip tidak ada, $total_gagal gagal.");
$log('=== Cleanup foto nota selesai ===');
$log('');
