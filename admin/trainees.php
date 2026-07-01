<?php
/**
 * CPSTL Certificate Verification System
 * Trainee Management Dashboard
 */

$page_title = "Manage Trainees";
require_once __DIR__ . '/includes/header.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Search filter
$search = sanitize_input($_GET['search'] ?? '');

try {
    // Construct search query
    $query_where = "";
    $params = [];
    
    if (!empty($search)) {
        $query_where = " WHERE full_name LIKE ? OR nic LIKE ? OR passport LIKE ? OR phone LIKE ? OR email LIKE ?";
        $search_param = "%$search%";
        $params = [$search_param, $search_param, $search_param, $search_param, $search_param];
    }
    
    // Get total count for pagination
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM trainees" . $query_where);
    $count_stmt->execute($params);
    $total_records = (int)$count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
    if ($total_pages < 1) $total_pages = 1;
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }
    
    // Fetch records
    $stmt = $pdo->prepare("SELECT * FROM trainees" . $query_where . " ORDER BY id DESC LIMIT $offset, $limit");
    $stmt->execute($params);
    $trainees = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to query trainees: " . $e->getMessage());
    $trainees = [];
    $total_records = 0;
    $total_pages = 1;
}
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h2 class="text-dark fw-bold mb-1">Trainee Directory</h2>
        <p class="text-secondary">Register and manage CPSTL training course participants</p>
    </div>
    <?php if ($_SESSION['admin_role'] !== 'User'): ?>
        <button type="button" class="btn btn-primary fw-medium px-4 py-2" data-bs-toggle="modal" data-bs-target="#addTraineeModal">
            <i class="bi bi-person-plus-fill me-2"></i>Register Trainee
        </button>
    <?php endif; ?>
</div>

<!-- Search & Filtering Bar -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="trainees.php" class="row g-3">
            <div class="col-12 col-md-9 col-lg-10">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search by name, NIC, Passport, phone, or email..." value="<?php echo escape($search); ?>">
                </div>
            </div>
            <div class="col-12 col-md-3 col-lg-2 d-grid">
                <button type="submit" class="btn btn-dark fw-medium">Search</button>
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
                    <th class="ps-4">ID</th>
                    <th>Full Name</th>
                    <th>NIC / Passport</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <?php if ($_SESSION['admin_role'] !== 'User'): ?>
                        <th class="text-end pe-4">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($trainees)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                            No trainees found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($trainees as $trainee): ?>
                        <tr>
                            <td class="ps-4"><span class="text-muted fw-bold"><?php echo $trainee['id']; ?></span></td>
                            <td>
                                <div class="fw-semibold text-dark"><?php echo escape($trainee['full_name']); ?></div>
                            </td>
                            <td>
                                <?php if (!empty($trainee['nic'])): ?>
                                    <span class="badge bg-navy-subtle text-primary border border-primary-subtle px-2 py-1"><i class="bi bi-card-text me-1"></i>NIC: <?php echo escape($trainee['nic']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($trainee['passport'])): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 mt-1 mt-sm-0"><i class="bi bi-passport me-1"></i>Passport: <?php echo escape($trainee['passport']); ?></span>
                                <?php endif; ?>
                                <?php if (empty($trainee['nic']) && empty($trainee['passport'])): ?>
                                    <span class="text-muted small">Not provided</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo !empty($trainee['phone']) ? escape($trainee['phone']) : '<span class="text-muted small">N/A</span>'; ?></td>
                            <td><?php echo !empty($trainee['email']) ? escape($trainee['email']) : '<span class="text-muted small">N/A</span>'; ?></td>
                            <?php if ($_SESSION['admin_role'] !== 'User'): ?>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-outline-secondary me-1 edit-btn" data-id="<?php echo $trainee['id']; ?>" title="Edit Details">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning me-1 reset-pw-btn" data-id="<?php echo $trainee['id']; ?>" data-name="<?php echo escape($trainee['full_name']); ?>" title="Reset Password">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?php echo $trainee['id']; ?>" data-name="<?php echo escape($trainee['full_name']); ?>" title="Delete Trainee">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination Footer -->
    <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-white border-0 py-3">
            <nav aria-label="Trainee directory pagination">
                <ul class="pagination justify-content-center mb-0">
                    <!-- Previous page -->
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="trainees.php?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                    
                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="trainees.php?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <!-- Next page -->
                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="trainees.php?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" aria-label="Next">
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
<!-- Add Trainee Modal -->
<div class="modal fade" id="addTraineeModal" tabindex="-1" aria-labelledby="addTraineeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="addTraineeModalLabel"><i class="bi bi-person-plus-fill me-2"></i>Register New Trainee</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addTraineeForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    
                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="add_full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="add_full_name" name="full_name" required placeholder="E.g. John Doe">
                    </div>
                    
                    <div class="row">
                        <!-- NIC -->
                        <div class="col-md-6 mb-3">
                            <label for="add_nic" class="form-label fw-semibold">NIC Number</label>
                            <input type="text" class="form-control" id="add_nic" name="nic" placeholder="E.g. 199012345678">
                            <div class="form-text small">Use for national trainees</div>
                        </div>
                        
                        <!-- Passport -->
                        <div class="col-md-6 mb-3">
                            <label for="add_passport" class="form-label fw-semibold">Passport Number</label>
                            <input type="text" class="form-control" id="add_passport" name="passport" placeholder="E.g. N1234567A">
                            <div class="form-text small">Use for overseas trainees</div>
                        </div>
                    </div>
                    
                    <p class="text-muted small mt-n2 mb-3"><i class="bi bi-info-circle me-1"></i>At least NIC or Passport is required.</p>
                    
                    <!-- Phone -->
                    <div class="mb-3">
                        <label for="add_phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="text" class="form-control" id="add_phone" name="phone" placeholder="E.g. +94771234567">
                    </div>
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="add_email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="add_email" name="email" placeholder="E.g. john@example.com">
                    </div>
                    
                    <!-- Error box inside modal -->
                    <div class="alert alert-danger d-none" id="addTraineeError"></div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">Save Trainee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Trainee Modal -->
<div class="modal fade" id="editTraineeModal" tabindex="-1" aria-labelledby="editTraineeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold" id="editTraineeModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Trainee Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTraineeForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="edit_full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                    </div>
                    
                    <div class="row">
                        <!-- NIC -->
                        <div class="col-md-6 mb-3">
                            <label for="edit_nic" class="form-label fw-semibold">NIC Number</label>
                            <input type="text" class="form-control" id="edit_nic" name="nic">
                        </div>
                        
                        <!-- Passport -->
                        <div class="col-md-6 mb-3">
                            <label for="edit_passport" class="form-label fw-semibold">Passport Number</label>
                            <input type="text" class="form-control" id="edit_passport" name="passport">
                        </div>
                    </div>
                    
                    <p class="text-muted small mt-n2 mb-3"><i class="bi bi-info-circle me-1"></i>At least NIC or Passport is required.</p>
                    
                    <!-- Phone -->
                    <div class="mb-3">
                        <label for="edit_phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="text" class="form-control" id="edit_phone" name="phone">
                    </div>
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="edit_email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="edit_email" name="email">
                    </div>
                    
                    <!-- Error box inside modal -->
                    <div class="alert alert-danger d-none" id="editTraineeError"></div>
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
<div class="modal fade" id="deleteTraineeModal" tabindex="-1" aria-labelledby="deleteTraineeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title fw-bold" id="deleteTraineeModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Trainee?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-0">Are you sure you want to delete <strong id="delete_trainee_name"></strong>?</p>
                <small class="text-danger d-block mt-2"><i class="bi bi-info-circle me-1"></i>This action cannot be undone.</small>
                
                <!-- Error box inside modal -->
                <div class="alert alert-danger d-none mt-3" id="deleteTraineeError"></div>
            </div>
            <div class="modal-footer border-0 justify-content-center p-3 bg-light">
                <form id="deleteTraineeForm" class="w-100 d-flex gap-2">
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

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPwModal" tabindex="-1" aria-labelledby="resetPwModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-white border-0">
                <h5 class="modal-title fw-bold" id="resetPwModalLabel"><i class="bi bi-key me-2"></i>Reset Password?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-0">Reset password for <strong id="reset_trainee_name"></strong>?</p>
                <small class="text-warning-emphasis d-block mt-2"><i class="bi bi-info-circle me-1"></i>Password will be reset to their NIC or Passport number.</small>
                
                <div class="alert alert-danger d-none mt-3" id="resetPwError"></div>
            </div>
            <div class="modal-footer border-0 justify-content-center p-3 bg-light">
                <form id="resetPwForm" class="w-100 d-flex gap-2">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" id="reset_pw_id" name="id">
                    
                    <button type="button" class="btn btn-secondary w-50 fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning w-50 fw-semibold text-white">Reset</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // -------------------------------------------------------------
    // REGISTER/ADD TRAINEE
    // -------------------------------------------------------------
    const addForm = document.getElementById("addTraineeForm");
    const addError = document.getElementById("addTraineeError");
    
    addForm.addEventListener("submit", function(e) {
        e.preventDefault();
        addError.classList.add("d-none");
        
        const formData = new FormData(addForm);
        
        fetch("ajax/trainee_handler.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Success - reload page to see new trainee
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
    // EDIT TRAINEE DETAILS
    // -------------------------------------------------------------
    const editModal = new bootstrap.Modal(document.getElementById('editTraineeModal'));
    const editForm = document.getElementById("editTraineeForm");
    const editError = document.getElementById("editTraineeError");
    
    document.querySelectorAll(".edit-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            editError.classList.add("d-none");
            
            // Fetch current details
            fetch(`ajax/trainee_handler.php?action=get&id=${id}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const trainee = data.trainee;
                    document.getElementById("edit_id").value = trainee.id;
                    document.getElementById("edit_full_name").value = trainee.full_name;
                    document.getElementById("edit_nic").value = trainee.nic || "";
                    document.getElementById("edit_passport").value = trainee.passport || "";
                    document.getElementById("edit_phone").value = trainee.phone || "";
                    document.getElementById("edit_email").value = trainee.email || "";
                    
                    editModal.show();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert("Failed to fetch trainee details.");
            });
        });
    });
    
    editForm.addEventListener("submit", function(e) {
        e.preventDefault();
        editError.classList.add("d-none");
        
        const formData = new FormData(editForm);
        
        fetch("ajax/trainee_handler.php", {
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
    // DELETE TRAINEE
    // -------------------------------------------------------------
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteTraineeModal'));
    const deleteForm = document.getElementById("deleteTraineeForm");
    const deleteError = document.getElementById("deleteTraineeError");
    
    document.querySelectorAll(".delete-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            const name = this.getAttribute("data-name");
            
            document.getElementById("delete_id").value = id;
            document.getElementById("delete_trainee_name").textContent = name;
            deleteError.classList.add("d-none");
            
            deleteModal.show();
        });
    });
    
    deleteForm.addEventListener("submit", function(e) {
        e.preventDefault();
        deleteError.classList.add("d-none");
        
        const formData = new FormData(deleteForm);
        
        fetch("ajax/trainee_handler.php", {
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
    
    // -------------------------------------------------------------
    // RESET PASSWORD
    // -------------------------------------------------------------
    const resetPwModal = new bootstrap.Modal(document.getElementById('resetPwModal'));
    const resetPwForm = document.getElementById("resetPwForm");
    const resetPwError = document.getElementById("resetPwError");
    
    document.querySelectorAll(".reset-pw-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.getAttribute("data-id");
            const name = this.getAttribute("data-name");
            
            document.getElementById("reset_pw_id").value = id;
            document.getElementById("reset_trainee_name").textContent = name;
            resetPwError.classList.add("d-none");
            
            resetPwModal.show();
        });
    });
    
    resetPwForm.addEventListener("submit", function(e) {
        e.preventDefault();
        resetPwError.classList.add("d-none");
        
        const formData = new FormData(resetPwForm);
        
        fetch("ajax/trainee_handler.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                resetPwModal.hide();
            } else {
                resetPwError.textContent = data.message;
                resetPwError.classList.remove("d-none");
            }
        })
        .catch(err => {
            console.error(err);
            resetPwError.textContent = "An error occurred. Please try again.";
            resetPwError.classList.remove("d-none");
        });
    });
});
</script>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
