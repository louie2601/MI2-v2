<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo 'Forbidden';
    exit;
}

require_once __DIR__ . '/../includes/db.php';

$type = $_GET['type'] ?? '';
$schoolYear = $_GET['school_year'] ?? '';

// Normalize school year parameter
if ($schoolYear === 'all') $schoolYear = '';

// helper to send CSV
function sendCsv($filename, $rows, $headers) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    // BOM for Excel on Windows
    echo chr(0xEF) . chr(0xBB) . chr(0xBF);
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        // ensure plain array values; if row is assoc, keep same order as headers
        $line = [];
        foreach ($headers as $h) {
            // use lowercase header mapping
            $key = array_key_exists($h, $row) ? $h : strtolower(str_replace(' ', '_', $h));
            $line[] = $row[$key] ?? '';
        }
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

try {
    if ($type === 'applications') {
        $sql = "SELECT a.id, a.first_name, a.last_name, a.birthdate, a.contact, a.status, a.created_at, ep.school_year
                FROM applications a
                LEFT JOIN enrollment_periods ep ON a.created_at >= ep.start_date AND a.created_at <= ep.end_date";
        if ($schoolYear) {
            $sql .= ' WHERE ep.school_year = :sy';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['sy' => $schoolYear]);
        } else {
            $stmt = $pdo->query($sql);
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'applications_' . ($schoolYear ?: 'all') . '_' . date('Ymd_His') . '.csv';
        $headers = ['ID','first_name','last_name','birthdate','contact','status','created_at','school_year'];
        sendCsv($filename, $rows, $headers);

    } elseif ($type === 'bills') {
        $sql = "SELECT b.bill_id, b.enrollment_id, e.enrollment_number, b.amount, b.status AS bill_status, b.receipt_path, b.payment_method, b.created_at, ep.school_year
                FROM bills b
                LEFT JOIN enrollments e ON b.enrollment_id = e.id
                LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date";
        if ($schoolYear) {
            $sql .= ' WHERE ep.school_year = :sy';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['sy' => $schoolYear]);
        } else {
            $stmt = $pdo->query($sql);
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'bills_' . ($schoolYear ?: 'all') . '_' . date('Ymd_His') . '.csv';
        $headers = ['bill_id','enrollment_id','enrollment_number','amount','bill_status','receipt_path','payment_method','created_at','school_year'];
        sendCsv($filename, $rows, $headers);

    } elseif ($type === 'enrollments') {
        $sql = "SELECT e.id, e.app_id, e.user_id, e.enrollment_number, e.first_name, e.last_name, e.grade_level, e.status, e.created_at, ep.school_year
                FROM enrollments e
                LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date";
        if ($schoolYear) {
            $sql .= ' WHERE ep.school_year = :sy';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['sy' => $schoolYear]);
        } else {
            $stmt = $pdo->query($sql);
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'enrollments_' . ($schoolYear ?: 'all') . '_' . date('Ymd_His') . '.csv';
        $headers = ['id','app_id','user_id','enrollment_number','first_name','last_name','grade_level','status','created_at','school_year'];
        sendCsv($filename, $rows, $headers);

    } elseif ($type === 'trend_applications') {
        if (!$schoolYear) {
            // find first active or latest school year
            $syStmt = $pdo->query("SELECT school_year FROM enrollment_periods ORDER BY start_date DESC LIMIT 1");
            $schoolYear = $syStmt->fetchColumn() ?: '';
        }
        $sql = "SELECT DATE_FORMAT(a.created_at, '%Y-%m') AS month, COUNT(*) AS cnt
            FROM applications a
            LEFT JOIN enrollment_periods ep ON a.created_at >= ep.start_date AND a.created_at <= ep.end_date AND ep.school_year = :sy
            WHERE ep.school_year = :sy
            GROUP BY month ORDER BY month ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['sy' => $schoolYear]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'trend_applications_' . ($schoolYear ?: 'all') . '_' . date('Ymd_His') . '.csv';
        $headers = ['month','cnt'];
        sendCsv($filename, $rows, $headers);

    } elseif ($type === 'trend_enrollments') {
        if (!$schoolYear) {
            $syStmt = $pdo->query("SELECT school_year FROM enrollment_periods ORDER BY start_date DESC LIMIT 1");
            $schoolYear = $syStmt->fetchColumn() ?: '';
        }
        $sql = "SELECT DATE_FORMAT(e.created_at, '%Y-%m') AS month, COUNT(*) AS cnt
            FROM enrollments e
            LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date AND ep.school_year = :sy
            WHERE ep.school_year = :sy
            GROUP BY month ORDER BY month ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['sy' => $schoolYear]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $filename = 'trend_enrollments_' . ($schoolYear ?: 'all') . '_' . date('Ymd_His') . '.csv';
        $headers = ['month','cnt'];
        sendCsv($filename, $rows, $headers);

    } else {
        header('HTTP/1.1 400 Bad Request');
        echo 'Invalid export type';
        exit;
    }
} catch (PDOException $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Database error: ' . $e->getMessage();
    exit;
}

