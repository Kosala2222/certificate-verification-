<?php
/**
 * CPSTL Certificate Verification System
 * Unauthorized Access Warning Page
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Enforce basic admin login
require_admin_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized Access — Ceylon Petroleum Storage Terminals Limited</title>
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
                            50: '#fef2f2',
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
        body {
            font-family: 'Outfit', sans-serif;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden bg-cover bg-center bg-no-repeat" style="background-image: url('../public/assets/images/certificate1.png');">
    
    <!-- Light overlay for readability -->
    <div class="absolute inset-0 bg-slate-900/10 backdrop-blur-[2px] pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-md">
        <!-- Error Card -->
        <div class="bg-white rounded-2xl shadow-2xl border-t-4 border-yellow-600 overflow-hidden p-8 hover:scale-[1.005] transition-transform duration-300">
            <div class="text-center">
                <!-- Warning Shield -->
                <div class="flex justify-center mb-5">
                    <div class="bg-yellow-50 text-yellow-600 rounded-full p-4 border border-yellow-200">
                        <i class="bi bi-shield-slash-fill text-5xl"></i>
                    </div>
                </div>

                <h1 class="text-2xl font-extrabold text-charcoal-800 leading-snug">
                    Access Denied
                </h1>
                <p class="text-xs text-gray-400 font-bold tracking-[0.2em] uppercase mt-1">
                    Unauthorized Page
                </p>

                <!-- Divider -->
                <div class="flex items-center gap-3 my-5 px-4">
                    <div class="flex-1 h-px bg-gradient-to-r from-transparent to-yellow-100"></div>
                    <i class="bi bi-exclamation-triangle-fill text-yellow-500 text-sm"></i>
                    <div class="flex-1 h-px bg-gradient-to-l from-transparent to-yellow-100"></div>
                </div>

                <p class="text-sm text-gray-500 mb-6 leading-relaxed">
                    Your account (<strong><?php echo escape($_SESSION['admin_role']); ?></strong>) does not have authorization to view this section or perform this action.
                </p>

                <!-- Helpful Links -->
                <div class="space-y-3">
                    <a 
                        href="trainees.php"
                        class="w-full flex items-center justify-center gap-2 bg-charcoal-800 hover:bg-charcoal-900 text-white font-semibold py-3 px-4 rounded-lg shadow transition-colors"
                    >
                        <i class="bi bi-people-fill"></i>
                        <span>Go to Trainees Registry</span>
                    </a>
                    <a 
                        href="certificates.php"
                        class="w-full flex items-center justify-center gap-2 bg-white hover:bg-gray-50 border border-gray-200 text-charcoal-800 font-semibold py-3 px-4 rounded-lg shadow-sm transition-colors"
                    >
                        <i class="bi bi-patch-check-fill text-primary-600"></i>
                        <span>Go to Certificates Registry</span>
                    </a>
                </div>

                <div class="mt-8 pt-6 border-t border-gray-100 flex justify-between items-center text-xs">
                    <a 
                        href="../public/index.php"
                        class="text-gray-500 hover:text-primary-600 transition-colors font-medium flex items-center gap-1"
                    >
                        <i class="bi bi-arrow-left"></i>
                        <span>Public Portal</span>
                    </a>
                    <a 
                        href="logout.php"
                        class="text-red-500 hover:text-red-700 transition-colors font-semibold flex items-center gap-1"
                    >
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Sign Out</span>
                    </a>
                </div>
            </div>
        </div>
        <div class="text-center mt-6 text-xs text-gray-400">
            &copy; <?php echo date('Y'); ?> Ceylon Petroleum Storage Terminals Limited.
        </div>
    </div>
</body>
</html>
