<?php
require_once __DIR__ . '/../config/database.php';

try {
    // 1. Alter table
    $pdo->exec("ALTER TABLE trainees ADD COLUMN password VARCHAR(255) DEFAULT NULL AFTER email");
    echo "Column 'password' added to 'trainees' table.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column 'password' already exists in 'trainees'.\n";
    } else {
        die("Error adding column: " . $e->getMessage());
    }
}

// 2. Fetch all trainees
$trainees = $pdo->query("SELECT id, nic, passport FROM trainees WHERE password IS NULL")->fetchAll();

if (empty($trainees)) {
    echo "No trainees need password initialization.\n";
} else {
    $stmt = $pdo->prepare("UPDATE trainees SET password = ? WHERE id = ?");
    $count = 0;
    foreach ($trainees as $t) {
        $default_pw = !empty($t['nic']) ? $t['nic'] : (!empty($t['passport']) ? $t['passport'] : 'cpstl123');
        $hashed = password_hash($default_pw, PASSWORD_DEFAULT);
        $stmt->execute([$hashed, $t['id']]);
        $count++;
    }
    echo "$count trainees' passwords initialized (defaulted to NIC or Passport).\n";
}
echo "Migration complete.\n";
