<?php
$page_title = "Change Password";
require_once __DIR__ . '/includes/header.php';
require_trainee_login();

$error_message = '';
$success_message = '';
$trainee_id = $_SESSION['trainee_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $posted_csrf = $_POST['csrf_token'] ?? '';
    
    if (!validate_csrf_token($posted_csrf)) {
        $error_message = "Security validation failed.";
    } elseif (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "All fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "New password and confirmation do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "New password must be at least 6 characters long.";
    } else {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM trainees WHERE id = ?");
            $stmt->execute([$trainee_id]);
            $hash = $stmt->fetchColumn();
            
            if (password_verify($current_password, $hash)) {
                // Update password
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE trainees SET password = ? WHERE id = ?");
                $update->execute([$new_hash, $trainee_id]);
                $success_message = "Password updated successfully.";
            } else {
                $error_message = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            $error_message = "Database error occurred.";
        }
    }
}
?>

<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Change Password</h2>
            <p class="text-gray-500 mt-1">Update your account password</p>
        </div>
        <a href="index.php" class="text-sm font-medium text-gray-500 hover:text-charcoal-800 transition-colors flex items-center gap-1">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6">
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6 flex items-center gap-2">
                    <i class="bi bi-check-circle-fill"></i> <?php echo escape($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="bg-red-50 text-red-700 p-4 rounded-lg mb-6 flex items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?php echo escape($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="change_password.php" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                
                <div>
                    <label for="current_password" class="block text-sm font-semibold text-gray-700 mb-2">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600">
                </div>
                
                <div>
                    <label for="new_password" class="block text-sm font-semibold text-gray-700 mb-2">New Password</label>
                    <input type="password" id="new_password" name="new_password" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600">
                    <p class="text-xs text-gray-500 mt-1">Must be at least 6 characters long.</p>
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-sm font-semibold text-gray-700 mb-2">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:outline-none focus:border-primary-600 focus:ring-1 focus:ring-primary-600">
                </div>
                
                <div class="pt-4 border-t border-gray-100">
                    <button type="submit" class="bg-charcoal-800 hover:bg-charcoal-900 text-white font-bold py-2.5 px-6 rounded-lg transition-colors">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
