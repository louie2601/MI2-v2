<?php
require_once __DIR__ . '/../includes/db.php';

try {
    // Add 'enrolled' status to applications table
    $sql = "ALTER TABLE `applications` MODIFY `status` ENUM('pending','approved','verified','rejected','enrolled') NOT NULL DEFAULT 'pending'";
    $pdo->exec($sql);
    echo "✓ Success: Added 'enrolled' status to applications table\n";
} catch (PDOException $e) {
    // Check if the error is because the value already exists
    if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'enrolled') !== false) {
        echo "ℹ Note: 'enrolled' status already exists in applications table\n";
    } else {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}
