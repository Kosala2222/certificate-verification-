<?php
/**
 * CPSTL Certificate Verification System
 * Certificate Management Dashboard
 */

$page_title = "Manage Certificates";
require_once __DIR__ . '/includes/header.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Search & Status filters
$search = sanitize_input($_GET['search'] ?? '');
$status_filter = sanitize_input($_GET['status'] ?? '');

try {
    // 1. Proactively run auto-expiry updates
    $pdo->query("UPDATE certificates SET certificate_status = 'Expired' WHERE certificate_status = 'Valid' AND valid_until < CURDATE()");
    
    // 2. Fetch all trainees for dropdown selections
    $trainees_list = $pdo->query("SELECT id, full_name, nic, passport FROM trainees ORDER BY full_name ASC")->fetchAll();
    
    // 3. Build query parameters
    $query_where = " WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query_where .= " AND (c.certificate_number LIKE ? OR t.full_name LIKE ? OR t.nic LIKE ? OR t.passport LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if (!empty($status_filter)) {
        $query_where .= " AND c.certificate_status = ?";
        $params[] = $status_filter;
    }
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM certificates c 
        JOIN trainees t ON c.trainee_id = t.id" . $query_where
    );
    $count_stmt->execute($params);
    $total_records = (int)$count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
    if ($total_pages < 1) $total_pages = 1;
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }
    
    // Fetch certificates with trainee data
    $stmt = $pdo->prepare("
        SELECT c.*, t.full_name as trainee_name, t.nic as trainee_nic, t.passport as trainee_passport 
        FROM certificates c 
        JOIN trainees t ON c.trainee_id = t.id 
        " . $query_where . " 
        ORDER BY c.id DESC 
        LIMIT $offset, $limit
    ");
    $stmt->execute($params);
    $certificates = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to query certificates: " . $e->getMessage());
    $certificates = [];
    $trainees_list = [];
    $total_records = 0;
    $total_pages = 1;
}
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h2 class="text-dark fw-bold mb-1">Training Certificates</h2>
        <p class="text-secondary">Issue, verify, and manage Fire & Safety program certificates</p>
    </div>
    <?php if ($_SESSION['admin_role'] !== 'User'): ?>
        <button type="button" class="btn btn-primary fw-medium px-4 py-2" data-bs-toggle="modal" data-bs-target="#addCertificateModal">
            <i class="bi bi-patch-plus-fill me-2"></i>Issue Certificate
        </button>
    <?php endif; ?>
</div>

<!-- Search & Filtering Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="certificates.php" class="row g-3">
            <!-- Search Text -->
            <div class="col-12 col-md-6 col-lg-7">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search by Cert No, Name, NIC, Passport..." value="<?php echo escape($search); ?>">
                </div>
            </div>
            
            <!-- Status Filter -->
            <div class="col-12 col-md-3 col-lg-3">
                <select name="status" class="form-select">
                    <option value="">-- All Statuses --</option>
                    <option value="Valid" <?php echo ($status_filter === 'Valid') ? 'selected' : ''; ?>>Valid</option>
                    <option value="Expired" <?php echo ($status_filter === 'Expired') ? 'selected' : ''; ?>>Expired</option>
                    <option value="Revoked" <?php echo ($status_filter === 'Revoked') ? 'selected' : ''; ?>>Revoked</option>
                </select>
            </div>
            
            <!-- Submit Button -->
            <div class="col-12 col-md-3 col-lg-2 d-grid">
                <button type="submit" class="btn btn-dark fw-medium">Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Table Card -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Cert Number</th>
                    <th>Trainee Details</th>
                    <th>Date of Issue</th>
                    <th>Valid Until</th>
                    <th>Status</th>
                    <th>QR Code</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($certificates)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-patch-question fs-1 d-block mb-2 text-secondary"></i>
                            No certificates found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($certificates as $cert): ?>
                        <tr>
                            <td class="ps-4">
                                <span class="fw-bold text-dark fs-6"><?php echo escape($cert['certificate_number']); ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo escape($cert['trainee_name']); ?></div>
                                <div class="text-secondary small">
                                    <?php if(!empty($cert['trainee_nic'])): ?>
                                        NIC: <?php echo escape($cert['trainee_nic']); ?>
                                    <?php elseif(!empty($cert['trainee_passport'])): ?>
                                        Passport: <?php echo escape($cert['trainee_passport']); ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo format_date($cert['date_of_issue']); ?></td>
                            <td><?php echo format_date($cert['valid_until']); ?></td>
                            <td>
                                <?php if ($cert['certificate_status'] === 'Valid'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Valid</span>
                                <?php elseif ($cert['certificate_status'] === 'Expired'): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle px-2 py-1"><i class="bi bi-clock-fill me-1"></i>Expired</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-slash-circle-fill me-1"></i>Revoked</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($cert['qr_code_path'])): ?>
                                    <a href="../public/<?php echo escape($cert['qr_code_path']); ?>" target="_blank" title="View QR Code">
                                        <img src="../public/<?php echo escape($cert['qr_code_path']); ?>" alt="QR" class="img-thumbnail" style="width: 40px; height: 40px;">
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">None</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="print_cert.php?id=<?php echo $cert['id']; ?>" class="btn btn-sm btn-outline-primary me-1" target="_blank" title="Print details">
                                    <i class="bi bi-printer-fill"></i>
                                </a>
                                <?php if ($_SESSION['admin_role'] !== 'User'): ?>
                                    <button class="btn btn-sm btn-outline-secondary me-1 edit-btn" data-id="<?php echo $cert['id']; ?>" title="Edit Details">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?php echo $cert['id']; ?>" data-certno="<?php echo escape($cert['certificate_number']); ?>" title="Delete Certificate">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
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
            <nav aria-label="Certificate directory pagination">
                <ul class="pagination justify-content-center mb-0">
                    <!-- Previous page -->
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="certificates.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="certificates.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <!-- Next page -->
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="certificates.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- =======================================================
     MODALS FOR CRUD OPERATIONS
     ======================================================= -->

<?php if ($_SESSION['admin_role'] !== 'User'): ?>
<!-- Add Certificate Modal -->
<div class="modal fade" id="addCertificateModal" tabindex="-1" aria-labelledby="addCertificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="addCertificateModalLabel"><i class="bi bi-patch-plus-fill me-2"></i>Issue New Certificate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addCertificateForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    
                    <!-- Trainee Dropdown -->
                    <div class="mb-3">
                        <label for="add_trainee_id" class="form-label fw-semibold">Select Trainee <span class="text-danger">*</span></label>
                        <select class="form-select" id="add_trainee_id" name="trainee_id" required>
                            <option value="">-- Choose Trainee --</option>
                            <?php foreach ($trainees_list as $t): ?>
                                <option value="<?php echo $t['id']; ?>">
                                    <?php 
                                        $id_info = !empty($t['nic']) ? "NIC: " . $t['nic'] : (!empty($t['passport']) ? "Pass: " . $t['passport'] : "No ID");
                                        echo escape($t['full_name']) . " (" . $id_info . ")"; 
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Course Title -->
                    <div class="mb-3">
                        <label for="add_program_name" class="form-label fw-semibold">Training Course Program <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="add_program_name" name="training_program_name" required value="Fire and Safety Training Program for Flammable Liquid Transport">
                    </div>
                    
                    <div class="row">
                        <!-- Start Date -->
                        <div class="col-md-6 mb-3">
                            <label for="add_start_date" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="add_start_date" name="training_start_date" required>
                        </div>
                        <!-- End Date -->
                        <div class="col-md-6 mb-3">
                            <label for="add_end_date" class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="add_end_date" name="training_end_date" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Date of Issue -->
                        <div class="col-md-6 mb-3">
                            <label for="add_issue_date" class="form-label fw-semibold">Date of Issue <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="add_issue_date" name="date_of_issue" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <!-- Valid Until -->
                        <div class="col-md-6 mb-3">
                            <label for="add_valid_until" class="form-label fw-semibold">Valid Until <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="add_valid_until" name="valid_until" required>
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="mb-3">
                        <label for="add_status" class="form-label fw-semibold">Initial Status</label>
                        <select class="form-select" id="add_status" name="certificate_status">
                            <option value="Valid" selected>Valid</option>
                            <option value="Expired">Expired</option>
                            <option value="Revoked">Revoked</option>
                        </select>
                    </div>
                    
                    <!-- Error box inside modal -->
                    <div class="alert alert-danger d-none" id="addCertificateError"></div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">Generate & Issue</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Certificate Modal -->
<div class="modal fade" id="editCertificateModal" tabindex="-1" aria-labelledby="editCertificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold" id="editCertificateModalLabel"><i class="bi bi-pencil-square me-2"></i>Modify Certificate Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCertificateForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <!-- Trainee selector (disabled for consistency, select alternative if needed) -->
                    <div class="mb-3">
                        <label for="edit_trainee_id" class="form-label fw-semibold">Trainee</label>
                        <select class="form-select" id="edit_trainee_id" name="trainee_id" required>
                            <?php foreach ($trainees_list as $t): ?>
                                <option value="<?php echo $t['id']; ?>">
                                    <?php echo escape($t['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Course Title -->
                    <div class="mb-3">
                        <label for="edit_program_name" class="form-label fw-semibold">Training Course Program <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_program_name" name="training_program_name" required>
                    </div>
                    
                    <div class="row">
                        <!-- Start Date -->
                        <div class="col-md-6 mb-3">
                            <label for="edit_start_date" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_start_date" name="training_start_date" required>
                        </div>
                        <!-- End Date -->
                        <div class="col-md-6 mb-3">
                            <label for="edit_end_date" class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_end_date" name="training_end_date" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Date of Issue -->
                        <div class="col-md-6 mb-3">
                            <label for="edit_issue_date" class="form-label fw-semibold">Date of Issue <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_issue_date" name="date_of_issue" required>
                        </div>
                        <!-- Valid Until -->
                        <div class="col-md-6 mb-3">
                            <label for="edit_valid_until" class="form-label fw-semibold">Valid Until <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="edit_valid_until" name="valid_until" required>
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="mb-3">
                        <label for="edit_status" class="form-label fw-semibold">Certificate Status</label>
                        <select class="form-select" id="edit_status" name="certificate_status">
                            <option value="Valid">Valid</option>
                            <option value="Expired">Expired</option>
                            <option value="Revoked">Revoked</option>
                        </select>
                    </div>
                    
                    <!-- Error box inside modal -->
                    <div class="alert alert-danger d-none" id="editCertificateError"></div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark fw-semibold px-4">Update Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteCertificateModal" tabindex="-1" aria-labelledby="deleteCertificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title fw-bold" id="deleteCertificateModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Certificate?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-0">Are you sure you want to delete certificate <strong id="delete_cert_no"></strong>?</p>
                <small class="text-danger d-block mt-2"><i class="bi bi-info-circle me-1"></i>This action will remove the record and QR code from disk.</small>
                
                <!-- Error box inside modal -->
                <div class="alert alert-danger d-none mt-3" id="deleteCertificateError"></div>
            </div>
            <div class="modal-footer border-0 justify-content-center p-3 bg-light">
                <form id="deleteCertificateForm" class="w-100 d-flex gap-2">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" id="delete_id" name="id">
                    
                    <button type="button" class="btn btn-secondary w-50 fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger w-50 fw-semibold">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Auto-calculate expiry date (2 years from issue date)
    const addIssueInput = document.getElementById("add_issue_date");
    const addExpiryInput = document.getElementById("add_valid_until");
    
    function updateExpiryDate() {
        if (addIssueInput.value) {
            const issueDate = new Date(addIssueInput.value);
            issueDate.setFullYear(issueDate.getFullYear() + 2);
            // subtract 1 day for standard certificate validity boundaries
            issueDate.setDate(issueDate.getDate() - 1);
            
            const yyyy = issueDate.getFullYear();
            const mm = String(issueDate.getMonth() + 1).padStart(2, '0');
            const dd = String(issueDate.getDate()).padStart(2, '0');
            addExpiryInput.value = `${yyyy}-${mm}-${dd}`;
        }
    }
    
    if (addIssueInput && addExpiryInput) {
        addIssueInput.addEventListener("change", updateExpiryDate);
        updateExpiryDate(); // Run once on init
    }

    // -------------------------------------------------------------
    // ISSUE CERTIFICATE
    // -------------------------------------------------------------
    const addForm = document.getElementById("addCertificateForm");
    const addError = document.getElementById("addCertificateError");
    
    addForm.addEventListener("submit", function(e) {
        e.preventDefault();
        addError.classList.add("d-none");
        
        const formData = new FormData(addForm);
        
        fetch("ajax/certificate_handler.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                addError.textContent = data.message;
                addError.classList.remove("d-none");
            }
        })
        .catch(err => {
            console.error(err);
            addError.textContent = "An error occurred. Please try again.";
            addError.classList.remove("d-none");
        });
    });
    
    // -------------------------------------------------------------
    // EDIT CERTIFICATE DETAILS
    // -------------------------------------------------------------
    const editModal = new bootstrap.Modal(document.getElementById('editCertificateModal'));
    const editForm = document.getElementById("editCertificateForm");
    const editError = document.getElementById("editCertificateError");
    
    document.querySelectorAll(".edit-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            editError.classList.add("d-none");
            
            fetch(`ajax/certificate_handler.php?action=get&id=${id}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const cert = data.data.certificate;
                    document.getElementById("edit_id").value = cert.id;
                    document.getElementById("edit_trainee_id").value = cert.trainee_id;
                    document.getElementById("edit_program_name").value = cert.training_program_name;
                    document.getElementById("edit_start_date").value = cert.training_start_date;
                    document.getElementById("edit_end_date").value = cert.training_end_date;
                    document.getElementById("edit_issue_date").value = cert.date_of_issue;
                    document.getElementById("edit_valid_until").value = cert.valid_until;
                    document.getElementById("edit_status").value = cert.certificate_status;
                    
                    editModal.show();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert("Failed to load certificate details.");
            });
        });
    });
    
    editForm.addEventListener("submit", function(e) {
        e.preventDefault();
        editError.classList.add("d-none");
        
        const formData = new FormData(editForm);
        
        fetch("ajax/certificate_handler.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                editError.textContent = data.message;
                editError.classList.remove("d-none");
            }
        })
        .catch(err => {
            console.error(err);
            editError.textContent = "An error occurred. Please try again.";
            editError.classList.remove("d-none");
        });
    });
    
    // -------------------------------------------------------------
    // DELETE CERTIFICATE
    // -------------------------------------------------------------
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteCertificateModal'));
    const deleteForm = document.getElementById("deleteCertificateForm");
    const deleteError = document.getElementById("deleteCertificateError");
    
    document.querySelectorAll(".delete-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            const certNo = this.getAttribute("data-certno");
            
            document.getElementById("delete_id").value = id;
            document.getElementById("delete_cert_no").textContent = certNo;
            deleteError.classList.add("d-none");
            
            deleteModal.show();
        });
    });
    
    deleteForm.addEventListener("submit", function(e) {
        e.preventDefault();
        deleteError.classList.add("d-none");
        
        const formData = new FormData(deleteForm);
        
        fetch("ajax/certificate_handler.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                deleteError.textContent = data.message;
                deleteError.classList.remove("d-none");
            }
        })
        .catch(err => {
            console.error(err);
            deleteError.textContent = "An error occurred. Please try again.";
            deleteError.classList.remove("d-none");
        });
    });
});
</script>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
