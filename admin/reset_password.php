<?php
/**
 * CPSTL Certificate Verification System
 * Admin Reset Password Page
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (is_admin_logged_in()) {
    header("Location: index.php");
    exit;
}

$error_message   = '';
$success_message = '';
$token_valid     = false;
$admin_id        = null;

$csrf_token = generate_csrf_token();

// ── Validate token from URL ──────────────────────────────────────────────────
$token = trim($_GET['token'] ?? '');

if (empty($token)) {
    $error_message = 'Invalid or missing password reset token.';
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT id, username, reset_token_expiry
            FROM admins
            WHERE reset_token = ? AND status = 'Active'
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $admin = $stmt->fetch();

        if (!$admin) {
            $error_message = 'This password reset link is invalid or has already been used.';
        } elseif (strtotime($admin['reset_token_expiry']) < time()) {
            // Clear expired token
            $pdo->prepare("UPDATE admins SET reset_token = NULL, reset_token_expiry = NULL WHERE id = ?")->execute([$admin['id']]);
            $error_message = 'This reset link has expired (valid for 30 minutes). Please request a new one.';
        } else {
            $token_valid = true;
            $admin_id    = $admin['id'];
        }
    } catch (PDOException $e) {
        error_log("Reset token validation failed: " . $e->getMessage());
        $error_message = 'A database error occurred. Please try again.';
    }
}

// ── Handle new password submission ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    $posted_csrf     = $_POST['csrf_token'] ?? '';
    $new_password    = $_POST['new_password']     ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!validate_csrf_token($posted_csrf)) {
        $error_message = 'Security validation failed. Please try again.';
        $token_valid   = false;
    } elseif (strlen($new_password) < 8) {
        $error_message = 'Password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error_message = 'Passwords do not match. Please try again.';
    } else {
        try {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);

            // Update password and clear the reset token
            $upd = $pdo->prepare("
                UPDATE admins
                SET password = ?, reset_token = NULL, reset_token_expiry = NULL
                WHERE id = ?
            ");
            $upd->execute([$hashed, $admin_id]);

            // Audit log (no active session, use admin_id directly)
            $audit = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
            $audit->execute([$admin_id, 'Password Reset', 'Admin password reset via self-service reset link', get_client_ip()]);

            // Redirect to login with success
            header("Location: login.php?msg=password_reset");
            exit;

        } catch (PDOException $e) {
            error_log("Password reset update failed: " . $e->getMessage());
            $error_message = 'A database error occurred. Please try again.';
        }
    }
}

// Check for success redirect message on login page
$login_success = (isset($_GET['msg']) && $_GET['msg'] === 'password_reset');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — Ceylon Petroleum Storage Terminals Limited</title>
    <!-- Tailwind CSS v3 CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts (Outfit) -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50:  '#fef2f2',
                            100: '#fee2e2',
                            500: '#ef4444',
                            600: '#dc2626',
                            700: '#b91c1c',
                        },
                        charcoal: { 800: '#1f2937', 900: '#111827' }
                    },
                    fontFamily: { sans: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; }
        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-card { animation: fadeSlideUp 0.45s ease both; }

        /* Password strength bar */
        .strength-bar { height: 4px; border-radius: 2px; transition: width 0.3s, background-color 0.3s; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden bg-cover bg-center bg-no-repeat"
      style="background-image: url('../public/assets/images/certificate1.png');">

    <div class="absolute inset-0 bg-slate-900/10 backdrop-blur-[2px] pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-md">
        <div class="animate-card bg-white rounded-2xl shadow-2xl border-t-4 border-primary-600 overflow-hidden p-8">

            <!-- Header -->
            <div class="text-center mb-7">
                <div class="flex justify-center mb-4">
                    <img src="../public/assets/images/cpstl.png"
                         alt="CPSTL"
                         class="h-16 w-16 object-contain"
                         style="filter: drop-shadow(0 2px 8px rgba(220,38,38,0.15));">
                </div>
                <h1 class="text-base font-extrabold text-red-700 tracking-tight leading-snug px-2">
                    Ceylon Petroleum Storage Terminals Limited
                </h1>
                <p class="text-[10px] text-gray-400 font-bold tracking-[0.22em] uppercase mt-1">
                    Administrator Portal
                </p>

                <div class="flex items-center gap-3 my-5 px-4">
                    <div class="flex-1 h-px bg-gradient-to-r from-transparent to-red-100"></div>
                    <i class="bi bi-shield-lock-fill text-red-400 text-sm"></i>
                    <div class="flex-1 h-px bg-gradient-to-l from-transparent to-red-100"></div>
                </div>

                <h2 class="text-xl font-bold text-charcoal-800">Set New Password</h2>
                <p class="text-sm text-gray-400 mt-1">Choose a strong new password for your account</p>
            </div>

            <!-- Error message -->
            <?php if (!empty($error_message)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3 rounded-lg mb-5 flex items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-sm mt-0.5"></i>
                    <span><?php echo escape($error_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
                <!-- ===== Reset Form ===== -->
                <form method="POST" action="reset_password.php?token=<?php echo urlencode($token); ?>" class="space-y-5" id="resetForm">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                    <!-- New Password -->
                    <div>
                        <label for="new_password" class="block text-sm font-semibold text-gray-700 mb-2">
                            New Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <i class="bi bi-lock-fill"></i>
                            </span>
                            <input
                                type="password"
                                id="new_password"
                                name="new_password"
                                required
                                autofocus
                                minlength="8"
                                placeholder="Minimum 8 characters"
                                oninput="checkStrength(this.value)"
                                class="w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition-colors"
                            />
                            <button type="button" onclick="toggleVis('new_password', 'eye1')"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                <i class="bi bi-eye-fill" id="eye1"></i>
                            </button>
                        </div>
                        <!-- Strength bar -->
                        <div class="mt-2 flex gap-1">
                            <div class="h-1 flex-1 rounded bg-gray-200 overflow-hidden">
                                <div id="s1" class="h-full rounded transition-all duration-300 w-0"></div>
                            </div>
                            <div class="h-1 flex-1 rounded bg-gray-200 overflow-hidden">
                                <div id="s2" class="h-full rounded transition-all duration-300 w-0"></div>
                            </div>
                            <div class="h-1 flex-1 rounded bg-gray-200 overflow-hidden">
                                <div id="s3" class="h-full rounded transition-all duration-300 w-0"></div>
                            </div>
                            <div class="h-1 flex-1 rounded bg-gray-200 overflow-hidden">
                                <div id="s4" class="h-full rounded transition-all duration-300 w-0"></div>
                            </div>
                        </div>
                        <p id="strengthLabel" class="text-[11px] text-gray-400 mt-1"></p>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="confirm_password" class="block text-sm font-semibold text-gray-700 mb-2">
                            Confirm New Password <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <i class="bi bi-lock-fill"></i>
                            </span>
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                required
                                minlength="8"
                                placeholder="Re-enter your new password"
                                oninput="checkMatch()"
                                class="w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition-colors"
                            />
                            <button type="button" onclick="toggleVis('confirm_password', 'eye2')"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600">
                                <i class="bi bi-eye-fill" id="eye2"></i>
                            </button>
                        </div>
                        <p id="matchLabel" class="text-[11px] mt-1"></p>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        id="submitBtn"
                        class="w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-4 rounded-lg shadow-md hover:scale-[1.01] active:scale-[0.99] transition-all duration-200"
                    >
                        <i class="bi bi-check-circle-fill text-lg"></i>
                        <span>Reset Password</span>
                    </button>
                </form>

            <?php else: ?>
                <!-- Invalid / expired token — show request new link button -->
                <div class="text-center py-4">
                    <i class="bi bi-x-circle-fill text-red-400 text-4xl mb-3 block"></i>
                    <p class="text-sm text-gray-500 mb-4">Please request a new reset link from the Forgot Password page.</p>
                    <a href="forgot_password.php"
                       class="inline-flex items-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 px-5 rounded-lg text-sm transition-colors">
                        <i class="bi bi-arrow-repeat"></i>
                        Request New Reset Link
                    </a>
                </div>
            <?php endif; ?>

            <!-- Back to Login -->
            <div class="mt-7 pt-5 border-t border-gray-100 text-center">
                <a href="login.php"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-primary-600 transition-colors">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back to Login</span>
                </a>
            </div>
        </div>

        <div class="text-center mt-6 text-xs text-gray-400">
            &copy; <?php echo date('Y'); ?> Ceylon Petroleum Storage Terminals Limited.
        </div>
    </div>

    <script>
    // Toggle password visibility
    function toggleVis(fieldId, iconId) {
        const field = document.getElementById(fieldId);
        const icon  = document.getElementById(iconId);
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.replace('bi-eye-fill', 'bi-eye-slash-fill');
        } else {
            field.type = 'password';
            icon.classList.replace('bi-eye-slash-fill', 'bi-eye-fill');
        }
    }

    // Password strength indicator
    function checkStrength(val) {
        let score = 0;
        if (val.length >= 8)                    score++;
        if (/[A-Z]/.test(val))                  score++;
        if (/[0-9]/.test(val))                  score++;
        if (/[^A-Za-z0-9]/.test(val))           score++;

        const colors = ['', '#ef4444', '#f97316', '#eab308', '#22c55e'];
        const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];

        for (let i = 1; i <= 4; i++) {
            const bar = document.getElementById('s' + i);
            if (i <= score) {
                bar.style.width   = '100%';
                bar.style.background = colors[score];
            } else {
                bar.style.width = '0%';
            }
        }

        const label = document.getElementById('strengthLabel');
        label.textContent = val.length > 0 ? 'Strength: ' + labels[score] : '';
        label.style.color = colors[score] || '#9ca3af';
    }

    // Password match indicator
    function checkMatch() {
        const pw1 = document.getElementById('new_password').value;
        const pw2 = document.getElementById('confirm_password').value;
        const lbl = document.getElementById('matchLabel');
        if (pw2.length === 0) { lbl.textContent = ''; return; }
        if (pw1 === pw2) {
            lbl.textContent = '✓ Passwords match';
            lbl.style.color = '#16a34a';
        } else {
            lbl.textContent = '✗ Passwords do not match';
            lbl.style.color = '#dc2626';
        }
    }
    </script>
</body>
</html>
