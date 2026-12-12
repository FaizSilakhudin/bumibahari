# Daftar Halaman Dashboard — Warteg Bumi Bahari

Diperbarui: 2026-12-12

---

## Admin Pusat (`admin_pusat/`)

| File | Fungsi |
|------|--------|
| `index.php` | Dashboard utama admin pusat |
| `laporan.php` | Input & lihat laporan harian |
| `rekapitulasi.php` | Rekapitulasi keuangan per periode |
| `revenue_sharing.php` | Perhitungan revenue sharing |
| `laporan_mingguan.php` | Laporan mingguan cabang |
| `data_cabang.php` | Master data cabang |
| `data_pengelola.php` | Master data pengelola |
| `data_user.php` | Manajemen user & akses |
| `data_investor.php` | Data investor |
| `data_calon_pengelola.php` | Data calon pengelola |
| `data_wa_grup.php` | Data WA grup notifikasi |
| `rangking_cabang.php` | Ranking performa cabang |
| `simulasi.php` | Simulasi keuangan |
| `kasbon_pengelola.php` | Kasbon pengelola |
| `arsip_laporan.php` | Arsip laporan lama |
| `export_laporan.php` | Export laporan ke Excel/PDF |
| `backup_laporan.php` | Backup laporan |
| `audit_log.php` | Log aktivitas user |
| `keamanan_2fa.php` | Pengaturan 2FA |
| `share_wa_grup.php` | Share laporan ke WA grup |

---

## Admin PIC (`admin_pic/`)

| File | Fungsi |
|------|--------|
| `index.php` | Dashboard utama PIC |
| `dashboard.php` | Dashboard detail PIC |
| `laporan.php` | Laporan cabang yang dikelola |
| `rekapitulasi.php` | Rekapitulasi keuangan |
| `laporan_mingguan.php` | Laporan mingguan |
| `input_laporan.php` | Input laporan harian |
| `riwayat.php` | Riwayat laporan |
| `export_laporan.php` | Export laporan |
| `backup_laporan.php` | Backup laporan |
| `share_wa_grup.php` | Share laporan ke WA grup |

---

## Admin Cabang (`admin_cabang/`)

| File | Fungsi |
|------|--------|
| `input_data.php` | Input data harian cabang |
| `riwayat.php` | Riwayat laporan cabang |
| `riwayat_nota.php` | Riwayat foto nota (auto-hapus > 2 bulan) |

---

## Investor (`investor/`)

| File | Fungsi |
|------|--------|
| `dashboard.php` | Dashboard investor |

---

## Admin Rekrutmen (`admin_rekrutmen/`)

| File | Fungsi |
|------|--------|
| `index.php` | Dashboard rekrutmen |
| `form_calon.php` | Form pendaftaran calon pengelola |
| `lihat_calon.php` | Lihat & filter data calon |
| `cetak_pdf.php` | Cetak data calon ke PDF |

---

## Root / Global

| File | Fungsi |
|------|--------|
| `index.php` | Landing page / redirect ke login |
| `login.php` | Halaman login semua role |
| `logout.php` | Logout & hapus session |
| `verify_2fa.php` | Verifikasi kode 2FA |
| `notifikasi_api.php` | API notifikasi bell |
