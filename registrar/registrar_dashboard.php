<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'registrar') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/db.php';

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

$message = '';
$students_to_enroll = [];
$enrolled_students_by_year = [];
$requirements = [];

try {
    // Fetch students who have paid and are ready for official enrollment
    $stmt = $pdo->query("
        SELECT 
            e.id as enrollment_id,
            e.first_name,
            e.last_name,
            e.enrollment_number,
            b.amount,
            b.status as bill_status
        FROM 
            enrollments e
        JOIN 
            bills b ON e.id = b.enrollment_id
        WHERE 
            e.status = 'paid' AND b.status = 'paid'
        ORDER BY 
            e.created_at DESC
    ");
    $students_to_enroll = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle enrollment form submission
    if (isset($_POST['enroll_student'])) {
        $enrollment_id = $_POST['enrollment_id'];
        
        try {
            $pdo->beginTransaction();
            
            // Get the app_id from the enrollment record
            $stmt = $pdo->prepare("SELECT app_id FROM enrollments WHERE id = :enrollment_id");
            $stmt->execute(['enrollment_id' => $enrollment_id]);
            $enrollment_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update enrollment status to officially enrolled
            $stmt = $pdo->prepare("UPDATE enrollments SET status = 'enrolled' WHERE id = :enrollment_id");
            $stmt->execute(['enrollment_id' => $enrollment_id]);
            
            // Update application status to enrolled
            if ($enrollment_data && $enrollment_data['app_id']) {
                $stmt = $pdo->prepare("UPDATE applications SET status = 'enrolled' WHERE id = :app_id");
                $stmt->execute(['app_id' => $enrollment_data['app_id']]);
            }
            
            $pdo->commit();
            $message = "Student successfully enrolled!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Error enrolling student: " . $e->getMessage();
        }
    }

    // Handle requirements management actions
                    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $act = $_POST['action'];
        if ($act === 'create_requirement') {
            $title = trim($_POST['title'] ?? '');
            $school_year = trim($_POST['school_year'] ?? '');
            $grade_level = trim($_POST['grade_level'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $items = trim($_POST['items'] ?? '');

            $application_type = trim($_POST['application_type'] ?? 'New Student');
            if ($title) {
                try {
                    $stmt = $pdo->prepare('INSERT INTO requirements (title, description, school_year, grade_level, created_by, application_type, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
                    $stmt->execute([$title, $description, $school_year ?: null, $grade_level ?: null, $_SESSION['user_id'] ?? null, $application_type]);
                    $reqId = $pdo->lastInsertId();

                    if ($items) {
                        $parts = array_filter(array_map('trim', explode(',', $items)));
                        $insert = $pdo->prepare('INSERT INTO requirement_items (requirement_id, item_text) VALUES (?, ?)');
                        foreach ($parts as $it) $insert->execute([$reqId, $it]);
                    }

                    header('Location: registrar_dashboard.php?success=' . urlencode('Requirement set created'));
                    exit;
                } catch (PDOException $e) {
                    error_log('Error creating requirement set: ' . $e->getMessage());
                    $message = 'Failed creating requirement set.';
                }
            }
        } elseif ($act === 'toggle_requirement' && !empty($_POST['toggle_requirement_id'])) {
            $id = (int)$_POST['toggle_requirement_id'];
            try {
                // Flip is_active
                $stmt = $pdo->prepare('UPDATE requirements SET is_active = 1 - is_active WHERE id = ?');
                $stmt->execute([$id]);
                header('Location: registrar_dashboard.php');
                exit;
            } catch (PDOException $e) {
                error_log('Error toggling requirement: ' . $e->getMessage());
            }
        } elseif ($act === 'delete_requirement' && !empty($_POST['delete_requirement_id'])) {
            $id = (int)$_POST['delete_requirement_id'];
            try {
                $stmt = $pdo->prepare('DELETE FROM requirements WHERE id = ?');
                $stmt->execute([$id]);
                header('Location: registrar_dashboard.php');
                exit;
            } catch (PDOException $e) {
                error_log('Error deleting requirement: ' . $e->getMessage());
            }
        }
    }

    // Fetch officially enrolled students grouped by year level
    $stmt = $pdo->query("
        SELECT
            e.id,
            e.first_name,
            e.middle_name,
            e.last_name,
            e.enrollment_number,
            e.grade_level
        FROM
            enrollments e
        JOIN
            users u ON e.user_id = u.id
        WHERE
            e.status = 'enrolled'
        ORDER BY
            e.grade_level, u.last_name, u.first_name
    ");
    $stmt->execute();
    $enrolled_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($enrolled_students as $student) {
        $year_level = $student['grade_level'] ?: 'N/A';
        if (!isset($enrolled_students_by_year[$year_level])) {
            $enrolled_students_by_year[$year_level] = [];
        }
        $enrolled_students_by_year[$year_level][] = $student;
    }

    // Load requirements list
    try {
        $stmt = $pdo->query("SELECT r.*, GROUP_CONCAT(ri.item_text SEPARATOR '||') AS items
            FROM requirements r
            LEFT JOIN requirement_items ri ON ri.requirement_id = r.id
            GROUP BY r.id
            ORDER BY r.created_at DESC");
        $requirements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // ignore
    }

} catch (PDOException $e) {
    $message .= " Error fetching enrolled students: " . $e->getMessage();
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
                <h1 class="h2">Registrar Dashboard</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info" role="alert">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-header">
                            <h5 class="my-0 fw-normal">Students Ready for Enrollment</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($students_to_enroll)): ?>
                                <p class="text-muted">No students are currently waiting for official enrollment.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Student Name</th>
                                                <th>Enrollment Number</th>
                                                <th>Amount Paid</th>
                                                <th>Bill Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($students_to_enroll as $student): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></td>
                                                    <td><?= htmlspecialchars($student['enrollment_number'] ?? 'N/A') ?></td>
                                                    <td>₱<?= htmlspecialchars(number_format($student['amount'], 2)) ?></td>
                                                    <td>
                                                        <span class="badge bg-success">
                                                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $student['bill_status']))) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <form method="POST" action="" class="d-inline">
                                                            <input type="hidden" name="enrollment_id" value="<?= $student['enrollment_id'] ?>">
                                                            <button type="submit" name="enroll_student" class="btn btn-sm btn-success">
                                                                <i class="fas fa-user-check"></i> Enroll Student
                                                            </button>
                                                        </form>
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

            <!-- Requirements Management (Registrar) -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-header">
                            <h5 class="my-0 fw-normal">Manage Requirements & Announcements</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" class="row g-3 mb-3">
                                <input type="hidden" name="action" value="create_requirement">
                                <div class="col-md-4">
                                    <label class="form-label">Title</label>
                                    <input name="title" class="form-control" required />
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Application Type</label>
                                    <select name="application_type" class="form-select">
                                        <option value="New Student" selected>New Student</option>
                                        <option value="Returning">Returning</option>
                                        <option value="Both">Both</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">School Year</label>
                                    <input name="school_year" class="form-control" placeholder="e.g. 2025-2026" />
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Grade Level</label>
                                    <input name="grade_level" class="form-control" placeholder="e.g. Grade 7" />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Items (comma-separated)</label>
                                    <input name="items" class="form-control" placeholder="Birth Certificate, Form 137, etc." />
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Description (optional)</label>
                                    <textarea name="description" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="col-12 text-end">
                                    <button type="submit" class="btn btn-primary">Create Requirement Set</button>
                                </div>
                            </form>

                            <?php if (empty($requirements)): ?>
                                <p class="text-muted">No requirement announcements created yet.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped mb-0">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th>School Year</th>
                                                <th>Grade Level</th>
                                                <th>Items</th>
                                                <th>App Type</th>
                                                <th>Active</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($requirements as $r): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($r['title']) ?></td>
                                                    <td><?= htmlspecialchars($r['school_year'] ?? 'All') ?></td>
                                                    <td><?= htmlspecialchars($r['grade_level'] ?? 'All') ?></td>
                                                    <td><?= htmlspecialchars(str_replace('||', ', ', $r['items'] ?? '')) ?></td>
                                                    <td><?= htmlspecialchars($r['application_type'] ?? 'New Student') ?></td>
                                                    <td><?= $r['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?></td>
                                                    <td>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="toggle_requirement_id" value="<?= $r['id'] ?>" />
                                                            <button type="submit" name="action" value="toggle_requirement" class="btn btn-sm btn-outline-primary"><?php echo $r['is_active'] ? 'Unpublish' : 'Publish'; ?></button>
                                                        </form>
                                                        <form method="POST" class="d-inline ms-1">
                                                            <input type="hidden" name="delete_requirement_id" value="<?= $r['id'] ?>" />
                                                            <button type="submit" name="action" value="delete_requirement" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this requirement set?')">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <div class="alert alert-info mt-3">
                                <strong>Important:</strong> These requirement items represent physical documents parents/students must hand in to the Registrar office. Do not accept or request photo uploads — parents should submit original paper documents in person.
                            </div>
                            
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-header">
                            <h5 class="my-0 fw-normal">Officially Enrolled Students by Year Level</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($enrolled_students_by_year)): ?>
                                <p class="text-muted">No students are currently officially enrolled.</p>
                            <?php else: ?>
                                <?php foreach ($enrolled_students_by_year as $year_level => $students): ?>
                                    <h5 class="mt-4"><?= htmlspecialchars($year_level) ?></h5>
                                    <div class="table-responsive mb-4">
                                        <table class="table table-striped table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Enrollment Number</th>
                                                    <th>Name</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($students as $student): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($student['enrollment_number'] ?? 'N/A') ?></td>
                                                        <td><?= htmlspecialchars($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
