<?php
/**
 * CPSTL Certificate Verification System
 * Administrative Authentication and Session Management
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Configure session security parameters
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

/**
 * Checks if the administrator is currently logged in
 */
function is_admin_logged_in(): bool {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Validates session inactivity and updates last active time.
 * Automatically logs out if inactive for more than 15 minutes (900 seconds).
 */
function check_session_timeout(string $login_page_redirect_path = 'login.php'): void {
    if (is_admin_logged_in()) {
        $timeout_seconds = 900; // 15 minutes
        
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_seconds)) {
            // Session expired due to inactivity
            session_unset();
            session_destroy();
            
            // Redirect with message
            header("Location: " . $login_page_redirect_path . "?error=session_expired");
            exit;
        }
        
        // Update last activity timestamp
        $_SESSION['last_activity'] = time();
    }
}

/**
 * Enforces admin authentication. Redirects to login page if unauthorized.
 */
function require_admin_login(string $login_page_redirect_path = 'login.php'): void {
    if (!is_admin_logged_in()) {
        header("Location: " . $login_page_redirect_path);
        exit;
    }
    
    // Check session timeout
    check_session_timeout($login_page_redirect_path);
}

/**
 * Enforces Super Admin role. Redirects or blocks access if regular admin.
 */
function require_super_admin(string $dashboard_redirect_path = 'index.php'): void {
    require_admin_login();
    
    if ($_SESSION['admin_role'] !== 'Super Admin') {
        header("Location: " . $dashboard_redirect_path . "?error=unauthorized");
        exit;
    }
}

/**
 * Log in the administrator and initialize session parameters
 */
function login_admin(array $admin): void {
    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);
    
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_role'] = $admin['role'];
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['last_activity'] = time();
}
