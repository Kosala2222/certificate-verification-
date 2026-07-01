<?php
/**
 * CPSTL Certificate Verification System
 * Secure Administrator Logout
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_admin_logged_in()) {
    $admin_id = $_SESSION['admin_id'];
    
    // Log the logout action in the audit trail
    log_audit_action($pdo, $admin_id, 'Logout', 'Administrator logged out');
    
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), 
            '', 
            time() - 42000,
            $params["path"], 
            $params["domain"],
            $params["secure"], 
            $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}

// Redirect to login page
header("Location: login.php");
exit;
