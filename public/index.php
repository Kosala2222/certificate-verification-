<?php
/**
 * CPSTL Certificate Verification System
 * Public Portal Home
 */

require_once __DIR__ . '/../includes/functions.php';
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CPSTL Certificate Verification System</title>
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
                            200: '#fecaca',
                            300: '#fca5a5',
                            500: '#ef4444',
                            600: '#dc2626',
                            700: '#b91c1c',
                            800: '#991b1b',
                            950: '#450a0a',
                        },
                        charcoal: {
                            50: '#f9fafb',
                            100: '#f3f4f6',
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
<body class="bg-slate-50 min-h-screen flex flex-col text-charcoal-800">
    
    <!-- ═══════════════════════════════════════════════════════════
         PREMIUM NAVBAR — CPSTL Official Branding
         ═══════════════════════════════════════════════════════════ -->
    <header>
        <!-- Top Accent: 3-Segment Technical Line (4px) -->
        <div class="flex w-full h-[4px]" aria-hidden="true">
            <!-- Segment A: Premium Crimson Red — 65% -->
            <div class="h-full bg-red-600" style="width:65%;"></div>
            <!-- Micro-gap -->
            <div class="h-full bg-white" style="width:0.18%;"></div>
            <!-- Segment B: Deep Maroon — 15% -->
            <div class="h-full bg-red-800" style="width:14.82%;"></div>
            <!-- Micro-gap -->
            <div class="h-full bg-white" style="width:0.18%;"></div>
            <!-- Segment C: Metallic Silver fade — 20% -->
            <div class="h-full bg-gradient-to-r from-gray-300 to-gray-100" style="width:19.82%;"></div>
        </div>

        <!-- Navbar Body -->
        <nav class="bg-white px-6 py-3 flex justify-between items-center"
             style="box-shadow: 0 4px 20px -4px rgba(0,0,0,0.07);">

            <!-- Left: Official CPSTL Logo + Full Name + Sub-label -->
            <div class="flex items-center gap-3.5">
                <!-- Official circular emblem -->
                <img
                    src="assets/images/cpstl.png"
                    alt="CPSTL — Ceylon Petroleum Storage Terminals Limited"
                    class="h-12 w-12 object-contain flex-shrink-0"
                    style="filter: drop-shadow(0 1px 3px rgba(0,0,0,0.12));"
                >
                <!-- Name block -->
                <div class="flex flex-col justify-center">
                    <span class="font-extrabold text-base leading-tight text-red-700 tracking-tight">
                        Ceylon Petroleum Storage Terminals Limited
                    </span>
                    <span class="text-[10px] text-gray-400 tracking-[0.20em] font-semibold uppercase mt-0.5">
                        Certificate Portal
                    </span>
                </div>
            </div>

            <!-- Right: Verified Badge / Official note -->
            <div class="hidden sm:flex items-center gap-2 text-xs font-semibold text-slate-500">
                <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-100 text-red-700 rounded-full px-3 py-1 text-[11px] font-bold">
                    <i class="bi bi-shield-fill-check text-red-600"></i>
                    Official Verification System
                </span>
            </div>
        </nav>
    </header>

    <!-- Hero Red Gradient Header Panel -->
    <div class="bg-gradient-to-r from-primary-800 to-primary-950 px-8 py-20 text-center relative overflow-hidden">
        <!-- Abstract wavy lines pattern inside Hero -->
        <div class="absolute inset-0 opacity-10 pointer-events-none">
            <svg class="w-full h-full" fill="none" viewBox="0 0 1440 320" xmlns="http://www.w3.org/2000/svg">
                <path fill="#ffffff" d="M0,224L48,218.7C96,213,192,203,288,181.3C384,160,480,128,576,133.3C672,139,768,181,864,186.7C960,192,1056,160,1152,144C1248,128,1344,128,1392,128L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
            </svg>
        </div>

        <div class="max-w-3xl mx-auto relative z-10">
            <span class="bg-primary-900/50 text-primary-200 text-xs font-bold tracking-widest px-3 py-1 rounded-full uppercase border border-primary-700/50">
                Official Training Registry
            </span>
            <h1 class="text-4xl md:text-5xl font-extrabold text-white mt-4 tracking-tight leading-tight">
                Training Certificate Registry
            </h1>
            <p class="text-base md:text-lg text-primary-100/90 font-light mt-3 leading-relaxed">
                Instantly verify the authenticity of Fire and Safety Training Program certificates issued by Ceylon Petroleum Storage Terminals Limited (CPSTL).
            </p>
        </div>
    </div>

    <!-- Verification Card (Overlapping) -->
    <div class="max-w-2xl mx-auto w-full px-4 -mt-10 relative z-20">
        <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
            <h2 class="text-lg font-bold text-gray-900 text-center mb-4">Enter Certificate Number</h2>
            
            <form method="GET" action="verify.php" class="space-y-4">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                
                <div class="relative">
                    <input 
                        type="text" 
                        name="cert_no"
                        required
                        placeholder="Format: CPSTL-YYYY-XXXX"
                        pattern="CPSTL-\d{4}-\d{4}" 
                        title="Please match format CPSTL-YYYY-XXXX (e.g., CPSTL-2026-0001)"
                        class="w-full text-center text-xl font-bold uppercase tracking-wider py-4 px-4 rounded-xl border-2 border-gray-200 text-gray-800 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600 transition-all placeholder:text-gray-300"
                    />
                </div>
                
                <div class="text-center text-xs text-gray-400">
                    Example: <strong class="text-gray-600 font-semibold">CPSTL-2026-0001</strong> (Case-sensitive)
                </div>

                <div class="d-grid">
                    <button 
                        type="submit" 
                        class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-3.5 px-6 rounded-xl shadow-lg shadow-primary-600/10 hover:shadow-primary-600/25 flex items-center justify-center gap-2 hover:scale-[1.005] active:scale-[0.995] transition-all"
                    >
                        <i class="bi bi-shield-check text-xl"></i>
                        <span>Verify Certificate Credentials</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Features pillars -->
    <main class="max-w-4xl mx-auto w-full grid grid-cols-1 md:grid-cols-3 gap-6 px-4 mt-12 mb-16">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center text-center">
            <div class="w-12 h-12 bg-primary-50 text-primary-600 rounded-lg flex items-center justify-center mb-3">
                <i class="bi bi-lightning-charge-fill text-xl"></i>
            </div>
            <h4 class="font-bold text-gray-900">Instant Verification</h4>
            <p class="text-xs text-gray-500 mt-1">Verify training credentials in seconds. Crucial for recruitment officers, employers, and foreign agencies.</p>
        </div>
        
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center text-center">
            <div class="w-12 h-12 bg-primary-50 text-primary-600 rounded-lg flex items-center justify-center mb-3">
                <i class="bi bi-shield-fill-lock text-xl"></i>
            </div>
            <h4 class="font-bold text-gray-900">Fraud Prevention</h4>
            <p class="text-xs text-gray-500 mt-1">Protects the integrity of CPSTL training programs by checking real-time registry credentials securely.</p>
        </div>
        
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center text-center">
            <div class="w-12 h-12 bg-primary-50 text-primary-600 rounded-lg flex items-center justify-center mb-3">
                <i class="bi bi-qr-code text-xl"></i>
            </div>
            <h4 class="font-bold text-gray-900">QR Code Scanner</h4>
            <p class="text-xs text-gray-500 mt-1">Each certificate has a secure QR link. Scan to directly open verification details on a mobile device.</p>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-100 py-6 px-6 text-xs text-gray-400 mt-auto">
        <div class="max-w-4xl mx-auto flex flex-col md:flex-row justify-between items-center gap-2">
            <div>
                &copy; <?php echo date('Y'); ?> Ceylon Petroleum Storage Terminals Limited (CPSTL). All rights reserved.
            </div>
            <div class="flex items-center gap-4">
                <a href="../admin/login.php?portal=trainee" class="inline-flex items-center gap-1 hover:text-primary-600 transition-colors">
                    <i class="bi bi-person-vcard"></i>
                    <span>Trainee Login</span>
                </a>
                <span class="text-gray-300">|</span>
                <a href="../admin/login.php?portal=admin" class="inline-flex items-center gap-1 hover:text-primary-600 transition-colors">
                    <i class="bi bi-lock-fill"></i>
                    <span>Administrative Access</span>
                </a>
            </div>
        </div>
    </footer>
</body>
</html>
