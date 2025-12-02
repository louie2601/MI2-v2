<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/header.php';

$period_id = isset($_GET['period_id']) ? (int)$_GET['period_id'] : null;
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : null;
$end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : null;

$message = '';

// If period_id provided, load the period dates
if ($period_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM enrollment_periods WHERE id = ? LIMIT 1");
        $stmt->execute([$period_id]);
        $period = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($period) {
            $start_date = $start_date ?: $period['start_date'];
            $end_date = $end_date ?: $period['end_date'];
        } else {
            $message = 'Enrollment period not found.';
        }
    } catch (PDOException $e) {
        error_log('Error fetching period: ' . $e->getMessage());
        $message = 'Database error while fetching period.';
    }
}

// If dates provided, run the preview query
$eligible = [];
if ($start_date && $end_date) {
    try {
        // Find users who have previous enrollments before start_date
        // and DO NOT have enrollments inside the new period range
        $sql = "SELECT u.id as user_id, u.username, u.role, COUNT(e.id) as prior_count, MAX(e.created_at) as last_enrolled_at
                FROM enrollments e
                JOIN users u ON e.user_id = u.id
                WHERE e.created_at < :start_date
                GROUP BY u.id
                HAVING MAX(CASE WHEN e.created_at >= :start_date AND e.created_at <= :end_date THEN 1 ELSE 0 END) = 0";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
        $eligible = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Error building returning preview: ' . $e->getMessage());
        $message = 'Database error while building preview.';
    }
}

?>
<main class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Preview Returning-Eligible Students</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-warning"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Enrollment Period</label>
                            <select class="form-select" name="period_id" id="periodIdSelect">
                                <option value="">-- select period (optional) --</option>
                                <?php
                                // Load periods for selection
                                try {
                                    $pstmt = $pdo->query("SELECT id, school_year, start_date, end_date, is_active FROM enrollment_periods ORDER BY created_at DESC");
                                    while ($row = $pstmt->fetch(PDO::FETCH_ASSOC)) {
                                        $label = $row['school_year'] . ' (' . $row['start_date'] . ' - ' . $row['end_date'] . ') ' . ($row['is_active'] ? '[ACTIVE]' : '');
                                        $sel = ($period_id && $period_id == $row['id']) ? 'selected' : '';
                                        echo "<option value=\"{$row['id']}\" $sel>" . htmlspecialchars($label) . "</option>\n";
                                    }
                                } catch (PDOException $e) { }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" value="<?= htmlspecialchars($start_date ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" value="<?= htmlspecialchars($end_date ?? '') ?>">
                        </div>
                        <div class="col-md-2 text-end">
                            <button type="submit" class="btn btn-primary">Preview</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ($start_date && $end_date): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="my-0">Eligible Users (prior enrollments before <?= htmlspecialchars($start_date) ?> and not enrolled between <?= htmlspecialchars($start_date) ?> and <?= htmlspecialchars($end_date) ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($eligible)): ?>
                            <p>No eligible returning users found for the selected dates.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>User ID</th>
                                            <th>Username</th>
                                            <th>Role</th>
                                            <th>Prior enrollments</th>
                                            <th>Last enrolled</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($eligible as $u): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($u['user_id']) ?></td>
                                                <td><?= htmlspecialchars($u['username']) ?></td>
                                                <td><?= htmlspecialchars(ucfirst($u['role'])) ?></td>
                                                <td><?= htmlspecialchars($u['prior_count']) ?></td>
                                                <td><?= htmlspecialchars($u['last_enrolled_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
