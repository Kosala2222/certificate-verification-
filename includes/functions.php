<?php
/**
 * CPSTL Certificate Verification System
 * Common Helper Functions & Security Measures
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escapes HTML output to prevent XSS (Cross-Site Scripting)
 */
function escape(?string $data): string {
    if ($data === null) {
        return '';
    }
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitizes input data (removes extra spaces, slashes, and strips HTML)
 */
function sanitize_input(string $data): string {
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Mask NIC or Passport numbers to protect sensitive information on public pages
 * E.g., "199234509120" -> "1992XXXX9120", "N1234567B" -> "N12XXXX67B"
 */
function mask_sensitive_info(?string $info): string {
    if (empty($info)) {
        return 'N/A';
    }
    
    $len = strlen($info);
    if ($len <= 4) {
        return '****';
    }
    
    // Mask middle characters
    $show_start = 4;
    $show_end = 4;
    
    if ($len < 8) {
        $show_start = 2;
        $show_end = 2;
    }
    
    $mask_len = $len - ($show_start + $show_end);
    $masked = substr($info, 0, $show_start) . str_repeat('X', $mask_len) . substr($info, -$show_end);
    return $masked;
}

/**
 * Gets the secure client IP Address
 */
function get_client_ip(): string {
    $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}

/**
 * Generates a CSRF token and stores it in the session
 */
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates the CSRF token from a form POST or AJAX header
 */
function validate_csrf_token(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Logs an administrative action in the audit logs
 */
function log_audit_action(PDO $pdo, int $admin_id, string $action, string $details): bool {
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        return $stmt->execute([
            $admin_id,
            $action,
            $details,
            get_client_ip()
        ]);
    } catch (PDOException $e) {
        error_log("Audit log failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Logs a certificate verification attempt
 */
function log_verification(PDO $pdo, string $certificate_number, string $result): bool {
    try {
        $stmt = $pdo->prepare("INSERT INTO verification_logs (certificate_number, ip_address, user_agent, verification_result) VALUES (?, ?, ?, ?)");
        return $stmt->execute([
            $certificate_number,
            get_client_ip(),
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            $result
        ]);
    } catch (PDOException $e) {
        error_log("Verification log failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Checks and updates the expiry status of a certificate
 */
function check_and_update_expiry(PDO $pdo, array $certificate): string {
    $current_status = $certificate['certificate_status'];
    $valid_until = strtotime($certificate['valid_until']);
    $today = strtotime(date('Y-m-d'));
    
    if ($current_status === 'Valid' && $valid_until < $today) {
        try {
            $stmt = $pdo->prepare("UPDATE certificates SET certificate_status = 'Expired' WHERE id = ?");
            $stmt->execute([$certificate['id']]);
            return 'Expired';
        } catch (PDOException $e) {
            error_log("Auto-expiry update failed for certificate ID " . $certificate['id'] . ": " . $e->getMessage());
        }
    }
    return $current_status;
}

/**
 * Formats date to a human-readable form (e.g., Jan 15, 2026)
 */
function format_date(string $date_string): string {
    return date("M d, Y", strtotime($date_string));
}

/**
 * Sends a standard JSON response for AJAX requests
 */
function send_json_response(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}
