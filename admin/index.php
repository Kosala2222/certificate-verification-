<?php
/**
 * CPSTL Certificate Verification System
 * Administrative Dashboard
 */

$page_title = "Dashboard";
require_once __DIR__ . '/includes/header.php';

// 1. Proactively update expired certificates (auto-expiry check)
try {
    $pdo->query("UPDATE certificates SET certificate_status = 'Expired' WHERE certificate_status = 'Valid' AND valid_until < CURDATE()");
} catch (PDOException $e) {
    error_log("Failed to auto-update expired certificates: " . $e->getMessage());
}

// 2. Fetch Summary Statistics
$total_certs = 0;
$valid_certs = 0;
$expired_certs = 0;
$revoked_certs = 0;
$total_verifications = 0;

try {
    // Certificate counts by status
    $status_stmt = $pdo->query("SELECT certificate_status, COUNT(*) as count FROM certificates GROUP BY certificate_status");
    while ($row = $status_stmt->fetch()) {
        if ($row['certificate_status'] === 'Valid') $valid_certs = (int)$row['count'];
        elseif ($row['certificate_status'] === 'Expired') $expired_certs = (int)$row['count'];
        elseif ($row['certificate_status'] === 'Revoked') $revoked_certs = (int)$row['count'];
    }
    $total_certs = $valid_certs + $expired_certs + $revoked_certs;
    
    // Total public lookup/verification counts
    $total_verifications = (int)$pdo->query("SELECT COUNT(*) FROM verification_logs")->fetchColumn();
    
    // Verification distribution by result
    $ver_result_stmt = $pdo->query("SELECT verification_result, COUNT(*) as count FROM verification_logs GROUP BY verification_result");
    $ver_valid = 0;
    $ver_expired = 0;
    $ver_invalid = 0;
    while ($row = $ver_result_stmt->fetch()) {
        if ($row['verification_result'] === 'Valid') $ver_valid = (int)$row['count'];
        elseif ($row['verification_result'] === 'Expired') $ver_expired = (int)$row['count'];
        elseif ($row['verification_result'] === 'Invalid') $ver_invalid = (int)$row['count'];
    }
    
    // Fetch 5 most recent verifications
    $recent_verifications = $pdo->query("
        SELECT * FROM verification_logs 
        ORDER BY date_time_verified DESC 
        LIMIT 5
    ")->fetchAll();
    
    // Fetch 5 most recent audit logs
    $recent_audit_logs = $pdo->query("
        SELECT al.*, a.full_name as admin_name 
        FROM audit_logs al 
        JOIN admins a ON al.admin_id = a.id 
        ORDER BY al.created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to load dashboard statistics: " . $e->getMessage());
}
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2 class="text-dark fw-bold mb-1">Welcome back, <?php echo escape($_SESSION['admin_name']); ?>!</h2>
        <p class="text-secondary small font-medium">CPSTL Training Certificate Verification System Control Center</p>
    </div>
</div>

<!-- Statistics Cards Row -->
<div class="row g-4 mb-4">
    <!-- Card 1: Total Certificates -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card dashboard-card border-0 h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-secondary font-bold text-xs tracking-wider block">Total Certificates</span>
                    <h3 class="fw-bold mt-2 mb-0 text-dark"><?php echo $total_certs; ?></h3>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger rounded p-3">
                    <i class="bi bi-file-earmark-text fs-3"></i>
                </div>
            </div>
            <div class="mt-3 small">
                <a href="certificates.php" class="text-danger text-decoration-none fw-semibold">View all certificates <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    
    <!-- Card 2: Valid Certificates -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card dashboard-card border-0 h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-secondary font-bold text-xs tracking-wider block">Valid Certificates</span>
                    <h3 class="fw-bold mt-2 mb-0 text-success"><?php echo $valid_certs; ?></h3>
                </div>
                <div class="bg-success bg-opacity-10 text-success rounded p-3">
                    <i class="bi bi-check-circle-fill fs-3"></i>
                </div>
            </div>
            <div class="mt-3 small">
                <a href="certificates.php?status=Valid" class="text-success text-decoration-none fw-semibold">View valid certificates <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
    
    <!-- Card 3: Expired Certificates -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card dashboard-card border-0 h-100 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-secondary font-bold text-xs tracking-wider block">Expired / Revoked</span>
                    <h3 class="fw-bold mt-2 mb-0 text-warning"><?php echo ($expired_certs + $revoked_certs); ?></h3>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning rounded p-3">
                    <i class="bi bi-exclamation-triangle-fill fs-3"></i>
                </div>
            </div>
            <div class="mt-3 small text-secondary">
                Expired: <strong class="text-dark"><?php echo $expired_certs; ?></strong> | Revoked: <strong class="text-dark"><?php echo $revoked_certs; ?></strong>
            </div>
        </div>
    </div>
    
    <!-- Card 4: Total Verifications -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card dashboard-card border-0 h-100 p-3">
            <div class="d-flex align-items-between justify-content-between">
                <div>
                    <span class="text-uppercase text-secondary font-bold text-xs tracking-wider block">Total Lookups</span>
                    <h3 class="fw-bold mt-2 mb-0 text-danger"><?php echo $total_verifications; ?></h3>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger rounded p-3">
                    <i class="bi bi-eye-fill fs-3"></i>
                </div>
            </div>
            <div class="mt-3 small">
                <a href="verifications.php" class="text-danger text-decoration-none fw-semibold">View verification logs <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions & Charts Row -->
<div class="row g-4 mb-4">
    <!-- Quick Actions Panel -->
    <div class="col-12 col-lg-4">
        <div class="card h-100 border-0 shadow-sm p-4">
            <h5 class="fw-bold mb-4 text-dark"><i class="bi bi-lightning-fill text-warning me-2"></i>Quick Tasks</h5>
            
            <div class="d-grid gap-3">
                <a href="certificates.php?action=new" class="btn btn-outline-danger text-start py-3 px-4 rounded-3 transition">
                    <i class="bi bi-plus-circle-fill me-2 fs-5 align-middle"></i>
                    <span class="align-middle fw-medium">Issue New Certificate</span>
                </a>
                <a href="trainees.php?action=new" class="btn btn-danger text-start py-3 px-4 rounded-3 transition bg-danger hover:bg-danger-emphasis border-0 text-white">
                    <i class="bi bi-person-plus-fill me-2 fs-5 align-middle"></i>
                    <span class="align-middle fw-medium">Register New Trainee</span>
                </a>
                <a href="export.php?type=csv" class="btn btn-outline-dark text-start py-3 px-4 rounded-3 transition">
                    <i class="bi bi-file-earmark-spreadsheet-fill me-2 fs-5 align-middle text-success"></i>
                    <span class="align-middle fw-medium">Export Excel (CSV) Report</span>
                </a>
                <a href="export_pdf.php" class="btn btn-outline-dark text-start py-3 px-4 rounded-3 transition" target="_blank">
                    <i class="bi bi-file-earmark-pdf-fill me-2 fs-5 align-middle text-danger"></i>
                    <span class="align-middle fw-medium">Download PDF Summary</span>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Chart 1: Certificate Status -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 border-0 shadow-sm p-4 text-center">
            <h5 class="fw-bold mb-3 text-start text-dark">Certificate Distribution</h5>
            <div class="chart-container position-relative m-auto" style="height:220px; width:220px;">
                <canvas id="certStatusChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Chart 2: Verification Results -->
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 border-0 shadow-sm p-4 text-center">
            <h5 class="fw-bold mb-3 text-start text-dark">Verification Audit</h5>
            <div class="chart-container position-relative m-auto" style="height:220px; width:220px;">
                <canvas id="verificationChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Lists Row -->
<div class="row g-4 mb-4">
    <!-- Recent Verification Log Table -->
    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Verifications</h5>
                <a href="verifications.php" class="btn btn-sm btn-light text-primary fw-medium">View All</a>
            </div>
            <div class="table-responsive p-3">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Cert No</th>
                            <th>Date & Time</th>
                            <th>IP Address</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_verifications)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No lookups recorded yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_verifications as $log): ?>
                                <tr>
                                    <td class="fw-semibold text-primary"><?php echo escape($log['certificate_number']); ?></td>
                                    <td><?php echo format_date($log['date_time_verified']) . ' ' . date('H:i', strtotime($log['date_time_verified'])); ?></td>
                                    <td><code class="text-dark small"><?php echo escape($log['ip_address']); ?></code></td>
                                    <td>
                                        <?php if ($log['verification_result'] === 'Valid'): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success px-2 py-1 rounded">Valid</span>
                                        <?php elseif ($log['verification_result'] === 'Expired'): ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning px-2 py-1 rounded">Expired</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger px-2 py-1 rounded">Invalid</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Recent Administrative Activity (Audit Logs) -->
    <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-shield-lock me-2 text-secondary"></i>Recent Admin Actions</h5>
                <a href="audit_logs.php" class="btn btn-sm btn-light text-secondary fw-medium">View All</a>
            </div>
            <div class="table-responsive p-3">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_audit_logs)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No actions logged yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_audit_logs as $audit): ?>
                                <tr>
                                    <td><strong class="text-dark"><?php echo escape($audit['admin_name']); ?></strong></td>
                                    <td><span class="badge bg-secondary px-2 py-1 rounded"><?php echo escape($audit['action']); ?></span></td>
                                    <td class="text-truncate small" style="max-width: 200px;"><?php echo escape($audit['details']); ?></td>
                                    <td><code class="text-dark small"><?php echo escape($audit['ip_address']); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart JS Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Certificate Status Distribution Chart
    const ctxCert = document.getElementById('certStatusChart').getContext('2d');
    new Chart(ctxCert, {
        type: 'doughnut',
        data: {
            labels: ['Valid', 'Expired', 'Revoked'],
            datasets: [{
                data: [<?php echo $valid_certs; ?>, <?php echo $expired_certs; ?>, <?php echo $revoked_certs; ?>],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            },
            cutout: '70%'
        }
    });
    
    // 2. Verification Log Distribution Chart
    const ctxVer = document.getElementById('verificationChart').getContext('2d');
    new Chart(ctxVer, {
        type: 'pie',
        data: {
            labels: ['Valid Lookups', 'Expired Lookups', 'Invalid Lookups'],
            datasets: [{
                data: [<?php echo $ver_valid; ?>, <?php echo $ver_expired; ?>, <?php echo $ver_invalid; ?>],
                backgroundColor: ['rgba(16, 185, 129, 0.85)', 'rgba(245, 158, 11, 0.85)', 'rgba(239, 68, 68, 0.85)'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
