<?php
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'pusat'){
    header("Location: ../login");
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
        :root {
            --sidebar-bg: #0f172a;
            --sidebar-hover: rgba(59, 130, 246, 0.15);
            --sidebar-active: linear-gradient(90deg, #3b82f6 0%, #2563eb 100%);
            --text-muted-sidebar: #94a3b8;
            --content-bg: #f8fafc;
        }

        * { font-family: 'Inter', sans-serif; }
        body { background: var(--content-bg); overflow-x: hidden; margin: 0; }

        /* ── WRAPPER UTAMA ── */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
            position: relative;
        }

        /* ── SIDEBAR ── */
        .sidebar {
            display: flex;
            flex-direction: column;
            background: var(--sidebar-bg);
            border-right: 1px solid rgba(255,255,255,0.05);
            transition: all 0.3s ease;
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
            .sidebar {
                width: 260px;
                height: 100vh;
                position: sticky;
                top: 0;
                flex-shrink: 0;
                overflow-y: auto;
            }
            .content { padding: 32px; }
            .topbar-mobile { display: none !important; }
        }

        /* ── TABLET 992–1199px (Icon-only) ── */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .sidebar {
                width: 72px;
                height: 100vh;
                position: sticky;
                top: 0;
                flex-shrink: 0;
                overflow-y: auto;
            }
            .sidebar .sidebar-brand-text,
            .sidebar .nav-link span,
            .sidebar .nav-section { display: none; }
            .sidebar .sidebar-brand { justify-content: center; padding: 20px 0; }
            .sidebar .nav-link { justify-content: center; padding: 14px 0; gap: 0; }
            .sidebar .nav-link i { font-size: 1.3rem !important; width: auto; }
            .content { padding: 24px 16px; }
            .topbar-mobile { display: none !important; }
        }

        /* ── MOBILE ≤991px ── */
        @media (max-width: 991.98px) {
            .app-wrapper { display: block; }
            .sidebar {
                position: fixed;
                top: 0; left: 0;
                width: 280px;
                height: 100vh;
                transform: translateX(-100%);
            }
            .sidebar.show { transform: translateX(0); }
            .content { padding: 20px 16px; padding-top: 85px; }
            .topbar-mobile {
                position: fixed;
                top: 0; left: 0; right: 0;
                height: 65px;
                background: var(--sidebar-bg);
                display: flex;
                align-items: center;
                padding: 0 20px;
                z-index: 1030;
                box-shadow: 0 4px 15px rgba(0,0,0,0.2);
                border-bottom: 1px solid rgba(255,255,255,0.05);
            }
        }

        /* ── BRANDING ── */
        .sidebar-brand {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-brand img {
            max-height: 40px;
            object-fit: contain;
            filter: drop-shadow(0 4px 10px rgba(0,0,0,0.35));
            flex-shrink: 0;
        }
        .sidebar-brand-text h5 {
            font-weight: 700;
            font-size: 16px;
            letter-spacing: -0.3px;
            color: #fff;
            margin: 0;
            line-height: 1.2;
        }
        .sidebar-brand-text small {
            color: var(--text-muted-sidebar);
            font-size: 11px;
        }

        /* ── GRUP MENU ── */
        .nav-section {
            padding: 16px 20px 6px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: var(--text-muted-sidebar);
        }

        /* ── NAV LINKS ── */
        .nav-link {
            color: var(--text-muted-sidebar);
            padding: 11px 16px;
            margin: 2px 10px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 11px;
            transition: all 0.2s ease;
        }
        .nav-link i {
            font-size: 17px;
            width: 22px;
            flex-shrink: 0;
        }
        .nav-link:hover {
            color: #fff;
            background: var(--sidebar-hover);
            transform: translateX(3px);
        }
        .nav-link.active {
            color: #fff;
            background: var(--sidebar-active);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        /* ── LOGOUT ── */
        .logout-link {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.05);
            padding: 12px 0 8px;
        }
        .logout-link .nav-link { color: #f87171; }
        .logout-link .nav-link:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            transform: none;
        }

        /* ── BACKDROP MOBILE ── */
        .sidebar-backdrop {
            position: fixed;
            top: 0; left: 0;
            width: 100vw; height: 100vh;
            background-color: rgba(0, 0, 0, 0.55);
            z-index: 1035;
            display: none; opacity: 0;
            transition: opacity 0.3s ease;
        }
        .sidebar-backdrop.show { display: block; opacity: 1; }

        /* ── SCROLLBAR SIDEBAR ── */
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: transparent; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }
        .sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.2); }
    </style>
</head>
<body>
<div class="app-wrapper">

    <!-- Topbar Mobile -->
    <div class="topbar-mobile justify-content-between align-items-center d-flex d-lg-none">
        <div class="d-flex align-items-center gap-2">
            <img src="../assets/img/wbb.png?v=2" alt="Logo" style="height:36px;object-fit:contain;filter:drop-shadow(0 2px 6px rgba(0,0,0,0.4));"
                 onerror="this.style.display='none'">
            <span class="text-white fw-bold" style="font-size:0.95rem;letter-spacing:0.3px;">Warteg Bumi Bahari</span>
        </div>
        <button class="btn border-0 p-2" type="button" onclick="toggleSidebar()"
                style="background:rgba(255,255,255,0.1);border-radius:10px;">
            <i class="bi bi-list fs-4 text-white"></i>
        </button>
    </div>

    <!-- Backdrop Mobile -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar d-flex flex-column" id="sidebarContainer">
        <div class="sidebar-brand">
            <img id="logoWWB" src="../assets/img/wbb.png?v=2" alt="Logo WBB"
                 onerror="this.style.display='none'">
            <div class="sidebar-brand-text">
                <h5>Warteg Bumi Bahari</h5>
                <small>Sistem Informasi Manajemen Cabang</small>
            </div>
        </div>

        <ul class="nav flex-column flex-grow-1">
            <div class="nav-section">Menu Utama</div>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='index')?'active':''?>" href="index">
                    <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='data_user')?'active':''?>" href="data_user">
                    <i class="bi bi-person-gear"></i> <span>Data User</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='data_cabang')?'active':''?>" href="data_cabang">
                    <i class="bi bi-buildings-fill"></i> <span>Data Cabang</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='data_pengelola')?'active':''?>" href="data_pengelola">
                    <i class="bi bi-people-fill"></i> <span>Data Pengelola</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='data_investor')?'active':''?>" href="data_investor">
                    <i class="bi bi-person-badge-fill"></i> <span>Data Investor</span>
                </a>
            </li>

            <div class="nav-section">Laporan</div>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='laporan')?'active':''?>" href="laporan">
                    <i class="bi bi-file-earmark-text-fill"></i> <span>Laporan Harian</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='laporan_mingguan')?'active':''?>" href="laporan_mingguan">
                    <i class="bi bi-calendar-week-fill"></i> <span>Laporan Mingguan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='rekapitulasi')?'active':''?>" href="rekapitulasi">
                    <i class="bi bi-graph-up-arrow"></i> <span>Rekapitulasi</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='share_wa_grup' || $current_page=='data_wa_grup')?'active':''?>" href="share_wa_grup">
                    <i class="bi bi-whatsapp"></i> <span>Share WA Group</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='revenue_sharing')?'active':''?>" href="revenue_sharing">
                    <i class="bi bi-cash-stack"></i> <span>Revenue Sharing</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='rangking_cabang')?'active':''?>" href="rangking_cabang">
                    <i class="bi bi-trophy-fill"></i> <span>Ranking Cabang</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='backup_laporan')?'active':''?>" href="backup_laporan">
                    <i class="bi bi-life-preserver"></i> <span>Backup Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='data_calon_pengelola')?'active':''?>" href="data_calon_pengelola">
                    <i class="bi bi-person-lines-fill"></i> <span>Calon Pengelola</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='kasbon_pengelola')?'active':''?>" href="kasbon_pengelola">
                    <i class="bi bi-cash-coin"></i> <span>Kasbon Pengelola</span>
                </a>
            </li>

            <div class="nav-section">Sistem</div>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='simulasi')?'active':''?>" href="simulasi">
                    <i class="bi bi-calculator-fill"></i> <span>Simulasi Pendapatan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='audit_log')?'active':''?>" href="audit_log">
                    <i class="bi bi-shield-lock-fill"></i> <span>Log Aktivitas</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='arsip_laporan')?'active':''?>" href="arsip_laporan">
                    <i class="bi bi-archive-fill"></i> <span>Arsip Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?=($current_page=='keamanan_2fa')?'active':''?>" href="keamanan_2fa">
                    <i class="bi bi-lock-fill"></i> <span>Keamanan (2FA)</span>
                </a>
            </li>
        </ul>

        <div class="logout-link">
            <a class="nav-link" href="../logout">
                <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Area Konten Utama -->
    <div class="content">

<?php include '../config/notifikasi_bell.php'; ?>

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
