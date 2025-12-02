<?php
if (session_status() === PHP_SESSION_NONE) session_start();
// Only cashier users can perform this
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'cashier') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$enrollment_id = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT);
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
$bill_type = filter_input(INPUT_POST, 'bill_type', FILTER_SANITIZE_STRING) ?: 'misc';
$description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING) ?: '';
$payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING) ?: 'walk_in';
$apply_to_existing = isset($_POST['apply_to_existing']) && $_POST['apply_to_existing'] == '1';
$fee_preset_id = filter_input(INPUT_POST, 'fee_preset_id', FILTER_VALIDATE_INT);

if (!$enrollment_id || !$amount || $amount <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing or invalid amount/enrollment']);
    exit;
}

if (!in_array($payment_method, ['walk_in', 'gcash'])) {
    $payment_method = 'walk_in';
}

try {
    // Basic duplicate protection: check if a payment with same enrollment + amount was created in last 2 minutes
    $stmt = $pdo->prepare("SELECT p.id FROM payments p JOIN bills b ON p.bill_id = b.bill_id WHERE b.enrollment_id = :eid AND p.amount = :amt AND p.payment_method = :pm AND p.payment_date >= (NOW() - INTERVAL 2 MINUTE) LIMIT 1");
    $stmt->execute(['eid' => $enrollment_id, 'amt' => $amount, 'pm' => $payment_method]);
    if ($stmt->fetchColumn()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'Duplicate or recently created payment detected']);
        exit;
    }

    // If a fee_preset_id was supplied, validate the preset and ensure the amount matches
    if ($fee_preset_id) {
        $stmt = $pdo->prepare("SELECT amount FROM enrollment_fees WHERE fee_id = :fid LIMIT 1");
        $stmt->execute(['fid' => $fee_preset_id]);
        $preset_amount = $stmt->fetchColumn();
        if ($preset_amount === false) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid fee preset']);
            exit;
        }
        // tiny tolerance for floating point
        if (abs((float)$preset_amount - (float)$amount) > 0.005) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Preset amount mismatch']);
            exit;
        }
    }

    $pdo->beginTransaction();

    // If apply_to_existing, try to find an unpaid bill equal to the amount
    $target_bill_id = null;
    if ($apply_to_existing) {
        $stmt = $pdo->prepare("SELECT bill_id FROM bills WHERE enrollment_id = :eid AND status NOT IN ('paid','cancelled') AND amount = :amt ORDER BY created_at ASC LIMIT 1");
        $stmt->execute(['eid' => $enrollment_id, 'amt' => $amount]);
        $target_bill_id = $stmt->fetchColumn();
    }

    if ($target_bill_id) {
        // Mark existing bill as paid and insert payment
        $stmtUp = $pdo->prepare("UPDATE bills SET status = 'paid', payment_method = :pm, verified_by = :verified_by, verification_note = 'Paid by cashier via quick-pay', updated_at = NOW() WHERE bill_id = :bill_id");
        $stmtUp->execute(['pm' => $payment_method, 'verified_by' => $_SESSION['user_id'], 'bill_id' => $target_bill_id]);

        $stmtPayment = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, payment_date) VALUES (:bill_id, :amount, :pm, NOW())");
        $stmtPayment->execute(['bill_id' => $target_bill_id, 'amount' => $amount, 'pm' => $payment_method]);

    } else {
        // Create new bill and mark paid
        $stmtCreate = $pdo->prepare("INSERT INTO bills (enrollment_id, bill_type, description, amount, status, created_at, updated_at, payment_method) VALUES (:eid, :bt, :desc, :amt, 'paid', NOW(), NOW(), :pm)");
        $stmtCreate->execute(['eid' => $enrollment_id, 'bt' => $bill_type, 'desc' => $description, 'amt' => $amount, 'pm' => $payment_method]);
        $new_bill_id = $pdo->lastInsertId();

        $stmtPayment = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, payment_date) VALUES (:bill_id, :amount, :pm, NOW())");
        $stmtPayment->execute(['bill_id' => $new_bill_id, 'amount' => $amount, 'pm' => $payment_method]);

        $target_bill_id = $new_bill_id;
    }

    // Update enrollment status to paid if there are no unpaid bills left for the enrollment
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bills WHERE enrollment_id = :eid AND status NOT IN ('paid','cancelled')");
    $stmt->execute(['eid' => $enrollment_id]);
    $unpaid_count = (int)$stmt->fetchColumn();
    if ($unpaid_count === 0) {
        $stmt = $pdo->prepare("UPDATE enrollments SET status = 'paid' WHERE id = :eid");
        $stmt->execute(['eid' => $enrollment_id]);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Payment recorded', 'bill_id' => (int)$target_bill_id]);
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error', 'details' => $e->getMessage()]);
    exit;
}

?>
