<?php
/**
 * CPSTL Certificate Verification System
 * Public Verification Result Processor
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$cert_no = sanitize_input($_GET['cert_no'] ?? '');

$certificate_found = false;
$trainee_name = '';
$trainee_nic = '';
$trainee_passport = '';
$program_name = '';
$start_date = '';
$end_date = '';
$issue_date = '';
$expiry_date = '';
$status = '';
$qr_path = '';

if (!empty($cert_no)) {
    try {
        // Query certificate and trainee details
        $stmt = $pdo->prepare("
            SELECT c.*, t.full_name as trainee_name, t.nic as trainee_nic, t.passport as trainee_passport 
            FROM certificates c 
            JOIN trainees t ON c.trainee_id = t.id 
            WHERE c.certificate_number = ? 
            LIMIT 1
        ");
        $stmt->execute([$cert_no]);
        $cert = $stmt->fetch();
        
        if ($cert) {
            $certificate_found = true;
            
            // Check & auto-update expiry status dynamically
            $status = check_and_update_expiry($pdo, $cert);
            
            // Assign details
            $trainee_name = $cert['trainee_name'];
            $trainee_nic = $cert['trainee_nic'] ? mask_sensitive_info($cert['trainee_nic']) : '';
            $trainee_passport = $cert['trainee_passport'] ? mask_sensitive_info($cert['trainee_passport']) : '';
            $program_name = $cert['training_program_name'];
            $start_date = $cert['training_start_date'];
            $end_date = $cert['training_end_date'];
            $issue_date = $cert['date_of_issue'];
            $expiry_date = $cert['valid_until'];
            $qr_path = $cert['qr_code_path'];
            
            // Map status to log validation result (Valid, Expired, Invalid)
            $log_result = 'Valid';
            if ($status === 'Expired') {
                $log_result = 'Expired';
            } elseif ($status === 'Revoked') {
                $log_result = 'Invalid';
            }
            
            // Log verification attempt
            log_verification($pdo, $cert_no, $log_result);
        } else {
            // Log failed lookup attempt
            log_verification($pdo, $cert_no, 'Invalid');
        }
    } catch (PDOException $e) {
        error_log("Verification lookup failed: " . $e->getMessage());
        $error_message = "A database error occurred. Please try again later.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification Result - <?php echo escape($cert_no); ?></title>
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
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: white !important;
                padding: 0 !important;
            }
            .print-card {
                box-shadow: none !important;
                border: 1px solid #e5e7eb !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col text-charcoal-800">
    
    <!-- ═══════════════════════════════════════════════════════════
         PREMIUM NAVBAR — CPSTL Official Branding
         ═══════════════════════════════════════════════════════════ -->
    <header class="no-print">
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
            <a href="index.php" class="flex items-center gap-3.5 group" title="Return to Certificate Portal home">
                <!-- Official circular emblem -->
                <img
                    src="assets/images/cpstl.png"
                    alt="CPSTL — Ceylon Petroleum Storage Terminals Limited"
                    class="h-12 w-12 object-contain flex-shrink-0 group-hover:scale-105 transition-transform"
                    style="filter: drop-shadow(0 1px 3px rgba(0,0,0,0.12));"
                >
                <!-- Name block -->
                <div class="flex flex-col justify-center">
                    <span class="font-extrabold text-base leading-tight text-red-700 tracking-tight group-hover:text-red-800 transition-colors">
                        Ceylon Petroleum Storage Terminals Limited
                    </span>
                    <span class="text-[10px] text-gray-400 tracking-[0.20em] font-semibold uppercase mt-0.5">
                        Certificate Portal
                    </span>
                </div>
            </a>

            <!-- Right: Official Verification Badge -->
            <div class="hidden sm:flex items-center">
                <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-100 text-red-700 rounded-full px-3 py-1 text-[11px] font-bold">
                    <i class="bi bi-shield-fill-check text-red-600"></i>
                    Official Verification System
                </span>
            </div>
        </nav>
    </header>

    <div class="max-w-2xl mx-auto w-full px-4 py-12 flex-1 flex flex-col justify-center">
        <?php if ($certificate_found): ?>
            <!-- CASE 1: Certificate Found in DB -->
            <div class="print-card bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100 border-t-8 <?php
                echo ($status === 'Valid') ? 'border-emerald-500' : (($status === 'Expired') ? 'border-amber-500' : 'border-rose-600');
            ?>">
                
                <!-- Status Header Banner -->
                <div class="px-8 py-8 text-center border-b border-gray-100 <?php
                    echo ($status === 'Valid') ? 'bg-emerald-50/40 text-emerald-800' : (($status === 'Expired') ? 'bg-amber-50/40 text-amber-800' : 'bg-rose-50/40 text-rose-800');
                ?>">
                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-full mb-3 <?php
                        echo ($status === 'Valid') ? 'bg-emerald-100 text-emerald-600' : (($status === 'Expired') ? 'bg-amber-100 text-amber-600' : 'bg-rose-100 text-rose-600');
                    ?>">
                        <?php if ($status === 'Valid'): ?>
                            <i class="bi bi-patch-check-fill text-3xl"></i>
                        <?php elseif ($status === 'Expired'): ?>
                            <i class="bi bi-exclamation-octagon-fill text-3xl"></i>
                        <?php else: ?>
                            <i class="bi bi-x-octagon-fill text-3xl"></i>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-xl font-extrabold tracking-wide uppercase">
                        <?php if ($status === 'Valid'): ?>
                            Verified Valid Certificate
                        <?php elseif ($status === 'Expired'): ?>
                            Expired Training Certificate
                        <?php else: ?>
                            Revoked Training Certificate
                        <?php endif; ?>
                    </h2>
                    <p class="text-xs font-semibold opacity-75 mt-1">
                        <?php if ($status === 'Valid'): ?>
                            This training credential is authenticated and active in CPSTL database registry records.
                        <?php elseif ($status === 'Expired'): ?>
                            This certificate was authenticated but the validation date limit has elapsed.
                        <?php else: ?>
                            This certificate has been suspended or revoked by CPSTL administration.
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Details block -->
                <div class="p-8 space-y-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Certificate Number</span>
                            <span class="text-lg font-bold text-primary-700 font-mono mt-0.5 block"><?php echo escape($cert_no); ?></span>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Trainee Full Name</span>
                            <span class="text-base font-semibold text-gray-800 mt-0.5 block"><?php echo escape($trainee_name); ?></span>
                        </div>

                        <?php if (!empty($trainee_nic)): ?>
                            <div>
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">NIC Number (Masked)</span>
                                <span class="text-sm font-semibold font-mono text-gray-700 mt-0.5 block"><?php echo escape($trainee_nic); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($trainee_passport)): ?>
                            <div>
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Passport Number (Masked)</span>
                                <span class="text-sm font-semibold font-mono text-gray-700 mt-0.5 block"><?php echo escape($trainee_passport); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="sm:col-span-2">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Course Training Program</span>
                            <span class="text-sm font-semibold text-gray-800 mt-0.5 block"><?php echo escape($program_name); ?></span>
                        </div>

                        <div>
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Training Period</span>
                            <span class="text-sm font-semibold text-gray-700 mt-0.5 block"><?php echo format_date($start_date); ?> to <?php echo format_date($end_date); ?></span>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Date of Issue</span>
                            <span class="text-sm font-semibold text-gray-700 mt-0.5 block"><?php echo format_date($issue_date); ?></span>
                        </div>
                        <div class="sm:col-span-2 p-4 rounded-lg bg-gray-50 flex justify-between items-center border border-gray-150">
                            <div>
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block">Expiry / Valid Until</span>
                                <span class="text-sm font-bold text-gray-800 mt-0.5 block"><?php echo format_date($expiry_date); ?></span>
                            </div>
                            <div>
                                <span class="px-3 py-1 rounded text-[10px] font-extrabold uppercase <?php
                                    echo ($status === 'Valid') ? 'bg-emerald-100 text-emerald-800' : (($status === 'Expired') ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');
                                ?>">
                                    <?php echo $status; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Alert message box for warning states -->
                    <?php if ($status !== 'Valid'): ?>
                        <div class="p-4 rounded-lg flex gap-3 text-xs <?php
                            echo ($status === 'Expired') ? 'bg-amber-50 text-amber-850 border border-amber-100' : 'bg-rose-50/60 text-rose-850 border border-rose-100';
                        ?>">
                            <i class="bi bi-exclamation-triangle-fill text-base flex-shrink-0"></i>
                            <div>
                                <strong class="font-bold block">Important Notice</strong>
                                <span>
                                    <?php if ($status === 'Expired'): ?>
                                        This certificate expired on <?php echo format_date($expiry_date); ?>. The trainee must complete safety refresher training to update credentials.
                                    <?php else: ?>
                                        This certification has been officially revoked or cancelled. The training credentials are no longer valid.
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- QR Section -->
                    <div class="pt-6 border-t border-gray-100 text-center flex flex-col items-center justify-center">
                        <?php if (!empty($qr_path)):
                            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                            $host = $_SERVER['HTTP_HOST'];
                            $uri = $_SERVER['REQUEST_URI'];
                            $pub_pos = strpos($uri, '/public/');
                            $base = ($pub_pos !== false) ? substr($uri, 0, $pub_pos) : '';
                            $qr_url = $scheme . '://' . $host . $base . '/public/' . $qr_path;
                        ?>
                            <div class="p-2 border border-gray-200 bg-white rounded-xl mb-3">
                                <img src="<?php echo escape($qr_url); ?>" alt="Verification QR Code" class="w-28 h-28">
                            </div>
                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-1">Direct Verification QR Link</span>
                        <?php endif; ?>

                        <!-- Controls -->
                        <div class="no-print flex gap-3 mt-4 w-full sm:w-auto">
                            <button 
                                onclick="window.print();"
                                class="flex-1 sm:flex-initial px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold rounded-lg shadow-md hover:scale-[1.01] transition-all flex items-center justify-center gap-1.5"
                            >
                                <i class="bi bi-printer"></i>
                                <span>Print Details</span>
                            </button>
                            <a 
                                href="index.php"
                                class="flex-1 sm:flex-initial px-5 py-2.5 border border-gray-300 hover:border-primary-600 text-gray-750 hover:text-primary-600 bg-white rounded-lg text-sm font-semibold transition-all flex items-center justify-center gap-1.5"
                            >
                                <i class="bi bi-arrow-left"></i>
                                <span>Verify Another</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- CASE 2: Certificate Not Found (Invalid) -->
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-rose-100 border-t-8 border-rose-600 p-8 text-center">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-rose-50 text-rose-600 mb-4">
                    <i class="bi bi-shield-fill-x text-3xl"></i>
                </div>
                <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">Verification Failed</h2>
                <p class="text-sm text-gray-500 max-w-md mx-auto mt-3 leading-relaxed">
                    The certificate number <strong class="text-gray-900 font-bold font-mono"><?php echo escape($cert_no); ?></strong> is not registered in the CPSTL database registry.
                </p>
                <div class="bg-rose-50 border border-rose-100 text-rose-800 rounded-lg p-4 text-xs font-semibold my-6 max-w-md mx-auto leading-relaxed">
                    "This certificate could not be authenticated. The Bowser Crew member is not authorized or verified by the system."
                </div>
                <div class="flex justify-center mt-6">
                    <a 
                        href="index.php"
                        class="px-6 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-sm font-bold shadow-lg shadow-rose-600/15 hover:shadow-rose-600/30 transition-all inline-flex items-center gap-1.5"
                    >
                        <i class="bi bi-arrow-clockwise"></i>
                        <span>Try Verification Again</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-100 py-6 px-6 text-center text-xs text-gray-400 no-print mt-auto">
        &copy; <?php echo date('Y'); ?> Ceylon Petroleum Storage Terminals Limited. All Rights Reserved.
    </footer>
</body>
</html>
