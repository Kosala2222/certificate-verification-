<?php
/**
 * CPSTL Certificate Verification System
 * Admin Forgot Password Page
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
$reset_link      = '';

$csrf_token = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username'] ?? '');
    $email    = sanitize_input($_POST['email'] ?? '');
    $posted_csrf = $_POST['csrf_token'] ?? '';

    if (!validate_csrf_token($posted_csrf)) {
        $error_message = 'Security validation failed. Please try again.';
    } elseif (empty($username) || empty($email)) {
        $error_message = 'Please enter both your username and registered email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        try {
            // Look up the account — match username AND email
            $stmt = $pdo->prepare("SELECT id, status FROM admins WHERE username = ? AND email = ? LIMIT 1");
            $stmt->execute([$username, $email]);
            $admin = $stmt->fetch();

            if ($admin) {
                if ($admin['status'] !== 'Active') {
                    $error_message = 'This account is inactive. Contact the system administrator.';
                } else {
                    // Generate a secure 64-char token with 30-minute expiry
                    $token  = bin2hex(random_bytes(32));
                    $expiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));

                    $upd = $pdo->prepare("UPDATE admins SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
                    $upd->execute([$token, $expiry, $admin['id']]);

                    // Build reset link
                    $base_url   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
                                  . '://' . $_SERVER['HTTP_HOST']
                                  . dirname($_SERVER['SCRIPT_NAME']);
                    $reset_link = rtrim($base_url, '/') . '/reset_password.php?token=' . urlencode($token);
                }
            } else {
                // Generic message — no account enumeration
                $success_message = 'If that username and email combination exists, a reset link has been generated below.';
            }

            // Show generic success regardless (prevent user enumeration)
            if (!$error_message && !$reset_link) {
                $success_message = 'If that username and email combination exists, a reset link has been generated below.';
            }
        } catch (PDOException $e) {
            error_log("Forgot password query failed: " . $e->getMessage());
            $error_message = 'A database error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — Ceylon Petroleum Storage Terminals Limited</title>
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
                        charcoal: {
                            800: '#1f2937',
                            900: '#111827',
                        }
                    },
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    }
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

        .reset-link-box {
            word-break: break-all;
            background: #f0fdf4;
            border: 1.5px dashed #22c55e;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 0.78rem;
            color: #15803d;
            font-family: 'Courier New', monospace;
            line-height: 1.6;
        }

        .copy-btn {
            transition: all 0.2s;
        }
        .copy-btn:active { transform: scale(0.95); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden bg-cover bg-center bg-no-repeat"
      style="background-image: url('../public/assets/images/certificate1.png');">

    <!-- Overlay -->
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
                    <i class="bi bi-key-fill text-red-400 text-sm"></i>
                    <div class="flex-1 h-px bg-gradient-to-l from-transparent to-red-100"></div>
                </div>

                <h2 class="text-xl font-bold text-charcoal-800">Forgot Password</h2>
                <p class="text-sm text-gray-400 mt-1">Enter your username and registered email to generate a reset link</p>
            </div>

            <!-- Error -->
            <?php if (!empty($error_message)): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-3 rounded-lg mb-5 flex items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-sm mt-0.5"></i>
                    <span><?php echo escape($error_message); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($reset_link)): ?>
                <!-- ===== SUCCESS: Show reset link ===== -->
                <div class="mb-5">
                    <div class="bg-green-50 border border-green-200 text-green-800 text-xs px-4 py-3 rounded-lg mb-4 flex items-start gap-2">
                        <i class="bi bi-check-circle-fill text-green-500 text-sm mt-0.5"></i>
                        <span>A password reset link has been generated. Copy and open the link below within <strong>30 minutes</strong>.</span>
                    </div>

                    <label class="block text-xs font-semibold text-gray-600 mb-2 uppercase tracking-wide">
                        <i class="bi bi-link-45deg me-1"></i>Password Reset Link
                    </label>
                    <div class="reset-link-box" id="resetLinkText">
                        <?php echo escape($reset_link); ?>
                    </div>

                    <!-- Copy Button -->
                    <button
                        type="button"
                        id="copyBtn"
                        onclick="copyResetLink()"
                        class="copy-btn mt-3 w-full flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition-colors"
                    >
                        <i class="bi bi-clipboard-fill"></i>
                        <span id="copyBtnText">Copy Reset Link</span>
                    </button>

                    <!-- Open Link directly -->
                    <a  href="<?php echo escape($reset_link); ?>"
                        class="mt-2 w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition-colors">
                        <i class="bi bi-box-arrow-up-right"></i>
                        Open Reset Link Now
                    </a>

                    <p class="text-[11px] text-gray-400 text-center mt-3">
                        <i class="bi bi-info-circle me-1"></i>
                        This link expires in 30 minutes and can only be used once.
                    </p>
                </div>

            <?php elseif (empty($error_message) && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <!-- Generic response (no match found — prevent enumeration) -->
                <div class="bg-blue-50 border border-blue-200 text-blue-700 text-xs px-4 py-3 rounded-lg mb-5 flex items-start gap-2">
                    <i class="bi bi-info-circle-fill text-sm mt-0.5"></i>
                    <span>If that username and email combination is registered and active, a reset link has been generated above.</span>
                </div>

            <?php else: ?>
                <!-- ===== FORM ===== -->
                <form method="POST" action="forgot_password.php" class="space-y-5">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">

                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                required
                                autofocus
                                placeholder="Enter your admin username"
                                class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Registered Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">Registered Email Address</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <i class="bi bi-envelope-fill"></i>
                            </span>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                required
                                placeholder="Enter your registered email"
                                class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 text-gray-900 placeholder-gray-400 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition-colors"
                            />
                        </div>
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 bg-primary-600 hover:bg-primary-700 text-white font-bold py-3 px-4 rounded-lg shadow-md hover:scale-[1.01] active:scale-[0.99] transition-all duration-200"
                    >
                        <i class="bi bi-key-fill text-lg"></i>
                        <span>Generate Reset Link</span>
                    </button>
                </form>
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
    function copyResetLink() {
        const link = document.getElementById('resetLinkText').textContent.trim();
        navigator.clipboard.writeText(link).then(() => {
            const btn = document.getElementById('copyBtn');
            const btnText = document.getElementById('copyBtnText');
            btn.classList.replace('bg-green-600', 'bg-gray-600');
            btn.classList.replace('hover:bg-green-700', 'hover:bg-gray-700');
            btnText.textContent = 'Copied!';
            setTimeout(() => {
                btn.classList.replace('bg-gray-600', 'bg-green-600');
                btn.classList.replace('hover:bg-gray-700', 'hover:bg-green-700');
                btnText.textContent = 'Copy Reset Link';
            }, 2500);
        }).catch(() => {
            alert('Could not copy automatically. Please copy the link manually.');
        });
    }
    </script>
</body>
</html>
