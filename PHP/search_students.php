<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
if ($q === '') {
    echo json_encode(['success' => true, 'data' => []]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, enrollment_number, first_name, last_name, grade_level FROM enrollments WHERE CONCAT(first_name, ' ', last_name) LIKE :q OR enrollment_number LIKE :q OR first_name LIKE :q OR last_name LIKE :q ORDER BY created_at DESC LIMIT 10");
    $search = '%' . $q . '%';
    $stmt->execute(['q' => $search]);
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
