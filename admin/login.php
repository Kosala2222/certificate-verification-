<?php
/**
 * CPSTL Certificate Verification System
 * Unified Portal Login — Handles both Admin & Trainee authentication
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../trainee/includes/auth.php';

// Redirect if already logged in (admin or trainee)
if (is_admin_logged_in()) {
    $role = $_SESSION['admin_role'] ?? 'Admin';
    header("Location: " . ($role === 'User' ? 'trainees.php' : 'index.php'));
    exit;
}
if (is_trainee_logged_in()) {
    header("Location: ../trainee/index.php");
    exit;
}

$error_message   = '';
$success_message = '';
$active_tab      = $_GET['portal'] ?? 'admin'; // default tab

if (isset($_GET['error']) && $_GET['error'] === 'session_expired') {
    $error_message = 'Your session has expired. Please log in again.';
}
if (isset($_GET['msg']) && $_GET['msg'] === 'password_reset') {
    $success_message = 'Your password has been reset. Please log in.';
}

$csrf_token = generate_csrf_token();

// ----------------------------------------------------------------
// Handle form submission
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $portal       = sanitize_input($_POST['portal'] ?? 'admin');
    $active_tab   = $portal;
    $posted_csrf  = $_POST['csrf_token'] ?? '';

    if (!validate_csrf_token($posted_csrf)) {
        $error_message = 'Security validation failed. Please try again.';
    } else {

        // ── ADMIN LOGIN ──────────────────────────────────────────
        if ($portal === 'admin') {
            $username = sanitize_input($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                $error_message = 'Please enter your username and password.';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
                    $stmt->execute([$username]);
                    $admin = $stmt->fetch();

                    if ($admin && password_verify($password, $admin['password'])) {
                        if ($admin['status'] === 'Active') {
                            login_admin($admin);
                            log_audit_action($pdo, $admin['id'], 'Login', 'Admin logged in via unified portal');
                            header("Location: " . ($admin['role'] === 'User' ? 'trainees.php' : 'index.php'));
                            exit;
                        } else {
                            $error_message = 'Your account has been deactivated. Contact the system administrator.';
                        }
                    } else {
                        $error_message = 'Invalid username or password.';
                    }
                } catch (PDOException $e) {
                    error_log("Admin login error: " . $e->getMessage());
                    $error_message = 'A database error occurred. Please try again.';
                }
            }

        // ── TRAINEE LOGIN ────────────────────────────────────────
        } else {
            $nic_passport = sanitize_input($_POST['nic_passport'] ?? '');
            $password     = $_POST['password'] ?? '';

            if (empty($nic_passport) || empty($password)) {
                $error_message = 'Please enter your NIC/Passport number and password.';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM trainees WHERE nic = ? OR passport = ? LIMIT 1");
                    $stmt->execute([$nic_passport, $nic_passport]);
                    $trainee = $stmt->fetch();

                    if ($trainee && password_verify($password, $trainee['password'])) {
                        login_trainee($trainee);
                        header("Location: ../trainee/index.php");
                        exit;
                    } else {
                        $error_message = 'Invalid NIC/Passport or password.';
                    }
                } catch (PDOException $e) {
                    error_log("Trainee login error: " . $e->getMessage());
                    $error_message = 'A database error occurred. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Login — Ceylon Petroleum Storage Terminals Limited</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50:'#fef2f2',100:'#fee2e2',500:'#ef4444',600:'#dc2626',700:'#b91c1c' },
                        charcoal: { 800:'#1f2937', 900:'#111827' }
                    },
                    fontFamily: { sans: ['Outfit','sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family:'Outfit',sans-serif; }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* Smooth slide animation */
        @keyframes fadeSlide {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .tab-panel.active { animation: fadeSlide 0.25s ease; }

        /* Input focus glow */
        .inp:focus {
            outline: none;
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220,38,38,0.12);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden bg-cover bg-center bg-no-repeat"
      style="background-image: url('../public/assets/images/certificate1.png');">

    <!-- Overlay -->
    <div class="absolute inset-0 bg-slate-900/30 backdrop-blur-[2px] pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-md">

        <!-- Card -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">

            <!-- Top accent bar -->
            <div class="flex w-full h-1">
                <div class="flex-1 bg-red-600"></div>
                <div class="w-px bg-white"></div>
                <div style="width:18%" class="bg-red-800"></div>
                <div class="w-px bg-white"></div>
                <div style="width:17%" class="bg-gradient-to-r from-gray-300 to-gray-100"></div>
            </div>

            <div class="p-8">

                <!-- Logo & Org Name -->
                <div class="text-center mb-6">
                    <div class="flex justify-center mb-3">
                        <img src="../public/assets/images/cpstl.png"
                             alt="CPSTL"
                             class="h-16 w-16 object-contain drop-shadow-sm">
                    </div>
                    <h1 class="text-sm font-extrabold text-red-700 tracking-tight leading-snug">
                        Ceylon Petroleum Storage Terminals Limited
                    </h1>
                    <p class="text-[10px] text-gray-400 font-bold tracking-[0.2em] uppercase mt-0.5">
                        Certificate Verification System
                    </p>
                </div>

                <!-- Tab Switcher -->
                <div class="flex bg-gray-100 rounded-xl p-1 mb-6 gap-1">
                    <button id="tab-admin-btn"
                            onclick="switchTab('admin')"
                            class="tab-btn flex-1 flex items-center justify-center gap-2 py-2.5 rounded-lg text-sm font-semibold transition-all duration-200">
                        <i class="bi bi-shield-fill-check text-base"></i>
                        <span>Admin Portal</span>
                    </button>
                    <button id="tab-trainee-btn"
                            onclick="switchTab('trainee')"
                            class="tab-btn flex-1 flex items-center justify-center gap-2 py-2.5 rounded-lg text-sm font-semibold transition-all duration-200">
                        <i class="bi bi-person-vcard text-base"></i>
                        <span>Trainee Portal</span>
                    </button>
                </div>

                <!-- Alerts -->
                <?php if (!empty($success_message)): ?>
                    <div class="bg-green-50 border border-green-200 text-green-700 text-xs px-4 py-3 rounded-lg mb-5 flex items-start gap-2">
                        <i class="bi bi-check-circle-fill mt-0.5"></i>
                        <span><?php echo escape($success_message); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3 rounded-lg mb-5 flex items-start gap-2">
                        <i class="bi bi-exclamation-triangle-fill mt-0.5"></i>
                        <span><?php echo escape($error_message); ?></span>
                    </div>
                <?php endif; ?>

                <!-- ── ADMIN FORM ─────────────────────────────────── -->
                <div id="panel-admin" class="tab-panel">
                    <form method="POST" action="login.php" class="space-y-5">
                        <input type="hidden" name="portal"     value="admin">
                        <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <input type="text" name="username" id="admin_username"
                                       required autofocus
                                       placeholder="Enter your username"
                                       class="inp w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 transition-all">
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between mb-2">
                                <label class="text-sm font-semibold text-gray-700">Password</label>
                                <a href="forgot_password.php"
                                   class="text-xs font-medium text-red-600 hover:text-red-700 hover:underline transition-colors">
                                    Forgot Password?
                                </a>
                            </div>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none">
                                    <i class="bi bi-lock-fill"></i>
                                </span>
                                <input type="password" name="password" id="admin_password"
                                       required
                                       placeholder="Enter your password"
                                       class="inp w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 transition-all">
                                <button type="button" onclick="togglePw('admin_password', this)"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-lg shadow-md shadow-red-600/20 hover:scale-[1.01] active:scale-[0.99] transition-all">
                            <i class="bi bi-shield-fill-check"></i>
                            <span>Sign In as Admin</span>
                        </button>
                    </form>
                </div>

                <!-- ── TRAINEE FORM ───────────────────────────────── -->
                <div id="panel-trainee" class="tab-panel">
                    <form method="POST" action="login.php" class="space-y-5">
                        <input type="hidden" name="portal"     value="trainee">
                        <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">NIC or Passport Number</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none">
                                    <i class="bi bi-person-vcard"></i>
                                </span>
                                <input type="text" name="nic_passport" id="trainee_nic"
                                       required
                                       placeholder="E.g. 199234509120 or N1234567B"
                                       class="inp w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 transition-all">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 pointer-events-none">
                                    <i class="bi bi-lock-fill"></i>
                                </span>
                                <input type="password" name="password" id="trainee_password"
                                       required
                                       placeholder="Default: your NIC or Passport number"
                                       class="inp w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 transition-all">
                                <button type="button" onclick="togglePw('trainee_password', this)"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <p class="text-xs text-gray-400 mt-1.5">
                                <i class="bi bi-info-circle me-1"></i>First-time login? Your default password is your NIC or Passport number.
                            </p>
                        </div>

                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 bg-charcoal-800 hover:bg-charcoal-900 text-white font-bold py-3 rounded-lg shadow-md hover:scale-[1.01] active:scale-[0.99] transition-all">
                            <i class="bi bi-person-fill-check"></i>
                            <span>Sign In as Trainee</span>
                        </button>
                    </form>
                </div>

                <!-- Back to portal -->
                <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                    <a href="../public/index.php"
                       class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-red-600 transition-colors">
                        <i class="bi bi-arrow-left"></i>
                        Back to Certificate Verification Portal
                    </a>
                </div>

            </div><!-- /p-8 -->
        </div><!-- /card -->

        <div class="text-center mt-5 text-xs text-white/70 drop-shadow">
            &copy; <?php echo date('Y'); ?> Ceylon Petroleum Storage Terminals Limited. All Rights Reserved.
        </div>
    </div>

    <script>
    // ── Tab logic ──────────────────────────────────────────────────
    const ACTIVE_TAB   = '<?php echo escape($active_tab); ?>';

    const tabStyles = {
        active:   'bg-white text-charcoal-800 shadow-sm',
        inactive: 'text-gray-500 hover:text-gray-700'
    };

    function switchTab(tab) {
        ['admin','trainee'].forEach(t => {
            const btn   = document.getElementById('tab-' + t + '-btn');
            const panel = document.getElementById('panel-' + t);
            if (t === tab) {
                btn.className   = btn.className.replace(/bg-white|text-charcoal-800|shadow-sm|text-gray-500|hover:text-gray-700/g, '').trim()
                                + ' bg-white text-charcoal-800 shadow-sm';
                panel.classList.add('active');
            } else {
                btn.className   = btn.className.replace(/bg-white|text-charcoal-800|shadow-sm/g, '').trim()
                                + ' text-gray-500 hover:text-gray-700';
                panel.classList.remove('active');
            }
        });
        // Focus first input
        const firstInput = document.querySelector('#panel-' + tab + '.active input');
        if (firstInput) setTimeout(() => firstInput.focus(), 150);
    }

    // Password visibility toggle
    function togglePw(inputId, btn) {
        const inp = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (inp.type === 'password') {
            inp.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            inp.type = 'password';
            icon.className = 'bi bi-eye';
        }
    }

    // Initialise
    document.addEventListener('DOMContentLoaded', () => switchTab(ACTIVE_TAB));
    </script>
</body>
</html>
