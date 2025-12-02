<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userId = $_SESSION['user_id'];
$role = strtolower($_SESSION['role'] ?? '');
$message = '';

// Find active enrollment period
try {
    $stmt = $pdo->prepare("SELECT * FROM enrollment_periods WHERE is_active = 1 LIMIT 1");
    $stmt->execute();
    $period = $stmt->fetch(PDO::FETCH_ASSOC);
    $enrollmentActive = !empty($period);
} catch (PDOException $e) {
    error_log('Error loading enrollment period: ' . $e->getMessage());
    $enrollmentActive = false;
    $period = null;
}

if (!$enrollmentActive) {
    $message = 'Enrollment is currently not active. Please wait for the administrator to open a new enrollment period.';
}

// Helper: check if already enrolled in the current period
$alreadyEnrolled = false;
$hasPriorEnrollment = false;
if ($enrollmentActive && $period) {
    try {
        // already enrolled in current period?
        $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = :user_id AND created_at >= :start_date AND created_at <= :end_date LIMIT 1");
        $stmt->execute(['user_id' => $userId, 'start_date' => $period['start_date'], 'end_date' => $period['end_date']]);
        $alreadyEnrolled = (bool) $stmt->fetch();

        // prior enrollment before current period
        $stmt2 = $pdo->prepare("SELECT COUNT(*) as cnt FROM enrollments WHERE user_id = :user_id AND created_at < :start_date");
        $stmt2->execute(['user_id' => $userId, 'start_date' => $period['start_date']]);
        $row = $stmt2->fetch(PDO::FETCH_ASSOC);
        $hasPriorEnrollment = ($row && $row['cnt'] > 0);
    } catch (PDOException $e) {
        error_log('Error checking enrollment records: ' . $e->getMessage());
    }
}

// If there's an active period and the user has prior enrollments but hasn't enrolled in current period,
// automatically redirect them to the appropriate returning/old-student flow so they can fill the form right away.
if ($enrollmentActive && !$alreadyEnrolled && $hasPriorEnrollment) {
    if ($role === 'student') {
        header('Location: /MI2/student/old_student_enrollment.php');
        exit;
    } elseif ($role === 'parent') {
        header('Location: /MI2/Parent/parent_enrollment.php?returning=1');
        exit;
    }
}

?>

<main class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Enrollment Wizard</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-warning"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if (!$enrollmentActive): ?>
                <p class="text-muted">No active enrollment period at the moment. Please check back later.</p>
                <a class="btn btn-secondary" href="/MI2/index.php">Back to dashboard</a>
            <?php else: ?>
                <?php if ($alreadyEnrolled): ?>
                    <div class="alert alert-info">You already submitted an enrollment for <strong><?= htmlspecialchars($period['school_year']) ?></strong>. Check your <a href="/MI2/student/student_dashboard.php">dashboard</a> for details.</div>
                <?php else: ?>
                    <?php if ($role === 'student'): ?>
                        <h4>Welcome — choose the correct enrollment flow</h4>
                        <?php if ($hasPriorEnrollment): ?>
                            <p>Our records show you have an earlier enrollment — you should use the <strong>Old Student</strong> (returning) flow for this new enrollment period.</p>
                            <a class="btn btn-primary" href="/MI2/student/old_student_enrollment.php">Enroll as Returning Student</a>
                        <?php else: ?>
                            <p>It looks like you haven't enrolled before — please start a new application and follow through to enrollment.</p>
                            <a class="btn btn-primary" href="/MI2/student/new_application.php">Create Application</a>
                        <?php endif; ?>
                        
                    <?php elseif ($role === 'parent'): ?>
                        <h4>Parent enrollment</h4>
                        <?php if ($hasPriorEnrollment): ?>
                            <p>We found previous enrollments done under your account — use the returning/old-student flow for your child.</p>
                            <a class="btn btn-primary" href="/MI2/Parent/parent_enrollment.php?returning=1">Enroll a Returning Student (Parent)</a>
                        <?php else: ?>
                            
                            <p>Start a new application for a child or enroll a verified application.</p>
                            <a class="btn btn-primary" href="/MI2/Parent/parent_enrollment.php">New child application / enroll</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-warning">Enrollment is available only for students and parents.</div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
