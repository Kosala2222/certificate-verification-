<?php
/**
 * CPSTL Certificate Verification System
 * AJAX Certificate Handler
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/libs/phpqrcode/phpqrcode.php';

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
            send_json_response(false, 'Invalid certificate ID.');
        }
        
        try {
            $stmt = $pdo->prepare("
                SELECT c.*, t.full_name as trainee_name 
                FROM certificates c 
                JOIN trainees t ON c.trainee_id = t.id 
                WHERE c.id = ?
            ");
            $stmt->execute([$id]);
            $cert = $stmt->fetch();
            
            if ($cert) {
                send_json_response(true, 'Certificate retrieved.', ['certificate' => $cert]);
            } else {
                send_json_response(false, 'Certificate not found.');
            }
        } catch (PDOException $e) {
            error_log("Failed to get certificate: " . $e->getMessage());
            send_json_response(false, 'Database error occurred.');
        }
        break;

    case 'add':
        $trainee_id = (int)($_POST['trainee_id'] ?? 0);
        $program_name = sanitize_input($_POST['training_program_name'] ?? '');
        $start_date = sanitize_input($_POST['training_start_date'] ?? '');
        $end_date = sanitize_input($_POST['training_end_date'] ?? '');
        $issue_date = sanitize_input($_POST['date_of_issue'] ?? '');
        $valid_until = sanitize_input($_POST['valid_until'] ?? '');
        $status = sanitize_input($_POST['certificate_status'] ?? 'Valid');
        
        // Validations
        if ($trainee_id <= 0) {
            send_json_response(false, 'Please select a trainee.');
        }
        if (empty($program_name)) {
            send_json_response(false, 'Training Program Name is required.');
        }
        if (empty($start_date) || empty($end_date) || empty($issue_date) || empty($valid_until)) {
            send_json_response(false, 'All dates are required.');
        }
        if (strtotime($end_date) < strtotime($start_date)) {
            send_json_response(false, 'Training End Date cannot be before Training Start Date.');
        }
        if (strtotime($valid_until) < strtotime($issue_date)) {
            send_json_response(false, 'Valid Until Date cannot be before Date of Issue.');
        }
        
        try {
            // Check if trainee exists
            $t_stmt = $pdo->prepare("SELECT full_name FROM trainees WHERE id = ?");
            $t_stmt->execute([$trainee_id]);
            $trainee_name = $t_stmt->fetchColumn();
            if (!$trainee_name) {
                send_json_response(false, 'Selected trainee does not exist.');
            }
            
            // Auto-generate Certificate Number format: CPSTL-YYYY-XXXX
            $year = date('Y', strtotime($issue_date));
            $prefix = "CPSTL-" . $year . "-%";
            
            $seq_stmt = $pdo->prepare("
                SELECT certificate_number 
                FROM certificates 
                WHERE certificate_number LIKE ? 
                ORDER BY certificate_number DESC 
                LIMIT 1
            ");
            $seq_stmt->execute([$prefix]);
            $last_cert = $seq_stmt->fetchColumn();
            
            if ($last_cert) {
                // Extract last 4 digits and increment
                $parts = explode('-', $last_cert);
                $last_seq = (int)end($parts);
                $new_seq = $last_seq + 1;
            } else {
                $new_seq = 1;
            }
            
            $cert_no = sprintf("CPSTL-%s-%04d", $year, $new_seq);
            
            // Generate QR Code URL dynamically to fit any server deployment environment
            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            
            // Resolve project base URL dynamically
            $current_uri = $_SERVER['REQUEST_URI'];
            $admin_pos = strpos($current_uri, '/admin/');
            if ($admin_pos !== false) {
                $project_path = substr($current_uri, 0, $admin_pos);
            } else {
                $project_path = '/CPSTL'; // Fallback
            }
            
            $verify_url = $scheme . '://' . $host . $project_path . '/public/verify.php?cert_no=' . $cert_no;
            
            // Directory paths
            $qr_dir = __DIR__ . '/../../public/uploads/qrcodes/';
            if (!file_exists($qr_dir)) {
                mkdir($qr_dir, 0755, true);
            }
            
            $qr_filename = $cert_no . '.png';
            $qr_filepath = $qr_dir . $qr_filename;
            $db_qr_path = 'uploads/qrcodes/' . $qr_filename;
            
            // Call PHP QR Code library to generate PNG on disk
            // Parameters: data, file_path, ECC level, size, margin
            QRcode::png($verify_url, $qr_filepath, QR_ECLEVEL_L, 5, 2);
            
            // Insert Certificate
            $stmt = $pdo->prepare("
                INSERT INTO certificates 
                (certificate_number, trainee_id, training_program_name, training_start_date, training_end_date, date_of_issue, valid_until, certificate_status, qr_code_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $cert_no,
                $trainee_id,
                $program_name,
                $start_date,
                $end_date,
                $issue_date,
                $valid_until,
                $status,
                $db_qr_path
            ]);
            $new_cert_id = $pdo->lastInsertId();
            
            // Log action
            log_audit_action($pdo, $admin_id, 'Create Certificate', "Issued certificate $cert_no to trainee $trainee_name (ID: $trainee_id)");
            
            send_json_response(true, 'Certificate generated successfully.', ['cert_no' => $cert_no]);
            
        } catch (PDOException $e) {
            error_log("Failed to add certificate: " . $e->getMessage());
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    case 'edit':
        $id = (int)$_POST['id'];
        $trainee_id = (int)($_POST['trainee_id'] ?? 0);
        $program_name = sanitize_input($_POST['training_program_name'] ?? '');
        $start_date = sanitize_input($_POST['training_start_date'] ?? '');
        $end_date = sanitize_input($_POST['training_end_date'] ?? '');
        $issue_date = sanitize_input($_POST['date_of_issue'] ?? '');
        $valid_until = sanitize_input($_POST['valid_until'] ?? '');
        $status = sanitize_input($_POST['certificate_status'] ?? 'Valid');
        
        // Validations
        if ($id <= 0) {
            send_json_response(false, 'Invalid certificate ID.');
        }
        if ($trainee_id <= 0) {
            send_json_response(false, 'Please select a trainee.');
        }
        if (empty($program_name)) {
            send_json_response(false, 'Training Program Name is required.');
        }
        if (empty($start_date) || empty($end_date) || empty($issue_date) || empty($valid_until)) {
            send_json_response(false, 'All dates are required.');
        }
        if (strtotime($end_date) < strtotime($start_date)) {
            send_json_response(false, 'Training End Date cannot be before Training Start Date.');
        }
        if (strtotime($valid_until) < strtotime($issue_date)) {
            send_json_response(false, 'Valid Until Date cannot be before Date of Issue.');
        }
        
        try {
            // Check if certificate exists
            $orig_stmt = $pdo->prepare("SELECT certificate_number, qr_code_path FROM certificates WHERE id = ?");
            $orig_stmt->execute([$id]);
            $orig_cert = $orig_stmt->fetch();
            if (!$orig_cert) {
                send_json_response(false, 'Certificate not found.');
            }
            
            // Check if trainee exists
            $t_stmt = $pdo->prepare("SELECT full_name FROM trainees WHERE id = ?");
            $t_stmt->execute([$trainee_id]);
            $trainee_name = $t_stmt->fetchColumn();
            if (!$trainee_name) {
                send_json_response(false, 'Selected trainee does not exist.');
            }
            
            // Update Certificate
            $stmt = $pdo->prepare("
                UPDATE certificates 
                SET trainee_id = ?, training_program_name = ?, training_start_date = ?, training_end_date = ?, date_of_issue = ?, valid_until = ?, certificate_status = ? 
                WHERE id = ?
            ");
            $stmt->execute([
                $trainee_id,
                $program_name,
                $start_date,
                $end_date,
                $issue_date,
                $valid_until,
                $status,
                $id
            ]);
            
            // Log action
            log_audit_action($pdo, $admin_id, 'Edit Certificate', "Updated certificate " . $orig_cert['certificate_number'] . " details for trainee $trainee_name");
            
            send_json_response(true, 'Certificate details updated successfully.');
            
        } catch (PDOException $e) {
            error_log("Failed to update certificate: " . $e->getMessage());
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            send_json_response(false, 'Invalid certificate ID.');
        }
        
        try {
            // Fetch certificate details first for logging & file deletion
            $stmt = $pdo->prepare("SELECT certificate_number, qr_code_path FROM certificates WHERE id = ?");
            $stmt->execute([$id]);
            $cert = $stmt->fetch();
            
            if (!$cert) {
                send_json_response(false, 'Certificate not found.');
            }
            
            // Delete QR Code file from disk
            if (!empty($cert['qr_code_path'])) {
                $qr_file = __DIR__ . '/../../public/' . $cert['qr_code_path'];
                if (file_exists($qr_file)) {
                    unlink($qr_file);
                }
            }
            
            // Delete record
            $del_stmt = $pdo->prepare("DELETE FROM certificates WHERE id = ?");
            $del_stmt->execute([$id]);
            
            // Log action
            log_audit_action($pdo, $admin_id, 'Delete Certificate', "Deleted certificate: " . $cert['certificate_number']);
            
            send_json_response(true, 'Certificate deleted successfully.');
        } catch (PDOException $e) {
            error_log("Failed to delete certificate: " . $e->getMessage());
            send_json_response(false, 'Database error: ' . $e->getMessage());
        }
        break;

    default:
        send_json_response(false, 'Unsupported action.');
        break;
}
