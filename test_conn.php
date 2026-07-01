<?php
require_once __DIR__.'/config/database.php';
try {
    $pdo->query('SELECT 1');
    echo "✅ DB connection OK";
} catch (PDOException $e) {
    echo "❌ DB error: " . $e->getMessage();
}
?>
