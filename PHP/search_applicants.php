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
    $stmt = $pdo->prepare("SELECT a.id, a.first_name, a.last_name, a.enrollment_number, a.application_type, a.created_at FROM applications a WHERE CONCAT(a.first_name, ' ', a.last_name) LIKE :q OR a.enrollment_number LIKE :q OR a.first_name LIKE :q OR a.last_name LIKE :q ORDER BY a.created_at DESC LIMIT 15");
    $s = '%' . $q . '%';
    $stmt->execute(['q' => $s]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $results = array_map(function($r){
        return [
            'id' => (int)$r['id'],
            'label' => trim($r['first_name'] . ' ' . $r['last_name']),
            'application_type' => $r['application_type'] ?? null,
            'created_at' => $r['created_at'] ?? null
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
