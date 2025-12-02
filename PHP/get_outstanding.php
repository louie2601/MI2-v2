<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$enrollment_id = filter_input(INPUT_GET, 'enrollment_id', FILTER_VALIDATE_INT);
if (!$enrollment_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing or invalid enrollment_id']);
    exit;
}

try {
    // Get unpaid bills (not paid and not cancelled) for this enrollment
    $stmt = $pdo->prepare("SELECT bill_id, bill_type, description, amount, status, due_date FROM bills WHERE enrollment_id = :eid AND status NOT IN ('paid','cancelled') ORDER BY due_date IS NULL, due_date ASC, created_at ASC");
    $stmt->execute(['eid' => $enrollment_id]);
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $outstanding = 0.0;
    foreach ($bills as $b) {
        $outstanding += (float)$b['amount'];
    }

    echo json_encode(['success' => true, 'outstanding' => number_format($outstanding, 2, '.', ''), 'bills' => $bills]);
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

?>
