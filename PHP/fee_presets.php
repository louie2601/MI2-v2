<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT fee_id, fee_name, amount, school_year, applicable_to_group FROM enrollment_fees ORDER BY school_year DESC, fee_name ASC");
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'data' => $fees]);
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

?>
