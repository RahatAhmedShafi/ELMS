<?php
require_once '../config/db.php';

try {
    // Check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM assignments LIKE 'file_path'");
    if ($stmt->fetch()) {
        echo "Column 'file_path' already exists in 'assignments' table.\n";
    } else {
        $sql = "ALTER TABLE assignments ADD COLUMN file_path VARCHAR(255) NULL AFTER description";
        $pdo->exec($sql);
        echo "Column 'file_path' added to 'assignments' table successfully.\n";
    }
} catch (PDOException $e) {
    echo "Error updating table: " . $e->getMessage() . "\n";
}
?>
