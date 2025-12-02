<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT) ?: 8;

try {
    // Look for recent enrollments from bills/payments activity
    $stmt = $pdo->prepare("SELECT DISTINCT e.id, e.enrollment_number, e.first_name, e.last_name, e.grade_level FROM bills b JOIN enrollments e ON b.enrollment_id = e.id ORDER BY b.created_at DESC LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $results = array_map(function($r){
        return [
            'id' => (int)$r['id'],
            'enrollment_number' => $r['enrollment_number'],
            'label' => trim($r['first_name'] . ' ' . $r['last_name']),
            'grade_level' => $r['grade_level']
        ];
    }, $rows);

    echo json_encode(['success' => true, 'data' => $results]);
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

?>
