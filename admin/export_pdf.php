<?php
/**
 * CPSTL Certificate Verification System
 * PDF Registry Exporter (Using FPDF)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libs/fpdf/fpdf.php';

// Enforce admin authentication
require_admin_login();

// Restrict regular users from downloading the full registry PDF
if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'User') {
    header("Location: unauthorized.php");
    exit;
}

// Extend FPDF for Custom Header and Footer
class CPSTL_PDF_Report extends FPDF {
    
    // Page Header
    function Header() {
        // CPSTL Navy Blue color
        $this->SetTextColor(15, 32, 66);
        
        // Brand Title
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 8, 'CEYLON PETROLEUM STORAGE TERMINALS LIMITED (CPSTL)', 0, 1, 'C');
        
        // Subtitle
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(178, 31, 36); // CPSTL Crimson Red
        $this->Cell(0, 6, 'FIRE & SAFETY TRAINING DEPARTMENT - REGISTRY SUMMARY REPORT', 0, 1, 'C');
        
        // Timestamp & Decorative line
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 110, 120);
        $this->Cell(0, 4, 'Report Generated On: ' . date('M d, Y H:i:s'), 0, 1, 'C');
        
        $this->Ln(4);
        
        // Draw double line separator
        $x = $this->GetX();
        $y = $this->GetY();
        $this->SetLineWidth(0.8);
        $this->SetDrawColor(15, 32, 66);
        $this->Line(10, $y, 287, $y);
        $this->SetLineWidth(0.2);
        $this->Line(10, $y+1, 287, $y+1);
        
        $this->Ln(6);
    }
    
    // Page Footer
    function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        
        $this->SetLineWidth(0.2);
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, $this->GetY(), 287, $this->GetY());
        
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        
        // Left footer
        $this->Cell(100, 10, 'CPSTL Certificate Registry Audit | Confidential Report', 0, 0, 'L');
        
        // Right footer (Page numbers)
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R');
    }
}

try {
    // 1. Run auto-expiry checks
    $pdo->query("UPDATE certificates SET certificate_status = 'Expired' WHERE certificate_status = 'Valid' AND valid_until < CURDATE()");
    
    // 2. Fetch certificate data
    $stmt = $pdo->query("
        SELECT c.certificate_number, t.full_name as trainee_name, t.nic as trainee_nic, t.passport as trainee_passport, 
               c.training_program_name, c.date_of_issue, c.valid_until, c.certificate_status
        FROM certificates c
        JOIN trainees t ON c.trainee_id = t.id
        ORDER BY c.id DESC
    ");
    $certs = $stmt->fetchAll();
    
    // Log audit log
    log_audit_action($pdo, $_SESSION['admin_id'], 'Export PDF', 'Exported full certificate registry to PDF');
    
    // 3. Initialize Landscape A4 PDF Document
    $pdf = new CPSTL_PDF_Report('L', 'mm', 'A4');
    $pdf->AliasNbPages(); // Define total pages placeholder {nb}
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(true, 20); // Break 20mm before bottom page boundary
    $pdf->AddPage();
    
    // Table Header Colors
    $pdf->SetFillColor(15, 32, 66); // CPSTL Navy
    $pdf->SetTextColor(255, 255, 255); // White Text
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetFont('Arial', 'B', 9);
    
    // Headers list & widths: Total printable width is 277mm (297 - 20)
    // CertNo (40), Name (85), ID/NIC (45), Issued (35), Expiry (35), Status (37)
    $widths = [40, 85, 45, 35, 35, 37];
    $headers = ['Certificate No', 'Trainee Full Name', 'NIC / Passport', 'Date of Issue', 'Valid Until', 'Status'];
    
    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($widths[$i], 9, $headers[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Table Body rows
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 9);
    
    $fill = false; // Zebra fill toggle
    
    foreach ($certs as $row) {
        // Determine ID/NIC label
        $id_label = $row['trainee_nic'] ?: ($row['trainee_passport'] ?: 'N/A');
        
        // Formatting dates
        $issue_d = date('Y-m-d', strtotime($row['date_of_issue']));
        $valid_d = date('Y-m-d', strtotime($row['valid_until']));
        
        // Print columns
        $pdf->Cell($widths[0], 8, ' ' . $row['certificate_number'], 1, 0, 'L', $fill);
        $pdf->Cell($widths[1], 8, ' ' . $row['trainee_name'], 1, 0, 'L', $fill);
        $pdf->Cell($widths[2], 8, ' ' . $id_label, 1, 0, 'C', $fill);
        $pdf->Cell($widths[3], 8, ' ' . $issue_d, 1, 0, 'C', $fill);
        $pdf->Cell($widths[4], 8, ' ' . $valid_d, 1, 0, 'C', $fill);
        
        // Status cell with customized colors
        if ($row['certificate_status'] === 'Valid') {
            $pdf->SetTextColor(16, 124, 65); // Green
            $status_text = 'Valid';
        } elseif ($row['certificate_status'] === 'Expired') {
            $pdf->SetTextColor(216, 120, 0); // Orange
            $status_text = 'Expired';
        } else {
            $pdf->SetTextColor(180, 0, 0); // Red
            $status_text = 'Revoked';
        }
        
        $pdf->Cell($widths[5], 8, $status_text, 1, 0, 'C', $fill);
        $pdf->SetTextColor(0, 0, 0); // Reset text color
        
        $pdf->Ln();
        $fill = !$fill; // Toggle zebra striping
    }
    
    // Output PDF directly to browser stream
    $pdf->Output('I', 'CPSTL_Certificate_Registry_Summary.pdf');
    exit;
    
} catch (Exception $e) {
    error_log("Failed to generate PDF Report: " . $e->getMessage());
    die("Error generating PDF Report: " . $e->getMessage());
}
