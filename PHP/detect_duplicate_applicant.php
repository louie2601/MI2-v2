<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

$first = trim($_GET['first'] ?? '');
$last = trim($_GET['last'] ?? '');
$birthdate = trim($_GET['birthdate'] ?? '');
$contact = trim($_GET['contact'] ?? '');

if ($first === '' && $last === '' && $birthdate === '' && $contact === '') {
    echo json_encode(['success' => true, 'matches' => []]);
    exit;
}

try {
    // Build query to find possible duplicates by name and/or birthdate/contact
    $clauses = [];
    $params = [];

    if ($first !== '') {
        $clauses[] = "LOWER(first_name) LIKE :first";
        $params[':first'] = '%' . strtolower($first) . '%';
    }
    if ($last !== '') {
        $clauses[] = "LOWER(last_name) LIKE :last";
        $params[':last'] = '%' . strtolower($last) . '%';
    }
    if ($birthdate !== '') {
        $clauses[] = "birthdate = :birthdate";
        $params[':birthdate'] = $birthdate;
    }
    if ($contact !== '') {
        $clauses[] = "contact LIKE :contact";
        $params[':contact'] = '%' . $contact . '%';
    }

    if (empty($clauses)) {
        echo json_encode(['success' => true, 'matches' => []]);
        exit;
    }

    // Limit to close matches
    $sql = "SELECT id, first_name, last_name, birthdate, contact, application_type, created_at FROM applications WHERE (" . implode(' OR ', $clauses) . ") ORDER BY created_at DESC LIMIT 25";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'matches' => $rows]);
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

?>
