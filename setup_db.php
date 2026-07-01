<?php
require_once __DIR__ . '/config/database.php';

// Read the schema file
$schemaPath = __DIR__ . '/database/schema.sql';
if (!file_exists($schemaPath)) {
    die('Schema file not found.');
}
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    die('Failed to read schema file.');
}

// Split statements by semicolon (keeping ';')
$statements = array_filter(array_map('trim', explode(';', $schema)));

foreach ($statements as $stmt) {
    if (empty($stmt)) continue;
    try {
        $pdo->exec($stmt . ';');
        echo "Executed: " . substr($stmt, 0, 60) . "...\n";
    } catch (PDOException $e) {
        echo "Error executing statement: " . $e->getMessage() . "\nStatement: $stmt\n";
    }
}

echo "Database setup complete.\n";
?>
