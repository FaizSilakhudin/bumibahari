# Pola UI & Layout Dashboard — Warteg Bumi Bahari

Diperbarui: 2026-12-12

---

## Arsitektur Layout Global

Semua halaman dashboard menggunakan pola **App Wrapper → Sidebar + Content Area**:

```
<body>
└── <div class="app-wrapper">          ← flex container utama
    ├── <div class="topbar-mobile">    ← topbar fixed, hanya tampil di mobile
    ├── <div class="sidebar-backdrop"> ← overlay gelap saat mobile sidebar terbuka
    ├── <aside class="sidebar-container / .sidebar">  ← navigasi
    └── <div class="content">          ← area konten halaman
```

Setiap halaman memulai dengan `include 'sidebar_*.php'` yang membuka `<html>`, `<head>`, `<body>`, `<div class="app-wrapper">`, sidebar, dan `<div class="content">`. Konten halaman ditulis di bawahnya.

### Prinsip Layout

| Ukuran Layar | Mekanisme | Sidebar | Content |
|---|---|---|---|
| ≥1200px (Desktop) | `display: flex` pada `.app-wrapper` | `position: sticky; top: 0; height: 100vh` | `flex: 1` |
| 992–1199px (Tablet) | `display: flex` pada `.app-wrapper` | `position: sticky`, lebar 85px (icon-only) | `flex: 1` |
| ≤991px (Mobile) | `.app-wrapper { display: block }` | `position: fixed`, slide-in dari kiri | Full width, `padding-top: 85px` |

---

## Komponen Sidebar

### Struktur HTML Sidebar

```html
<div class="sidebar-container" id="sidebarContainer">
    <!-- Header: Logo + Nama Role -->
    <div class="sidebar-header">
        <img class="logo-wbb-img" src="../assets/img/wbb.png">
        <h5 class="sidebar-brand">
            Bumi Bahari
            <span>NAMA ROLE</span>  <!-- warna berbeda per role -->
        </h5>
    </div>

    <!-- Menu Navigasi -->
    <div class="sidebar-menu flex-grow-1">
        <nav class="nav flex-column">
            <a class="nav-link-custom [active]" href="halaman">
                <i class="bi bi-icon-name fs-5"></i>
                <span>Label Menu</span>
            </a>
            <!-- ... -->
            <a class="nav-link-custom nav-link-logout" href="../logout">
                Keluar Aplikasi
            </a>
        </nav>
    </div>
</div>
```

### Warna Sidebar per Role

| Role | Warna Sidebar | Warna Active Item | Label Role |
|------|--------------|-------------------|-----------|
| Admin Pusat | `#0f172a` (slate gelap) | Biru `#3b82f6` → `#2563eb` | — |
| Admin PIC | `#1e3a5f` → `#12233a` (biru tua) | Biru `#2563eb` → `#1d4ed8` | Warna biru muda `#60a5fa` |
| Admin Cabang | `#093922` → `#052415` (hijau tua) | Hijau `#198754` → `#146c43` | Kuning `#ffca2c` |
| Investor | `#4a1d5c` → `#2e0f3a` (ungu tua) | Oranye `#d97706` → `#b45309` | Kuning `#fbbf24` |
| Admin Rekrutmen | `#0f766e` → `#042f2e` (teal tua) | Teal `#0d9488` → `#0f766e` | Teal muda `#5eead4` |

### State Menu Item

| State | Tampilan |
|-------|---------|
| Default | Teks redup, transparan |
| Hover | Teks putih, background subtle, geser kanan 4px |
| Active | Teks putih, gradient berwarna, shadow |
| Logout | Border kuning tipis → hover merah |

---

## Responsivitas

Semua sidebar menggunakan 3 breakpoint yang sama:

| Breakpoint | Lebar Sidebar | Perilaku |
|-----------|--------------|---------|
| `≥ 1200px` (Desktop) | 275px | Sidebar selalu tampil, label teks penuh |
| `992–1199px` (Tablet) | 85px | Icon only — label teks disembunyikan |
| `< 992px` (Mobile) | 280px | Sidebar tersembunyi di kiri, muncul dengan toggle |

**Mobile behavior:**
- Topbar tetap muncul di atas (tinggi 65px), berisi logo + tombol hamburger (`bi-list`)
- Sidebar slide-in dari kiri dengan `transform: translateX(-100%)` → `translateX(0)`
- Backdrop gelap `rgba(0,0,0,0.5)` menutup konten saat sidebar terbuka
- Klik backdrop atau tombol `×` menutup sidebar

---

## Perbedaan Implementasi Sidebar: Pusat vs Role Lain

Admin Pusat menggunakan struktur yang sedikit berbeda:

| Aspek | Admin Pusat | PIC / Cabang / Investor / Rekrutmen |
|-------|-------------|-------------------------------------|
| Wrapper class | `.sidebar` | `.sidebar-container` |
| Lebar desktop | 260px | 275px |
| Menu section header | Ada (`<div class="nav-section">`) | Tidak ada |
| Responsive breakpoint | `max-width: 768px` | `max-width: 991.98px` |
| Notifikasi bell | Ada (`config/notifikasi_bell.php`) | PIC ada, Cabang tidak |
| Grup menu | Ya (Menu Utama, Laporan, Sistem) | Tidak |

---

## Pola Halaman Konten

### Page Header (Judul Halaman)
```html
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Judul Halaman</h4>
        <p class="text-muted mb-0 small">Deskripsi singkat</p>
    </div>
    <div><!-- Tombol aksi / filter --></div>
</div>
```

### Filter Periode
Halaman laporan/rekapitulasi selalu menyediakan filter bulan & tahun via `$_GET`:
```php
$sel_tahun = (int) ($_GET['tahun'] ?? date('Y'));
$sel_bulan = (int) ($_GET['bulan'] ?? date('m'));
```

### Pola Komponen Konten Umum

| Komponen | Kapan Dipakai |
|----------|--------------|
| **KPI Cards** (Bootstrap `.card`, grid 3–4 kolom) | Dashboard utama, ringkasan angka keuangan |
| **Tabel Bootstrap** (`table-hover`, `table-striped`) | List data, laporan harian, riwayat |
| **Modal Bootstrap** | Form tambah/edit data, konfirmasi hapus |
| **Alert Bootstrap** | Flash message sukses/error |
| **Filter Form** | Dropdown bulan/tahun, cabang, investor |
| **Pagination** | List panjang (config dari `config/pagination.php`) |
| **Badge** | Status laporan (lengkap, menunggu, dll) |

---

## Stack Teknologi Frontend

| Library | Versi | CDN |
|---------|-------|-----|
| Bootstrap CSS | 5.3.3 | jsdelivr |
| Bootstrap Icons | 1.11.3 | jsdelivr |
| Google Fonts — Inter | 400/500/600/700 | fonts.googleapis.com |
| Bootstrap JS | 5.3.3 | jsdelivr (dimuat di akhir body) |

Font utama: **Inter** (sans-serif). Background konten: `#f4f7f6` atau `#f8fafc`.

---

## Proteksi Halaman

Setiap sidebar.php memvalidasi session role di baris pertama:

```php
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'NAMA_ROLE') {
    header("Location: ../login");
    exit;
}
```

Redirect tanpa `.php` — server dikonfigurasi untuk URL tanpa ekstensi.

---

## Deteksi Menu Aktif

Semua sidebar menggunakan auto-detect berdasarkan nama file:

```php
$current_page = basename($_SERVER['PHP_SELF'], ".php");
// Lalu di tiap link:
class="nav-link-custom <?=($current_page=='nama_file')?'active':''?>"
```
