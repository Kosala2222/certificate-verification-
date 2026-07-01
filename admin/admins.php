<?php
/**
 * CPSTL Certificate Verification System
 * Administrative Accounts Management (Super Admin Only)
 */

$page_title = "Manage Admins";
require_once __DIR__ . '/includes/header.php';

// Enforce Super Admin role restriction
require_super_admin();

$error_message = '';
$success_message = '';

$admin_id = $_SESSION['admin_id'];

// Handle CRUD submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize_input($_POST['action'] ?? '');
    
    // Validate CSRF
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error_message = 'Security validation failed (Invalid CSRF token).';
    } else {
        switch ($action) {
            case 'add':
                $username = sanitize_input($_POST['username'] ?? '');
                $full_name = sanitize_input($_POST['full_name'] ?? '');
                $email = sanitize_input($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = sanitize_input($_POST['role'] ?? 'Admin');
                $status = sanitize_input($_POST['status'] ?? 'Active');
                
                if (empty($username) || empty($full_name) || empty($email) || empty($password)) {
                    $error_message = 'All fields are required to register an administrator.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error_message = 'Invalid email address format.';
                } else {
                    try {
                        // Check uniqueness
                        $check_stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? OR email = ?");
                        $check_stmt->execute([$username, $email]);
                        if ($check_stmt->fetch()) {
                            $error_message = 'Username or email address already registered.';
                        } else {
                            // Hash password
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            
                            // Insert
                            $stmt = $pdo->prepare("
                                INSERT INTO admins (username, password, email, full_name, role, status) 
                                VALUES (?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$username, $hashed_password, $email, $full_name, $role, $status]);
                            
                            // Log action
                            log_audit_action($pdo, $admin_id, 'Create Admin', "Registered administrator account: $username ($role)");
                            $success_message = "Administrator account '$username' created successfully.";
                        }
                    } catch (PDOException $e) {
                        error_log("Failed to create admin account: " . $e->getMessage());
                        $error_message = 'Database error occurred. Please try again.';
                    }
                }
                break;

            case 'edit':
                $id = (int)($_POST['id'] ?? 0);
                $full_name = sanitize_input($_POST['full_name'] ?? '');
                $email = sanitize_input($_POST['email'] ?? '');
                $password = $_POST['password'] ?? ''; // Optional password update
                $role = sanitize_input($_POST['role'] ?? 'Admin');
                $status = sanitize_input($_POST['status'] ?? 'Active');
                
                if ($id <= 0 || empty($full_name) || empty($email)) {
                    $error_message = 'ID, Full Name, and Email are required.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error_message = 'Invalid email address format.';
                } else {
                    try {
                        // Check uniqueness excluding current ID
                        $check_stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
                        $check_stmt->execute([$email, $id]);
                        if ($check_stmt->fetch()) {
                            $error_message = 'This email address is already in use by another admin.';
                        } else {
                            // Update core details
                            $stmt = $pdo->prepare("
                                UPDATE admins 
                                SET email = ?, full_name = ?, role = ?, status = ? 
                                WHERE id = ?
                            ");
                            $stmt->execute([$email, $full_name, $role, $status, $id]);
                            
                            // Log action detail
                            $details = "Updated admin details: ID $id ($role, $status)";
                            
                            // Optional password update
                            if (!empty($password)) {
                                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                                $pw_stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                                $pw_stmt->execute([$hashed_password, $id]);
                                $details .= " & password reset";
                            }
                            
                            log_audit_action($pdo, $admin_id, 'Edit Admin', $details);
                            $success_message = "Administrator account updated successfully.";
                        }
                    } catch (PDOException $e) {
                        error_log("Failed to update admin account: " . $e->getMessage());
                        $error_message = 'Database error occurred. Please try again.';
                    }
                }
                break;
            case 'change_password':
                $id = (int)($_POST['id'] ?? 0);
                $new_password = $_POST['new_password'] ?? '';
                if ($id <= 0 || empty($new_password)) {
                    $error_message = 'Valid ID and new password are required.';
                } else {
                    try {
                        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                        $stmt->execute([$hashed, $id]);
                        log_audit_action($pdo, $admin_id, 'Change Admin Password', "Changed password for admin ID $id");
                        $success_message = "Password updated successfully.";
                    } catch (PDOException $e) {
                        error_log("Failed to change admin password: " . $e->getMessage());
                        $error_message = 'Database error occurred.';
                    }
                }
                break;
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                
                if ($id <= 0) {
                    $error_message = 'Invalid administrator ID.';
                } elseif ($id === $admin_id) {
                    $error_message = 'You cannot delete your own account.';
                } else {
                    try {
                        // Get name
                        $name_stmt = $pdo->prepare("SELECT username FROM admins WHERE id = ?");
                        $name_stmt->execute([$id]);
                        $username = $name_stmt->fetchColumn() ?: "ID $id";
                        
                        // Delete
                        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
                        $stmt->execute([$id]);
                        
                        log_audit_action($pdo, $admin_id, 'Delete Admin', "Deleted administrator account: $username (ID: $id)");
                        $success_message = "Administrator account '$username' deleted successfully.";
                    } catch (PDOException $e) {
                        error_log("Failed to delete admin account: " . $e->getMessage());
                        $error_message = 'Database error occurred. Please try again.';
                    }
                }
                break;
        }
    }
}

// Fetch all administrators
try {
    $admins = $pdo->query("SELECT id, username, email, full_name, role, status, created_at FROM admins ORDER BY id ASC")->fetchAll();
} catch (PDOException $e) {
    error_log("Failed to query admins list: " . $e->getMessage());
    $admins = [];
}
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h2 class="text-dark fw-bold mb-1">Administrator Registry</h2>
        <p class="text-secondary">Manage administrative accounts and assign roles</p>
    </div>
    <button type="button" class="btn btn-primary fw-medium px-4 py-2" data-bs-toggle="modal" data-bs-target="#addAdminModal">
        <i class="bi bi-person-fill-add me-2"></i>Add Administrator
    </button>
</div>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo escape($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?php echo escape($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Admin Accounts List Card -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email Address</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin_user): ?>
                    <tr>
                        <td class="ps-4 text-muted"><?php echo $admin_user['id']; ?></td>
                        <td>
                            <strong class="text-dark d-block"><?php echo escape($admin_user['full_name']); ?></strong>
                            <small class="text-muted">Created: <?php echo date("M d, Y", strtotime($admin_user['created_at'])); ?></small>
                        </td>
                        <td><code class="text-navy"><?php echo escape($admin_user['username']); ?></code></td>
                        <td><?php echo escape($admin_user['email']); ?></td>
                        <td>
                            <?php if ($admin_user['role'] === 'Super Admin'): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-shield-fill-check me-1"></i>Super Admin</span>
                            <?php elseif ($admin_user['role'] === 'Admin'): ?>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle px-2 py-1"><i class="bi bi-shield-fill me-1"></i>Admin</span>
                            <?php else: ?>
                                <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle px-2 py-1"><i class="bi bi-person-fill me-1"></i>User</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($admin_user['status'] === 'Active'): ?>
                                <span class="badge bg-success px-2 py-1 rounded">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary px-2 py-1 rounded">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <!-- Edit Button -->
                            <button class="btn btn-sm btn-outline-secondary edit-admin-btn me-1" 
                                    data-id="<?php echo $admin_user['id']; ?>"
                                    data-name="<?php echo escape($admin_user['full_name']); ?>"
                                    data-email="<?php echo escape($admin_user['email']); ?>"
                                    data-role="<?php echo $admin_user['role']; ?>"
                                    data-status="<?php echo $admin_user['status']; ?>"
                                    title="Edit details">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        <button class="btn btn-sm btn-outline-warning change-pw-btn me-1" 
                                data-id="<?php echo $admin_user['id']; ?>"
                                title="Change password">
                            <i class="bi bi-key"></i>
                        </button>
                            
                            <!-- Delete Button (block deleting yourself) -->
                            <?php if ($admin_user['id'] !== $admin_id): ?>
                                <button class="btn btn-sm btn-outline-danger delete-admin-btn"
                                        data-id="<?php echo $admin_user['id']; ?>"
                                        data-username="<?php echo escape($admin_user['username']); ?>"
                                        title="Delete admin account">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-light text-muted border-0" disabled title="You cannot delete yourself">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- =======================================================
     MODALS
     ======================================================= -->

<!-- Add Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1" aria-labelledby="addAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold" id="addAdminModalLabel"><i class="bi bi-person-fill-add me-2"></i>Add Administrator Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admins.php">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    
                    <!-- Username -->
                    <div class="mb-3">
                        <label for="add_username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="add_username" name="username" required placeholder="E.g. safety_officer">
                    </div>
                    
                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="add_full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="add_full_name" name="full_name" required placeholder="E.g. Amal Perera">
                    </div>
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="add_email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="add_email" name="email" required placeholder="E.g. amal@cpstl.lk">
                    </div>
                    
                    <!-- Password -->
                    <div class="mb-3">
                        <label for="add_password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="add_password" name="password" required placeholder="Minimum 6 characters">
                    </div>
                    
                    <!-- Role & Status -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="add_role" class="form-label fw-semibold">Role</label>
                            <select class="form-select" id="add_role" name="role">
                                <option value="User" selected>User (Standard)</option>
                                <option value="Admin">Admin (Staff)</option>
                                <option value="Super Admin">Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="add_status" class="form-label fw-semibold">Status</label>
                            <select class="form-select" id="add_status" name="status">
                                <option value="Active" selected>Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Admin Modal -->
<div class="modal fade" id="editAdminModal" tabindex="-1" aria-labelledby="editAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold" id="editAdminModalLabel"><i class="bi bi-pencil-square me-2"></i>Modify Admin Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admins.php">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <!-- Full Name -->
                    <div class="mb-3">
                        <label for="edit_full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                    </div>
                    
                    <!-- Email -->
                    <div class="mb-3">
                        <label for="edit_email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    
                    <!-- Password reset (Optional) -->
                    <div class="mb-3">
                        <label for="edit_password" class="form-label fw-semibold">Reset Password</label>
                        <input type="password" class="form-control" id="edit_password" name="password" placeholder="Leave blank to keep current password">
                    </div>
                    
                    <!-- Role & Status -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_role" class="form-label fw-semibold">Role</label>
                            <select class="form-select" id="edit_role" name="role">
                                <option value="User">User (Standard)</option>
                                <option value="Admin">Admin (Staff)</option>
                                <option value="Super Admin">Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_status" class="form-label fw-semibold">Status</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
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
<div class="modal fade" id="deleteAdminModal" tabindex="-1" aria-labelledby="deleteAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title fw-bold" id="deleteAdminModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Admin Account?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-0">Are you sure you want to delete administrator <strong id="delete_username_display"></strong>?</p>
                <small class="text-danger d-block mt-2"><i class="bi bi-info-circle me-1"></i>All audit logs associated with this user will be maintained but unlinked.</small>
            </div>
            <div class="modal-footer border-0 justify-content-center p-3 bg-light">
                <form method="POST" action="admins.php" class="w-100 d-flex gap-2">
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

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-white border-0">
                <h5 class="modal-title fw-bold" id="changePasswordModalLabel"><i class="bi bi-key me-2"></i>Change Administrator Password</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admins.php">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" id="change_pw_id" name="id">
                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-semibold">New Password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required placeholder="Enter new password">
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Edit Modal triggers
    const editModal = new bootstrap.Modal(document.getElementById('editAdminModal'));
    document.querySelectorAll(".edit-admin-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_id").value = this.getAttribute("data-id");
            document.getElementById("edit_full_name").value = this.getAttribute("data-name");
            document.getElementById("edit_email").value = this.getAttribute("data-email");
            document.getElementById("edit_role").value = this.getAttribute("data-role");
            document.getElementById("edit_status").value = this.getAttribute("data-status");
            document.getElementById("edit_password").value = ""; // Always reset password input view
            
            editModal.show();
        });
    });

    // Delete Modal triggers
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteAdminModal'));
    document.querySelectorAll(".delete-admin-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("delete_id").value = this.getAttribute("data-id");
            document.getElementById("delete_username_display").textContent = this.getAttribute("data-username");
            
            deleteModal.show();
        });
    });
    // Change Password Modal triggers
    const changePwModal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
    document.querySelectorAll(".change-pw-btn").forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("change_pw_id").value = this.getAttribute("data-id");
            changePwModal.show();
        });
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
