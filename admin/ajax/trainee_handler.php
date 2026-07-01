<?php
/**
 * CPSTL Certificate Verification System
 * AJAX Trainee Handler
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

// 1. Authenticate Admin
if (!is_admin_logged_in()) {
    send_json_response(false, 'Unauthorized access. Please log in.');
}

// Check session timeout
check_session_timeout();

// 2. Validate Request Type & Action
$action = sanitize_input($_POST['action'] ?? $_GET['action'] ?? '');
if (empty($action)) {
    send_json_response(false, 'No action specified.');
}

// Enforce role permission limits on AJAX actions (User role can only perform 'get')
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'User' && $action !== 'get') {
    send_json_response(false, 'Unauthorized action. Regular users are restricted to read-only views.');
}

// 3. For write operations, validate CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        send_json_response(false, 'Security validation failed (CSRF token invalid). Please refresh.');
    }
}

$admin_id = $_SESSION['admin_id'];

switch ($action) {
    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            send_json_response(false, 'Invalid trainee ID.');
        }
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM trainees WHERE id = ?");
            $stmt->execute([$id]);
            $trainee = $stmt->fetch();
            
            if ($trainee) {
                send_json_response(true, 'Trainee retrieved.', ['trainee' => $trainee]);
            } else {
                send_json_response(false, 'Trainee not found.');
            }
        } catch (PDOException $e) {
            error_log("Failed to get trainee: " . $e->getMessage());
            send_json_response(false, 'Database error occurred.');
        }
        break;

    case 'add':
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $nic = sanitize_input($_POST['nic'] ?? '');
        $passport = sanitize_input($_POST['passport'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        
        // Validation
        if (empty($full_name)) {
            send_json_response(false, 'Full Name is required.');
        }
        if (empty($nic) && empty($passport)) {
            send_json_response(false, 'At least NIC or Passport number must be provided.');
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json_response(false, 'Invalid email format.');
        }
        
        // Convert empty strings to NULL for DB unique keys
        $nic_val = !empty($nic) ? $nic : null;
        $passport_val = !empty($passport) ? $passport : null;
        
        try {
            // Check for duplicates
            if ($nic_val !== null) {
                $check_stmt = $pdo->prepare("SELECT id FROM trainees WHERE nic = ?");
                $check_stmt->execute([$nic_val]);
                if ($check_stmt->fetch()) {
                    send_json_response(false, 'A trainee with this NIC already exists.');
                }
            }
            if ($passport_val !== null) {
                $check_stmt = $pdo->prepare("SELECT id FROM trainees WHERE passport = ?");
                $check_stmt->execute([$passport_val]);
                if ($check_stmt->fetch()) {
                    send_json_response(false, 'A trainee with this Passport already exists.');
                }
            }
            
            // Insert Trainee
            $default_pw = !empty($nic_val) ? $nic_val : (!empty($passport_val) ? $passport_val : 'cpstl123');
            $hashed = password_hash($default_pw, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO trainees (full_name, nic, passport, phone, email, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $nic_val, $passport_val, $phone, $email, $hashed]);
            $new_id = $pdo->lastInsertId();
            
            // Log action
            log_audit_action($pdo, $admin_id, 'Add Trainee', "Registered new trainee: $full_name (ID: $new_id)");
            
            send_json_response(true, 'Trainee registered successfully.', ['id' => $new_id]);
        } catch (PDOException $e) {
            error_log("Failed to add trainee: " . $e->getMessage());
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    case 'edit':
        $id = (int)($_POST['id'] ?? 0);
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $nic = sanitize_input($_POST['nic'] ?? '');
        $passport = sanitize_input($_POST['passport'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        
        // Validation
        if ($id <= 0) {
            send_json_response(false, 'Invalid trainee ID.');
        }
        if (empty($full_name)) {
            send_json_response(false, 'Full Name is required.');
        }
        if (empty($nic) && empty($passport)) {
            send_json_response(false, 'At least NIC or Passport number must be provided.');
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            send_json_response(false, 'Invalid email format.');
        }
        
        $nic_val = !empty($nic) ? $nic : null;
        $passport_val = !empty($passport) ? $passport : null;
        
        try {
            // Check for duplicates excluding current record
            if ($nic_val !== null) {
                $check_stmt = $pdo->prepare("SELECT id FROM trainees WHERE nic = ? AND id != ?");
                $check_stmt->execute([$nic_val, $id]);
                if ($check_stmt->fetch()) {
                    send_json_response(false, 'Another trainee with this NIC already exists.');
                }
            }
            if ($passport_val !== null) {
                $check_stmt = $pdo->prepare("SELECT id FROM trainees WHERE passport = ? AND id != ?");
                $check_stmt->execute([$passport_val, $id]);
                if ($check_stmt->fetch()) {
                    send_json_response(false, 'Another trainee with this Passport already exists.');
                }
            }
            
            // Update Trainee
            $stmt = $pdo->prepare("UPDATE trainees SET full_name = ?, nic = ?, passport = ?, phone = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $nic_val, $passport_val, $phone, $email, $id]);
            
            // Log action
            log_audit_action($pdo, $admin_id, 'Edit Trainee', "Updated trainee details: $full_name (ID: $id)");
            
            send_json_response(true, 'Trainee details updated successfully.');
        } catch (PDOException $e) {
            error_log("Failed to update trainee: " . $e->getMessage());
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            send_json_response(false, 'Invalid trainee ID.');
        }
        
        try {
            // Check if trainee has certificates (pre-emptive check before database blocks it)
            $check_certs = $pdo->prepare("SELECT COUNT(*) FROM certificates WHERE trainee_id = ?");
            $check_certs->execute([$id]);
            $count = (int)$check_certs->fetchColumn();
            
            if ($count > 0) {
                send_json_response(false, 'Cannot delete trainee as they are linked to ' . $count . ' certificate(s). Delete or reassign their certificates first.');
            }
            
            // Fetch trainee details for logs before deleting
            $name_stmt = $pdo->prepare("SELECT full_name FROM trainees WHERE id = ?");
            $name_stmt->execute([$id]);
            $name = $name_stmt->fetchColumn() ?: "ID $id";
            
            // Delete Trainee
            $stmt = $pdo->prepare("DELETE FROM trainees WHERE id = ?");
            $stmt->execute([$id]);
            
            // Log action
            log_audit_action($pdo, $admin_id, 'Delete Trainee', "Deleted trainee: $name (ID: $id)");
            
            send_json_response(true, 'Trainee deleted successfully.');
        } catch (PDOException $e) {
            error_log("Failed to delete trainee: " . $e->getMessage());
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    case 'reset_password':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            send_json_response(false, 'Invalid trainee ID.');
        }
        try {
            $stmt = $pdo->prepare("SELECT nic, passport FROM trainees WHERE id = ?");
            $stmt->execute([$id]);
            $t = $stmt->fetch();
            if (!$t) {
                send_json_response(false, 'Trainee not found.');
            }
            $default_pw = !empty($t['nic']) ? $t['nic'] : (!empty($t['passport']) ? $t['passport'] : 'cpstl123');
            $hashed = password_hash($default_pw, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE trainees SET password = ? WHERE id = ?");
            $update->execute([$hashed, $id]);
            
            log_audit_action($pdo, $admin_id, 'Reset Trainee Password', "Reset password for trainee ID: $id");
            send_json_response(true, 'Trainee password reset to default (NIC/Passport).');
        } catch (PDOException $e) {
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    default:
        send_json_response(false, 'Unsupported action.');
        break;
}
