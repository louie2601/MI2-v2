<?php
require_once __DIR__ . '/../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Ensure user is logged in and is a student
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'student') {
    header('Location: ../index.php');
    exit;
}

// Check if user is still active
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || !$user['is_active']) {
        // User is deactivated, log them out
        session_destroy();
        header('Location: ../index.php?error=account_deactivated');
        exit;
    }
}

$user_id = $_SESSION['user_id'];

// Fetch student's enrollments with related payment info and enrollment period (school year)
try {
    $stmt = $pdo->prepare("SELECT e.*, b.bill_id, b.amount, b.status AS payment_status, b.receipt_path, ep.school_year AS school_year
        FROM enrollments e
        LEFT JOIN bills b ON e.id = b.enrollment_id
        LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date
        WHERE e.user_id = ?
        ORDER BY e.created_at DESC");
    $stmt->execute([$user_id]);
    $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching enrollments: " . $e->getMessage());
    $enrollments = [];
}

// Fetch ALL student's applications (pending, approved, verified, rejected)
try {
    $stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $allApplications = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching applications: " . $e->getMessage());
    $allApplications = [];
}

// Check if enrollment is active
try {
    $stmt = $pdo->prepare("SELECT * FROM enrollment_periods WHERE is_active = 1 LIMIT 1");
    $stmt->execute();
    $enrollmentPeriod = $stmt->fetch();
    $enrollmentActive = !empty($enrollmentPeriod);
} catch (PDOException $e) {
    error_log("Error checking enrollment period: " . $e->getMessage());
    $enrollmentPeriod = null;
    $enrollmentActive = false;
}

$message = '';
if (!$enrollmentActive) {
    $message = 'Enrollment is currently not active.';
}

// Auto-redirect: if the student has an application that is 'verified' and
// there is NO corresponding enrollment record yet, forward them to the
// enrollment form so they can proceed immediately (only when enrollment is active)
if ($enrollmentActive && !empty($allApplications)) {
    $autoEnrollAppId = null;
    foreach ($allApplications as $app) {
        if (isset($app['status']) && $app['status'] === 'verified') {
            // check if there is already an enrollment for this application
            $hasEnrollment = false;
            foreach ($enrollments as $enr) {
                if (isset($enr['app_id']) && $enr['app_id'] == $app['id']) {
                    $hasEnrollment = true;
                    break;
                }
            }

            if (!$hasEnrollment) {
                $autoEnrollAppId = $app['id'];
                break;
            }
        }
    }

    if ($autoEnrollAppId) {
        header('Location: /MI2/student/enrollment_form.php?app_id=' . urlencode($autoEnrollAppId));
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mindanao Institute — Enrollment and Payment Management System</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="/MI2/CSS/app.css">
</head>
<body>
<main class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        
        <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Student Dashboard</h1>
                
            </div>
            <?php if ($message): ?>
                <div class="alert alert-warning"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <?php if (!$enrollmentActive): ?>
                <div class="alert alert-warning">
                    <strong>Enrollment is currently not active.</strong> 
                    <?php if ($enrollmentPeriod): ?>
                        Enrollment for <?= htmlspecialchars($enrollmentPeriod['school_year']) ?> will be active from 
                        <?= htmlspecialchars(date('F j, Y', strtotime($enrollmentPeriod['start_date']))) ?> to 
                        <?= htmlspecialchars(date('F j, Y', strtotime($enrollmentPeriod['end_date']))) ?>.
                    <?php else: ?>
                        Please contact administration for more information about enrollment periods.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <div class="card mb-4 shadow-sm">
                <div class="card-header">
                    <h5 class="my-0 fw-normal">Your Enrollments</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($enrollments)): ?>
                        <p class="text-muted">You haven't submitted any enrollments yet.</p>
                        <?php if ($enrollmentActive): ?>
                            <a href="/MI2/enroll_select.php" class="btn btn-sm btn-primary">Enroll Now</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Enrollment #</th>
                                        <th>Grade</th>
                                        <th>School Year</th>
                                        <th>Status</th>
                                        <th>Next Step</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrollments as $enrollment): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($enrollment['enrollment_number']) ?></td>
                                            <td><?= htmlspecialchars($enrollment['grade_level']) ?></td>
                                            <td><?= htmlspecialchars($enrollment['school_year'] ?? 'N/A') ?></td>
                                            <td>
                                                <?php
                                                    $status = $enrollment['status'];
                                                    $statusClass = '';
                                                    switch ($status) {
                                                        case 'pending_payment':
                                                            $statusClass = 'badge bg-warning text-dark';
                                                            $statusText = 'Pending Payment';
                                                            break;
                                                        case 'paid':
                                                            $statusClass = 'badge bg-info';
                                                            $statusText = 'Payment Submitted';
                                                            break;
                                                        case 'enrolled':
                                                            $statusClass = 'badge bg-success';
                                                            $statusText = 'Officially Enrolled';
                                                            break;
                                                        case 'not_enrolled':
                                                            $statusClass = 'badge bg-secondary';
                                                            $statusText = 'Not Enrolled';
                                                            break;
                                                        case 'cancelled':
                                                            $statusClass = 'badge bg-danger';
                                                            $statusText = 'Cancelled';
                                                            break;
                                                        default:
                                                            $statusClass = 'badge bg-secondary';
                                                            $statusText = ucfirst(str_replace('_', ' ', $status));
                                                    }
                                                ?>
                                                <span class="<?= $statusClass ?>">
                                                    <?= htmlspecialchars($statusText) ?>
                                                </span>
                                                <?php if (!empty($enrollment['school_year']) && $status === 'enrolled'): ?>
                                                    <?php
                                                    // Show registrar requirement announcements for enrolled students (New Student only)
                                                    $showRequirements = false;
                                                    try {
                                                        $appTypeStmt = $pdo->prepare('SELECT ad.application_type FROM application_details ad WHERE ad.application_id = :app_id LIMIT 1');
                                                        $appTypeStmt->execute(['app_id' => $enrollment['app_id'] ?? 0]);
                                                        $appTypeRow = $appTypeStmt->fetch(PDO::FETCH_ASSOC);
                                                        $appType = $appTypeRow['application_type'] ?? null;
                                                        if ($appType && strtolower(trim($appType)) === 'new student') {
                                                            $showRequirements = true;
                                                        }
                                                    } catch (PDOException $e) {
                                                        $showRequirements = false;
                                                    }

                                                    if ($showRequirements) {
                                                        try {
                                                                                                                        $reqStmt = $pdo->prepare("SELECT r.id, r.title, ri.item_text
                                                                FROM requirements r
                                                                LEFT JOIN requirement_items ri ON ri.requirement_id = r.id
                                                                                                                                WHERE r.is_active = 1
                                                                                                                                    AND (r.application_type = 'New Student' OR r.application_type = 'Both')
                                                                  AND (r.school_year IS NULL OR r.school_year = :sy)
                                                                  AND (r.grade_level IS NULL OR r.grade_level = :grade)
                                                                ORDER BY r.id, ri.id");
                                                            $reqStmt->execute(['sy' => $enrollment['school_year'] ?? '', 'grade' => $enrollment['grade_level'] ?? '']);
                                                            $reqRows = $reqStmt->fetchAll(PDO::FETCH_ASSOC);
                                                        } catch (PDOException $e) {
                                                            $reqRows = [];
                                                        }

                                                        $grouped = [];
                                                        foreach ($reqRows as $rr) {
                                                            $id = $rr['id'];
                                                            if (!isset($grouped[$id])) $grouped[$id] = ['title' => $rr['title'], 'items' => []];
                                                            if (!empty($rr['item_text'])) $grouped[$id]['items'][] = $rr['item_text'];
                                                        }

                                                        if (!empty($grouped)) {
                                                            echo '<div class="mt-2"><strong class="small">Requirements:</strong>';
                                                            foreach ($grouped as $set) {
                                                                echo '<div class="small text-muted mt-1">&bull; ' . htmlspecialchars($set['title']) . ': ' . htmlspecialchars(implode(', ', $set['items'])) . '</div>';
                                                            }
                                                            echo '</div>';
                                                            echo '<div class="small text-muted mt-2">Please submit original/physical documents to the Registrar office; do not upload or send photos.</div>';
                                                        } else {
                                                            echo '<div class="small text-muted mt-1">No active requirement announcements for this school year / grade.</div>';
                                                        }
                                                    } else {
                                                        echo '<div class="small text-muted mt-1">Requirements are for New Students only.</div>';
                                                    }
                                                    ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                    // Determine suggested next step for student based on enrollment and payment status
                                                    $nextStep = '';
                                                    $paymentStatus = $enrollment['payment_status'] ?? null;
                                                    if ($status === 'pending_payment') {
                                                        if (!empty($enrollment['bill_id'])) {
                                                            $nextStep = '<a href="/MI2/student/pay_bill.php?bill_id=' . urlencode($enrollment['bill_id']) . '" class="btn btn-sm btn-success">Pay Now</a><div class="small text-muted mt-1">Complete payment to finish enrollment</div>';
                                                        } else {
                                                            $nextStep = '<div class="small text-muted">Payment details pending. Contact cashier.</div>';
                                                        }
                                                    } elseif ($status === 'paid' || $paymentStatus === 'paid') {
                                                        $nextStep = '<div class="small text-info">Payment submitted — waiting for verification</div>';
                                                    } elseif ($paymentStatus === 'pending_verification') {
                                                        $nextStep = '<div class="small text-info">Payment awaiting verification</div>';
                                                    } elseif ($status === 'enrolled') {
                                                        $nextStep = '<div class="small text-success">Officially Enrolled — check schedule and announcements</div>';
                                                    } elseif ($status === 'not_enrolled') {
                                                        $nextStep = ($enrollmentActive) ? '<a href="/MI2/enroll_select.php" class="btn btn-sm btn-primary">Re-enroll</a>' : '<div class="small text-muted">Not enrolled — wait for next enrollment period</div>';
                                                    } elseif ($status === 'cancelled') {
                                                        $nextStep = '<div class="small text-danger">Enrollment cancelled — contact administration</div>';
                                                    } else {
                                                        $nextStep = '<div class="small text-muted">No action required</div>';
                                                    }

                                                    echo $nextStep;
                                                ?>
                                            </td>
                                            <td><?= htmlspecialchars(date('M j, Y', strtotime($enrollment['created_at']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="my-0 fw-normal"><i class="fas fa-file-alt"></i> Application Status</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($allApplications)): ?>
                        <p class="text-muted">You don't have any applications yet.</p>
                        <?php if ($enrollmentActive): ?>
                            <a href="/MI2/enroll_select.php" class="btn btn-sm btn-primary">Apply Now</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Application #</th>
                                        <th>Student Name</th>
                                        <th>Status</th>
                                        <th>Submitted Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allApplications as $application): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($application['id']) ?></td>
                                            <td><?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?></td>
                                            <td>
                                                <?php
                                                    $appStatus = $application['status'];
                                                    $appStatusClass = '';
                                                    $appStatusText = '';
                                                    $appStatusIcon = '';
                                                    switch ($appStatus) {
                                                        case 'pending':
                                                            $appStatusClass = 'badge bg-warning text-dark';
                                                            $appStatusText = 'Pending Review';
                                                            $appStatusIcon = '<i class="fas fa-clock"></i>';
                                                            break;
                                                        case 'approved':
                                                            $appStatusClass = 'badge bg-info';
                                                            $appStatusText = 'Approved - Awaiting Verification';
                                                            $appStatusIcon = '<i class="fas fa-check-circle"></i>';
                                                            break;
                                                        case 'verified':
                                                            $appStatusClass = 'badge bg-success';
                                                            $appStatusText = 'Verified - Ready for Enrollment';
                                                            $appStatusIcon = '<i class="fas fa-check-double"></i>';
                                                            break;
                                                        case 'enrolled':
                                                            $appStatusClass = 'badge bg-primary';
                                                            $appStatusText = 'Officially Enrolled';
                                                            $appStatusIcon = '<i class="fas fa-user-graduate"></i>';
                                                            break;
                                                        case 'rejected':
                                                            $appStatusClass = 'badge bg-danger';
                                                            $appStatusText = 'Rejected';
                                                            $appStatusIcon = '<i class="fas fa-times-circle"></i>';
                                                            break;
                                                        default:
                                                            $appStatusClass = 'badge bg-secondary';
                                                            $appStatusText = ucfirst($appStatus);
                                                            $appStatusIcon = '<i class="fas fa-question-circle"></i>';
                                                    }
                                                ?>
                                                <span class="<?= $appStatusClass ?>">
                                                    <?= $appStatusIcon ?> <?= htmlspecialchars($appStatusText) ?>
                                                </span>
                                                <?php if ($appStatus === 'verified'): ?>
                                                    <div class="small text-success mt-1"><i class="fas fa-info-circle"></i> You can now proceed to enrollment</div>
                                                <?php elseif ($appStatus === 'enrolled'): ?>
                                                    <div class="small text-primary mt-1"><i class="fas fa-graduation-cap"></i> You are officially enrolled!</div>
                                                <?php elseif ($appStatus === 'approved'): ?>
                                                    <div class="small text-muted mt-1"><i class="fas fa-hourglass-half"></i> Waiting for final verification</div>
                                                <?php elseif ($appStatus === 'rejected'): ?>
                                                    <div class="small text-danger mt-1"><i class="fas fa-exclamation-triangle"></i> Contact admission for details</div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars(date('M j, Y', strtotime($application['created_at']))) ?></td>
                                            <td>
                                                <?php if ($appStatus === 'verified'): ?>
                                                    <a href="/MI2/student/enrollment_form.php?app_id=<?= $application['id'] ?>" class="btn btn-sm btn-success">
                                                        <i class="fas fa-user-plus"></i> Enroll Now
                                                    </a>
                                                <?php elseif ($appStatus === 'enrolled'): ?>
                                                    <span class="badge bg-primary">
                                                        <i class="fas fa-check"></i> Enrolled
                                                    </span>
                                                <?php else: ?>
                                                    <a href="/MI2/student/application_status.php?app_id=<?= $application['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i> Check Status
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
