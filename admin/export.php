<?php
/**
 * CPSTL Certificate Verification System
 * CSV / Excel Exporter
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Enforce admin authentication
require_admin_login();

// Restrict regular users from downloading the full registry export
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'User') {
    header("Location: unauthorized.php");
    exit;
}

try {
    // 1. Proactively run auto-expiry updates
    $pdo->query("UPDATE certificates SET certificate_status = 'Expired' WHERE certificate_status = 'Valid' AND valid_until < CURDATE()");
    
    // 2. Fetch all certificate data with trainee details
    $stmt = $pdo->query("
        SELECT c.certificate_number, t.full_name as trainee_name, t.nic as trainee_nic, t.passport as trainee_passport, 
               t.phone as trainee_phone, t.email as trainee_email, c.training_program_name, 
               c.training_start_date, c.training_end_date, c.date_of_issue, c.valid_until, c.certificate_status
        FROM certificates c
        JOIN trainees t ON c.trainee_id = t.id
        ORDER BY c.id DESC
    ");
    $certs = $stmt->fetchAll();
    
    // Log audit log
    log_audit_action($pdo, $_SESSION['admin_id'], 'Export CSV', 'Exported full certificate registry to CSV');
    
    // Set headers to trigger file download
    $filename = "CPSTL_Certificates_Export_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create a file pointer connected to the output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM to fix Excel encoding issues
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Output header columns
    fputcsv($output, [
        'Certificate Number',
        'Trainee Name',
        'NIC Number',
        'Passport Number',
        'Phone',
        'Email',
        'Training Program',
        'Start Date',
        'End Date',
        'Date of Issue',
        'Valid Until (Expiry)',
        'Status'
    ]);
    
    // Output row data
    foreach ($certs as $row) {
        fputcsv($output, [
            $row['certificate_number'],
            $row['trainee_name'],
            $row['trainee_nic'] ?: 'N/A',
            $row['trainee_passport'] ?: 'N/A',
            $row['trainee_phone'] ?: 'N/A',
            $row['trainee_email'] ?: 'N/A',
            $row['training_program_name'],
            $row['training_start_date'],
            $row['training_end_date'],
            $row['date_of_issue'],
            $row['valid_until'],
            $row['certificate_status']
        ]);
    }
    
    fclose($output);
    exit;
    
} catch (PDOException $e) {
    error_log("Failed to export certificates: " . $e->getMessage());
    die("Error generating export report.");
}
