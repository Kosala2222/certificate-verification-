<?php
/**
 * CPSTL Certificate Verification System
 * Administrative Audit Logs Viewer
 */

$page_title = "Audit Logs";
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
        $query_where = " WHERE a.full_name LIKE ? OR a.username LIKE ? OR al.action LIKE ? OR al.details LIKE ? OR al.ip_address LIKE ?";
        $search_param = "%$search%";
        $params = [$search_param, $search_param, $search_param, $search_param, $search_param];
    }
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM audit_logs al 
        JOIN admins a ON al.admin_id = a.id" . $query_where
    );
    $count_stmt->execute($params);
    $total_records = (int)$count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
    if ($total_pages < 1) $total_pages = 1;
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }
    
    // Fetch audit logs with admin details
    $stmt = $pdo->prepare("
        SELECT al.*, a.full_name as admin_name, a.role as admin_role 
        FROM audit_logs al 
        JOIN admins a ON al.admin_id = a.id 
        " . $query_where . " 
        ORDER BY al.created_at DESC 
        LIMIT $offset, $limit
    ");
    $stmt->execute($params);
    $audit_logs = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to query audit logs: " . $e->getMessage());
    $audit_logs = [];
    $total_records = 0;
    $total_pages = 1;
}
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h2 class="text-dark fw-bold mb-1">Administrative Audit Logs</h2>
        <p class="text-secondary">Security trail tracking all administrator actions and updates</p>
    </div>
</div>

<!-- Search Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="audit_logs.php" class="row g-3">
            <div class="col-12 col-md-9 col-lg-10">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search by Admin name, Action, Details, or IP..." value="<?php echo escape($search); ?>">
                </div>
            </div>
            <div class="col-12 col-md-3 col-lg-2 d-grid">
                <button type="submit" class="btn btn-dark fw-medium">Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Audit Table Card -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Administrator</th>
                    <th>Action Executed</th>
                    <th>Details</th>
                    <th>IP Address</th>
                    <th class="pe-4">Timestamp</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($audit_logs)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-shield-lock-fill fs-1 d-block mb-2 text-secondary"></i>
                            No audit logs found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($audit_logs as $audit): ?>
                        <tr>
                            <td class="ps-4 text-muted small">#<?php echo $audit['id']; ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo escape($audit['admin_name']); ?></div>
                                <span class="badge bg-secondary-subtle text-secondary small px-2 py-0.5" style="font-size:0.75rem;"><?php echo escape($audit['admin_role']); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-navy-subtle text-primary border border-primary-subtle px-2 py-1"><?php echo escape($audit['action']); ?></span>
                            </td>
                            <td class="small text-secondary" style="max-width: 300px; white-space: normal;"><?php echo escape($audit['details']); ?></td>
                            <td><code class="text-dark font-monospace small"><?php echo escape($audit['ip_address']); ?></code></td>
                            <td class="pe-4 small"><?php echo format_date($audit['created_at']) . ' ' . date('H:i:s', strtotime($audit['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination Footer -->
    <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-white border-0 py-3">
            <nav aria-label="Audit logs pagination">
                <ul class="pagination justify-content-center mb-0">
                    <!-- Previous page -->
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="audit_logs.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="audit_logs.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <!-- Next page -->
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="audit_logs.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" aria-label="Next">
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
