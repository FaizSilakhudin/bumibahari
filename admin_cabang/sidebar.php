<?php
if(!isset($_SESSION['role']) || $_SESSION['role']!= 'cabang'){
    header("Location:../login");
    exit;
}
$current_page = basename($_SERVER['PHP_SELF'], ".php");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMC-WBB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background-color: #f4f7f6; overflow-x: hidden; margin: 0; }

        /* ── WRAPPER UTAMA ── */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
            position: relative;
        }

        /* ── SIDEBAR ── */
        .sidebar-container {
            display: flex;
            flex-direction: column;
            background: linear-gradient(135deg, #093922 0%, #052415 100%);
            box-shadow: 5px 0 25px rgba(5, 36, 21, 0.15);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1040;
        }

        /* ── AREA KONTEN ── */
        .content {
            flex: 1;
            min-width: 0;
            overflow-x: hidden;
        }

        /* ── DESKTOP ≥1200px ── */
        @media (min-width: 1200px) {
            .sidebar-container {
                width: 275px;
                height: 100vh;
                position: sticky;
                top: 0;
                flex-shrink: 0;
                overflow-y: auto;
            }
            .content { padding: 40px 35px; }
            .topbar-mobile, .btn-close-sidebar { display: none !important; }
        }

        /* ── TABLET 992–1199px (Icon-only) ── */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .sidebar-container {
                width: 85px;
                height: 100vh;
                position: sticky;
                top: 0;
                flex-shrink: 0;
                overflow-y: auto;
            }
            .sidebar-container .sidebar-brand,
            .sidebar-container .nav-link-custom span { display: none; }
            .sidebar-container .sidebar-header { justify-content: center !important; padding: 25px 0; }
            .sidebar-container .nav-link-custom { justify-content: center; padding: 14px 0; gap: 0; }
            .sidebar-container .nav-link-custom i { font-size: 1.4rem !important; }
            .content { padding: 30px 20px; }
            .topbar-mobile, .btn-close-sidebar { display: none !important; }
        }

        /* ── MOBILE ≤991px ── */
        @media (max-width: 991.98px) {
            .app-wrapper { display: block; }
            .sidebar-container {
                position: fixed;
                top: 0; left: 0;
                width: 280px;
                height: 100vh;
                transform: translateX(-100%);
            }
            .sidebar-container.show { transform: translateX(0); }
            .content { padding: 20px; padding-top: 85px; }
            .topbar-mobile {
                position: fixed;
                top: 0; left: 0; right: 0;
                height: 65px;
                background: linear-gradient(135deg, #093922 0%, #052415 100%);
                display: flex;
                align-items: center;
                padding: 0 20px;
                z-index: 1030;
                box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            }
        }

        /* ── BRANDING ── */
        .sidebar-header {
            padding: 30px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .logo-wbb-img {
            height: 45px; width: auto; max-width: 45px;
            object-fit: contain;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.35));
            flex-shrink: 0;
        }
        .sidebar-brand {
            color: #ffffff;
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: 0.3px;
            line-height: 1.2;
            margin: 0;
        }

        /* ── NAV LINKS ── */
        .sidebar-menu { padding: 25px 16px; }
        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            color: rgba(163, 207, 187, 0.8);
            font-weight: 500;
            font-size: 0.95rem;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.2s ease;
            margin-bottom: 10px;
            cursor: pointer;
        }
        .nav-link-custom:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
            transform: translateX(4px);
        }
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .nav-link-custom:hover { transform: scale(1.08); }
        }
        .nav-link-custom.active {
            color: #ffffff;
            background: linear-gradient(135deg, #198754 0%, #146c43 100%);
            box-shadow: 0 8px 20px rgba(25, 135, 84, 0.35);
            font-weight: 600;
        }
        .nav-link-logout {
            color: #ffca2c;
            border: 1px solid rgba(255, 202, 44, 0.15);
            background: rgba(255, 202, 44, 0.02);
            margin-top: 30px;
        }
        .nav-link-logout:hover {
            color: #ffffff;
            background: linear-gradient(135deg, #dc3545 0%, #bb2d3b 100%);
            border-color: transparent;
            box-shadow: 0 8px 20px rgba(220, 53, 69, 0.3);
            transform: none;
        }

        /* ── BACKDROP MOBILE ── */
        .sidebar-backdrop {
            position: fixed;
            top: 0; left: 0;
            width: 100vw; height: 100vh;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1035;
            display: none; opacity: 0;
            transition: opacity 0.3s ease;
        }
        .sidebar-backdrop.show { display: block; opacity: 1; }

        /* ── SCROLLBAR SIDEBAR ── */
        .sidebar-container::-webkit-scrollbar { width: 4px; }
        .sidebar-container::-webkit-scrollbar-track { background: transparent; }
        .sidebar-container::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }
    </style>
</head>
<body>
<?php $__brand = brand_cabang($conn, (int) ($_SESSION['id_cabang'] ?? 0)); ?>
<div class="app-wrapper">

    <!-- Topbar Mobile -->
    <div class="topbar-mobile justify-content-between align-items-center d-flex d-lg-none">
        <div class="d-flex align-items-center gap-2">
            <img src="../<?= h($__brand['logo']) ?>?v=2" alt="Logo" class="logo-wbb-img" style="height:36px;max-width:36px;"
                 onerror="this.style.display='none';this.parentNode.insertAdjacentHTML('beforeend','<i class=\'bi bi-shop text-success fs-6\'></i>')">
            <span class="text-white fw-bold" style="font-size:0.95rem;letter-spacing:0.5px;"><?= $__brand['custom'] ? h(ucwords(strtolower($__brand['nama']))) : 'Warteg Bumi Bahari' ?></span>
        </div>
        <button class="btn border-0 p-2" type="button" onclick="toggleSidebar()"
                style="background:rgba(255,255,255,0.12);border-radius:10px;">
            <i class="bi bi-list fs-4 text-white"></i>
        </button>
    </div>

    <!-- Backdrop Mobile -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar-container" id="sidebarContainer">
        <div class="sidebar-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <img id="logoWWB" src="../<?= h($__brand['logo']) ?>?v=2" alt="Logo WBB" class="logo-wbb-img"
                     onerror="this.style.display='none';this.parentNode.insertAdjacentHTML('beforeend','<i class=\'bi bi-shop text-dark fs-5\'></i>')">
                <h5 class="sidebar-brand">
                    Bumi Bahari
                    <span style="color:#ffca2c;font-size:0.75rem;font-weight:500;text-transform:uppercase;margin-top:2px;letter-spacing:1px;display:block;">Admin Cabang</span>
                </h5>
            </div>
            <button type="button" class="btn-close btn-close-white btn-close-sidebar" onclick="toggleSidebar()"></button>
        </div>

        <div class="sidebar-menu flex-grow-1">
            <nav class="nav flex-column">
                <a class="nav-link-custom <?=($current_page=='input_data')?'active':''?>" href="input_data">
                    <i class="bi bi-camera fs-5"></i>
                    <span>Kirim Nota Harian</span>
                </a>
                <a class="nav-link-custom <?=($current_page=='riwayat')?'active':''?>" href="riwayat">
                    <i class="bi bi-clock-history fs-5"></i>
                    <span>Riwayat Laporan</span>
                </a>
                <a class="nav-link-custom <?=($current_page=='riwayat_nota')?'active':''?>" href="riwayat_nota">
                    <i class="bi bi-images fs-5"></i>
                    <span>Riwayat Nota</span>
                </a>
                <a class="nav-link-custom nav-link-logout" href="../logout">
                    <i class="bi bi-box-arrow-right fs-5"></i>
                    <span>Keluar Aplikasi</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Area Konten Utama -->
    <div class="content">

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebarContainer');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar.classList.contains('show')) {
        sidebar.classList.remove('show');
        backdrop.classList.remove('show');
        setTimeout(() => { backdrop.style.display = 'none'; }, 300);
    } else {
        backdrop.style.display = 'block';
        setTimeout(() => { sidebar.classList.add('show'); backdrop.classList.add('show'); }, 10);
    }
}
</script>
