<?php
/**
 * CPSTL Certificate Verification System
 * Public Verification Logs Viewer
 */

$page_title = "Verification Logs";
require_once __DIR__ . '/includes/header.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Search filter
$search = sanitize_input($_GET['search'] ?? '');

try {
    // Build query conditions
    $query_where = "";
    $params = [];
    
    if (!empty($search)) {
        $query_where = " WHERE certificate_number LIKE ? OR ip_address LIKE ? OR verification_result LIKE ?";
        $search_param = "%$search%";
        $params = [$search_param, $search_param, $search_param];
    }
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM verification_logs" . $query_where);
    $count_stmt->execute($params);
    $total_records = (int)$count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
    if ($total_pages < 1) $total_pages = 1;
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }
    
    // Fetch logs
    $stmt = $pdo->prepare("
        SELECT * FROM verification_logs " . $query_where . " 
        ORDER BY date_time_verified DESC 
        LIMIT $offset, $limit
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to query verification logs: " . $e->getMessage());
    $logs = [];
    $total_records = 0;
    $total_pages = 1;
}
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h2 class="text-dark fw-bold mb-1">Public Verification Logs</h2>
        <p class="text-secondary">Audit history of all certificate verification lookups</p>
    </div>
</div>

<!-- Search Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="verifications.php" class="row g-3">
            <div class="col-12 col-md-9 col-lg-10">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search by Certificate Number, IP, or Result..." value="<?php echo escape($search); ?>">
                </div>
            </div>
            <div class="col-12 col-md-3 col-lg-2 d-grid">
                <button type="submit" class="btn btn-dark fw-medium">Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table Card -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Certificate Number</th>
                    <th>Date & Time</th>
                    <th>IP Address</th>
                    <th>User Agent</th>
                    <th class="pe-4">Result</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-journal-text fs-1 d-block mb-2 text-secondary"></i>
                            No verification logs found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="ps-4 text-muted small">#<?php echo $log['id']; ?></td>
                            <td>
                                <span class="fw-bold text-dark"><?php echo escape($log['certificate_number']); ?></span>
                            </td>
                            <td><?php echo format_date($log['date_time_verified']) . ' ' . date('H:i:s', strtotime($log['date_time_verified'])); ?></td>
                            <td><code class="text-dark font-monospace small"><?php echo escape($log['ip_address']); ?></code></td>
                            <td class="text-truncate text-secondary small" style="max-width: 250px;" title="<?php echo escape($log['user_agent']); ?>">
                                <?php echo escape($log['user_agent']); ?>
                            </td>
                            <td class="pe-4">
                                <?php if ($log['verification_result'] === 'Valid'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Valid</span>
                                <?php elseif ($log['verification_result'] === 'Expired'): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle px-2 py-1"><i class="bi bi-clock-fill me-1"></i>Expired</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-slash-circle-fill me-1"></i>Invalid</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination Footer -->
    <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-white border-0 py-3">
            <nav aria-label="Verification logs pagination">
                <ul class="pagination justify-content-center mb-0">
                    <!-- Previous page -->
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="verifications.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="verifications.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <!-- Next page -->
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="verifications.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
