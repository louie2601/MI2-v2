<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

$limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT) ?: 8;

try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, application_type, created_at FROM applications ORDER BY created_at DESC LIMIT :limit");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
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
