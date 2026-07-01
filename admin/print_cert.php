<?php
/**
 * CPSTL Certificate Verification System
 * Certificate Details Print Layout
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Enforce admin authentication
require_admin_login();

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("Error: Invalid certificate ID.");
}

try {
    // Proactively check and update expiry
    $pdo->query("UPDATE certificates SET certificate_status = 'Expired' WHERE certificate_status = 'Valid' AND valid_until < CURDATE()");
    
    // Fetch certificate and trainee details
    $stmt = $pdo->prepare("
        SELECT c.*, t.full_name as trainee_name, t.nic as trainee_nic, t.passport as trainee_passport, t.phone as trainee_phone, t.email as trainee_email
        FROM certificates c
        JOIN trainees t ON c.trainee_id = t.id
        WHERE c.id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $cert = $stmt->fetch();
    
    if (!$cert) {
        die("Error: Certificate record not found.");
    }
    
    // Log audit log
    log_audit_action($pdo, $_SESSION['admin_id'], 'Print Certificate', "Viewed print sheet for certificate " . $cert['certificate_number']);
    
} catch (PDOException $e) {
    error_log("Failed to fetch certificate print details: " . $e->getMessage());
    die("Error: Database failure occurred.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Details - <?php echo escape($cert['certificate_number']); ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts (Outfit) -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }

        .cert-container {
            max-width: 800px;
            margin: 40px auto;
            background-color: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            padding: 40px;
            position: relative;
        }

        /* Branding Header */
        .brand-header {
            border-bottom: 2px solid #0f2042;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .brand-title {
            color: #0f2042;
            font-weight: 700;
            font-size: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            color: #b21f24;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        /* Certificate Status Stamp */
        .status-stamp {
            position: absolute;
            top: 40px;
            right: 40px;
            border: 3px solid;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 800;
            font-size: 1.2rem;
            text-transform: uppercase;
            transform: rotate(5deg);
            opacity: 0.85;
        }

        .stamp-valid {
            border-color: #10b981;
            color: #10b981;
            background-color: rgba(16, 185, 129, 0.05);
        }

        .stamp-expired {
            border-color: #f59e0b;
            color: #f59e0b;
            background-color: rgba(245, 158, 11, 0.05);
        }

        .stamp-revoked {
            border-color: #ef4444;
            color: #ef4444;
            background-color: rgba(239, 68, 68, 0.05);
        }

        /* Section Layouts */
        .section-title {
            font-weight: 700;
            font-size: 1.1rem;
            color: #0f2042;
            margin-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 5px;
        }

        .detail-row {
            margin-bottom: 12px;
        }

        .detail-label {
            font-weight: 600;
            color: #64748b;
            font-size: 0.9rem;
        }

        .detail-value {
            font-weight: 500;
            color: #0f172a;
        }

        .qr-box {
            text-align: center;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            background-color: #f8fafc;
        }

        .qr-box img {
            width: 140px;
            height: 140px;
            margin-bottom: 10px;
        }

        /* Printable / Non-Printable Elements */
        @media print {
            body {
                background-color: #ffffff;
            }
            .cert-container {
                border: none;
                box-shadow: none;
                margin: 0;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<!-- Control Bar (hidden during printing) -->
<div class="container no-print mt-4 max-width-800" style="max-width: 800px;">
    <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded shadow-sm border">
        <a href="certificates.php" class="btn btn-outline-dark"><i class="bi bi-arrow-left me-1"></i>Back to Directory</a>
        <div>
            <button onclick="window.print();" class="btn btn-primary px-4"><i class="bi bi-printer me-2"></i>Print Certificate Sheet</button>
        </div>
    </div>
</div>

<!-- Certificate Printing Container -->
<div class="cert-container">
    <!-- Status Stamp -->
    <?php if ($cert['certificate_status'] === 'Valid'): ?>
        <div class="status-stamp stamp-valid">VALID</div>
    <?php elseif ($cert['certificate_status'] === 'Expired'): ?>
        <div class="status-stamp stamp-expired">EXPIRED</div>
    <?php else: ?>
        <div class="status-stamp stamp-revoked">REVOKED</div>
    <?php endif; ?>

    <!-- Header -->
    <div class="brand-header">
        <div class="brand-title">Ceylon Petroleum Storage Terminals Limited</div>
        <div class="brand-subtitle">Fire and Safety Training Department</div>
        <div class="text-secondary small mt-1">Kolonnawa, Sri Lanka.</div>
    </div>

    <div class="row g-4 mt-2">
        <!-- Certificate Main Details -->
        <div class="col-md-7">
            <h5 class="section-title"><i class="bi bi-patch-check-fill me-2 text-primary"></i>Certificate Credentials</h5>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Certificate No:</div>
                <div class="col-sm-8 detail-value fw-bold text-primary"><?php echo escape($cert['certificate_number']); ?></div>
            </div>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Course Name:</div>
                <div class="col-sm-8 detail-value"><?php echo escape($cert['training_program_name']); ?></div>
            </div>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Course Period:</div>
                <div class="col-sm-8 detail-value">
                    <?php echo format_date($cert['training_start_date']); ?> to <?php echo format_date($cert['training_end_date']); ?>
                </div>
            </div>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Date of Issue:</div>
                <div class="col-sm-8 detail-value"><?php echo format_date($cert['date_of_issue']); ?></div>
            </div>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Expiry Date:</div>
                <div class="col-sm-8 detail-value fw-bold"><?php echo format_date($cert['valid_until']); ?></div>
            </div>

            <!-- Trainee Details -->
            <h5 class="section-title mt-4"><i class="bi bi-person-fill me-2 text-primary"></i>Trainee Profile</h5>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Full Name:</div>
                <div class="col-sm-8 detail-value"><?php echo escape($cert['trainee_name']); ?></div>
            </div>
            
            <?php if (!empty($cert['trainee_nic'])): ?>
                <div class="detail-row row">
                    <div class="col-sm-4 detail-label">NIC Number:</div>
                    <div class="col-sm-8 detail-value"><?php echo escape($cert['trainee_nic']); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($cert['trainee_passport'])): ?>
                <div class="detail-row row">
                    <div class="col-sm-4 detail-label">Passport No:</div>
                    <div class="col-sm-8 detail-value"><?php echo escape($cert['trainee_passport']); ?></div>
                </div>
            <?php endif; ?>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Contact Phone:</div>
                <div class="col-sm-8 detail-value"><?php echo !empty($cert['trainee_phone']) ? escape($cert['trainee_phone']) : 'N/A'; ?></div>
            </div>
            
            <div class="detail-row row">
                <div class="col-sm-4 detail-label">Contact Email:</div>
                <div class="col-sm-8 detail-value"><?php echo !empty($cert['trainee_email']) ? escape($cert['trainee_email']) : 'N/A'; ?></div>
            </div>
        </div>

        <!-- Verification QR Code -->
        <div class="col-md-5">
            <h5 class="section-title"><i class="bi bi-qr-code me-2 text-primary"></i>Digital Verification</h5>
            <div class="qr-box">
                <?php if (!empty($cert['qr_code_path'])):
                    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                    $host = $_SERVER['HTTP_HOST'];
                    $uri = $_SERVER['REQUEST_URI'];
                    $admin_pos = strpos($uri, '/admin/');
                    $base = ($admin_pos !== false) ? substr($uri, 0, $admin_pos) : '';
                    $qr_url = $scheme . '://' . $host . $base . '/public/' . $cert['qr_code_path'];
                ?>
                    <img src="<?php echo escape($qr_url); ?>" alt="QR Code">
                <?php endif; ?>
                <div class="fw-bold small text-navy">SCAN TO VERIFY</div>
                <p class="text-muted small mb-0 mt-1">This QR Code links directly to the secure CPSTL verification registry.</p>
            </div>
            
            <div class="card mt-4 border bg-light">
                <div class="card-body p-3 text-secondary small">
                    <i class="bi bi-info-circle-fill me-1 text-primary"></i>
                    This printed summary was generated by the CPSTL Certificate Verification System. Any alteration to this document invalidates its authenticity.
                </div>
            </div>
        </div>
    </div>

    <!-- Signatures -->
    <div class="row mt-5 pt-4 border-top">
        <div class="col-6 text-center">
            <div style="height: 40px;"></div>
            <div class="fw-bold border-top pt-2 text-dark" style="display:inline-block; width: 180px;">Prepared By</div>
        </div>
        <div class="col-6 text-center">
            <div style="height: 40px;"></div>
            <div class="fw-bold border-top pt-2 text-dark" style="display:inline-block; width: 180px;">Fire & Safety Manager</div>
        </div>
    </div>
</div>

</body>
</html>
