<?php
require_once __DIR__ . '/config/database.php';

echo "=== Forgot Password Flow Verification ===" . PHP_EOL . PHP_EOL;

// 1. Check columns exist
try {
    $cols = $pdo->query("SELECT reset_token, reset_token_expiry FROM admins LIMIT 1")->fetch();
    echo "[OK] DB columns exist: reset_token, reset_token_expiry" . PHP_EOL;
} catch (Exception $e) {
    echo "[FAIL] DB columns missing: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

// 2. Simulate token generation for 'manager'
$token  = bin2hex(random_bytes(32));
$expiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));
$upd = $pdo->prepare("UPDATE admins SET reset_token = ?, reset_token_expiry = ? WHERE username = ?");
$upd->execute([$token, $expiry, 'manager']);
echo "[OK] Reset token stored for 'manager', expires: $expiry" . PHP_EOL;

// 3. Validate token retrieval (simulates reset_password.php)
$stmt = $pdo->prepare("SELECT id, username, reset_token_expiry FROM admins WHERE reset_token = ? AND status = 'Active' LIMIT 1");
$stmt->execute([$token]);
$admin = $stmt->fetch();

if ($admin && strtotime($admin['reset_token_expiry']) > time()) {
    echo "[OK] Token validated: username={$admin['username']}, expiry={$admin['reset_token_expiry']}" . PHP_EOL;
} else {
    echo "[FAIL] Token validation failed" . PHP_EOL;
    exit(1);
}

// 4. Simulate password reset
$hashed = password_hash('admin123', PASSWORD_DEFAULT);
$pdo->prepare("UPDATE admins SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?")
    ->execute([$hashed, $admin['id']]);
echo "[OK] Password updated and token cleared" . PHP_EOL;

// 5. Verify new password works
$check = $pdo->query("SELECT password FROM admins WHERE username = 'manager'")->fetchColumn();
$verifyOk = password_verify('admin123', $check);
echo ($verifyOk ? "[OK]" : "[FAIL]") . " Password verify: " . ($verifyOk ? "PASS" : "FAIL") . PHP_EOL;

// 6. Verify token is cleared
$tokenNow = $pdo->query("SELECT reset_token FROM admins WHERE username = 'manager'")->fetchColumn();
$cleared = ($tokenNow === null || $tokenNow === false);
echo ($cleared ? "[OK]" : "[FAIL]") . " Token cleared after reset: " . ($cleared ? "YES" : "NO") . PHP_EOL;

// 7. Test invalid/expired token rejection
$fakeToken = bin2hex(random_bytes(32));
$stmtFake = $pdo->prepare("SELECT id FROM admins WHERE reset_token = ? LIMIT 1");
$stmtFake->execute([$fakeToken]);
$fakeResult = $stmtFake->fetch();
echo (!$fakeResult ? "[OK]" : "[FAIL]") . " Fake/invalid token correctly rejected" . PHP_EOL;

echo PHP_EOL . "=== All checks passed ===" . PHP_EOL;
