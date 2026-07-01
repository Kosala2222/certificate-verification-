<?php
/**
 * CPSTL Certificate Verification System
 * Admin Layout Header — Full-Page Premium Design
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_admin_login();

$current_page = basename($_SERVER['PHP_SELF']);

// RBAC restrictions
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'User') {
    $allowed_pages = ['trainees.php', 'certificates.php', 'print_cert.php', 'logout.php', 'unauthorized.php'];
    if (!in_array($current_page, $allowed_pages)) {
        header("Location: unauthorized.php");
        exit;
    }
}

$csrf_token = generate_csrf_token();
$admin_role = $_SESSION['admin_role'] ?? 'Admin';
$admin_name = $_SESSION['admin_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? escape($page_title) . " — " : ""; ?>CPSTL Admin Panel</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --cpstl-red: #dc2626;
            --cpstl-red-dark: #b91c1c;
            --cpstl-red-light: #fef2f2;
            --sidebar-width: 280px;
            --sidebar-collapsed: 72px;
            --topbar-height: 64px;
            --font: 'Outfit', sans-serif;
            --bg: #f1f5f9;
            --sidebar-bg: #111827;
            --sidebar-text: #9ca3af;
            --sidebar-active: #ffffff;
            --sidebar-hover-bg: rgba(255,255,255,0.06);
            --sidebar-active-bg: rgba(220,38,38,0.18);
            --sidebar-border: rgba(255,255,255,0.06);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            height: 100%;
            font-family: var(--font);
            background: var(--bg);
            color: #1f2937;
            overflow: hidden;
        }

        /* ─── Layout Shell ──────────────────────────────────────── */
        #shell {
            display: flex;
            height: 100vh;
            width: 100vw;
        }

        /* ─── Sidebar ───────────────────────────────────────────── */
        #sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: width 0.28s cubic-bezier(.4,0,.2,1);
            overflow: hidden;
            z-index: 100;
        }

        #shell.sidebar-collapsed #sidebar {
            width: var(--sidebar-collapsed);
        }

        /* Brand */
        .sb-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 20px;
            height: var(--topbar-height);
            border-bottom: 1px solid var(--sidebar-border);
            flex-shrink: 0;
            text-decoration: none;
            overflow: hidden;
        }

        .sb-brand-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: hidden;
        }

        .sb-brand-icon img {
            width: 36px;
            height: 36px;
            object-fit: contain;
        }

        .sb-brand-text {
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .sb-brand-text strong {
            display: block;
            font-size: 0.72rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.2;
            letter-spacing: -0.2px;
            white-space: normal;
            word-break: break-word;
        }
        .sb-brand-text span {
            display: block;
            font-size: 0.58rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            color: var(--sidebar-text);
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* Nav */
        .sb-nav {
            flex: 1;
            overflow-y: auto;
            padding: 16px 0;
        }

        .sb-nav::-webkit-scrollbar { width: 4px; }
        .sb-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }

        .sb-section-label {
            font-size: 0.6rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.25);
            padding: 12px 20px 6px;
            white-space: nowrap;
            overflow: hidden;
        }

        #shell.sidebar-collapsed .sb-section-label { visibility: hidden; }

        .sb-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 10px 20px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            border-left: 3px solid transparent;
            transition: all 0.18s ease;
            white-space: nowrap;
            overflow: hidden;
            border-radius: 0;
            margin: 1px 0;
        }

        .sb-item i {
            font-size: 1.1rem;
            flex-shrink: 0;
            width: 20px;
            text-align: center;
            transition: color 0.18s;
        }

        .sb-item:hover {
            color: #fff;
            background: var(--sidebar-hover-bg);
            border-left-color: rgba(220,38,38,0.5);
        }

        .sb-item.active {
            color: #fff;
            background: var(--sidebar-active-bg);
            border-left-color: var(--cpstl-red);
        }

        .sb-item.active i { color: var(--cpstl-red); }

        .sb-item-label { overflow: hidden; }

        /* Sidebar divider */
        .sb-divider {
            height: 1px;
            background: var(--sidebar-border);
            margin: 10px 16px;
        }

        /* Footer user info */
        .sb-user {
            padding: 14px 20px;
            border-top: 1px solid var(--sidebar-border);
            background: rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 12px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .sb-user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--cpstl-red);
            color: #fff;
            font-weight: 800;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .sb-user-info { overflow: hidden; }
        .sb-user-name {
            font-size: 0.82rem;
            font-weight: 700;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sb-user-role {
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--sidebar-text);
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        /* ─── Main Area ─────────────────────────────────────────── */
        #main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            min-width: 0;
        }

        /* ─── Top Bar ───────────────────────────────────────────── */
        #topbar {
            height: var(--topbar-height);
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            padding: 0 28px;
            gap: 16px;
            flex-shrink: 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        .tb-toggle {
            border: none;
            background: none;
            cursor: pointer;
            color: #6b7280;
            font-size: 1.25rem;
            padding: 6px;
            border-radius: 8px;
            transition: all 0.18s;
            display: flex;
            align-items: center;
        }
        .tb-toggle:hover { background: #f3f4f6; color: #111827; }

        .tb-page-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: #374151;
        }

        .tb-org {
            font-size: 0.8rem;
            color: #9ca3af;
            font-weight: 500;
            margin-left: 4px;
        }

        .tb-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .tb-user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 12px 6px 6px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 50px;
        }

        .tb-user-chip-avatar {
            width: 30px;
            height: 30px;
            background: var(--cpstl-red);
            color: #fff;
            font-weight: 800;
            font-size: 0.75rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .tb-user-chip-name {
            font-size: 0.82rem;
            font-weight: 700;
            color: #374151;
            max-width: 180px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .tb-role-badge {
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            padding: 2px 8px;
            border-radius: 20px;
            text-transform: uppercase;
        }

        .role-super { background: #fef2f2; color: var(--cpstl-red); border: 1px solid #fecaca; }
        .role-admin { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
        .role-user  { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }

        .btn-signout {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border: 1px solid #fca5a5;
            background: #fff;
            color: var(--cpstl-red);
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.18s;
            white-space: nowrap;
        }
        .btn-signout:hover {
            background: var(--cpstl-red);
            color: #fff;
            border-color: var(--cpstl-red);
        }

        /* ─── Content Area ──────────────────────────────────────── */
        #content {
            flex: 1;
            overflow-y: auto;
            padding: 32px 36px;
        }

        #content::-webkit-scrollbar { width: 6px; }
        #content::-webkit-scrollbar-track { background: var(--bg); }
        #content::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        #content::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* ─── Responsive ────────────────────────────────────────── */
        @media (max-width: 900px) {
            #sidebar {
                position: absolute;
                height: 100%;
                z-index: 200;
                width: var(--sidebar-width) !important;
                transform: translateX(-100%);
                transition: transform 0.28s cubic-bezier(.4,0,.2,1);
            }
            #shell.mobile-open #sidebar {
                transform: translateX(0);
            }
            #mobile-overlay {
                display: none;
                position: absolute;
                inset: 0;
                background: rgba(0,0,0,0.4);
                z-index: 150;
            }
            #shell.mobile-open #mobile-overlay {
                display: block;
            }
        }
    </style>
</head>
<body>
<div id="shell">

    <!-- ═══════ SIDEBAR ═══════════════════════════════════════════ -->
    <nav id="sidebar">

        <!-- Brand -->
        <a href="index.php" class="sb-brand">
            <div class="sb-brand-icon">
                <img src="../public/assets/images/cpstl.png" alt="Ceylon Petroleum Storage Terminals Limited">
            </div>
            <div class="sb-brand-text">
                <strong>Ceylon Petroleum Storage Terminals Limited</strong>
                <span>Admin Portal</span>
            </div>
        </a>

        <!-- Navigation -->
        <div class="sb-nav">
            <?php if ($admin_role !== 'User'): ?>
                <div class="sb-section-label">Overview</div>
                <a href="index.php" class="sb-item <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span class="sb-item-label">Dashboard</span>
                </a>
            <?php endif; ?>

            <div class="sb-section-label">Registry</div>
            <a href="trainees.php" class="sb-item <?php echo ($current_page == 'trainees.php') ? 'active' : ''; ?>">
                <i class="bi bi-people-fill"></i>
                <span class="sb-item-label">Trainees</span>
            </a>
            <a href="certificates.php" class="sb-item <?php echo ($current_page == 'certificates.php') ? 'active' : ''; ?>">
                <i class="bi bi-patch-check-fill"></i>
                <span class="sb-item-label">Certificates</span>
            </a>

            <?php if ($admin_role !== 'User'): ?>
                <div class="sb-section-label">Reports</div>
                <a href="verifications.php" class="sb-item <?php echo ($current_page == 'verifications.php') ? 'active' : ''; ?>">
                    <i class="bi bi-journal-text"></i>
                    <span class="sb-item-label">Verification Logs</span>
                </a>
                <a href="audit_logs.php" class="sb-item <?php echo ($current_page == 'audit_logs.php') ? 'active' : ''; ?>">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span class="sb-item-label">Audit Logs</span>
                </a>
            <?php endif; ?>

            <?php if ($admin_role === 'Super Admin'): ?>
                <div class="sb-section-label">System</div>
                <a href="admins.php" class="sb-item <?php echo ($current_page == 'admins.php') ? 'active' : ''; ?>">
                    <i class="bi bi-person-gear"></i>
                    <span class="sb-item-label">Manage Admins</span>
                </a>
            <?php endif; ?>

            <div class="sb-divider"></div>
            <a href="logout.php" class="sb-item" style="color:#f87171;">
                <i class="bi bi-box-arrow-right"></i>
                <span class="sb-item-label">Sign Out</span>
            </a>
        </div>

        <!-- User chip at bottom -->
        <div class="sb-user">
            <div class="sb-user-avatar">
                <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
            </div>
            <div class="sb-user-info">
                <div class="sb-user-name"><?php echo escape($admin_name); ?></div>
                <div class="sb-user-role"><?php echo escape($admin_role); ?></div>
            </div>
        </div>
    </nav><!-- /#sidebar -->

    <!-- Mobile overlay -->
    <div id="mobile-overlay" onclick="closeMobileSidebar()"></div>

    <!-- ═══════ MAIN AREA ════════════════════════════════════════ -->
    <div id="main">

        <!-- Top Bar -->
        <header id="topbar">
            <button class="tb-toggle" id="sidebar-toggle" title="Toggle sidebar">
                <i class="bi bi-list"></i>
            </button>

            <div>
                <span class="tb-page-name"><?php echo isset($page_title) ? escape($page_title) : 'Dashboard'; ?></span>
                <span class="tb-org d-none d-lg-inline">— Ceylon Petroleum Storage Terminals Limited</span>
            </div>

            <div class="tb-right">
                <!-- Role Badge -->
                <?php
                    $role_class = 'role-user';
                    if ($admin_role === 'Super Admin') $role_class = 'role-super';
                    elseif ($admin_role === 'Admin') $role_class = 'role-admin';
                ?>
                <span class="tb-role-badge <?php echo $role_class; ?> d-none d-md-inline">
                    <?php echo escape($admin_role); ?>
                </span>

                <!-- User Chip -->
                <div class="tb-user-chip d-none d-sm-flex">
                    <div class="tb-user-chip-avatar">
                        <?php echo strtoupper(substr($admin_name, 0, 1)); ?>
                    </div>
                    <span class="tb-user-chip-name"><?php echo escape($admin_name); ?></span>
                </div>

                <!-- Sign Out -->
                <a href="logout.php" class="btn-signout">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-md-inline">Sign Out</span>
                </a>
            </div>
        </header>

        <!-- Content -->
        <div id="content">
