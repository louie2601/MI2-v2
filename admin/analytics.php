<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/header.php';

$message = '';

// fetch available school years
try {
    $syStmt = $pdo->query("SELECT id, school_year, is_active FROM enrollment_periods ORDER BY start_date DESC");
    $schoolYears = $syStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $schoolYears = [];
}

$selectedYear = trim($_GET['school_year'] ?? '');

// Helper: map application/enrollment to the enrollment_period by created_at
try {
    // Funnels per school year
    $filters = '';
    if ($selectedYear && $selectedYear !== 'all') {
        // use school_year string match
        $filters = "AND ep.school_year = :school_year";
    }

    // Application counts by status
    $sqlApps = "SELECT ep.school_year, a.status, COUNT(*) AS cnt
        FROM applications a
        LEFT JOIN enrollment_periods ep ON a.created_at >= ep.start_date AND a.created_at <= ep.end_date
        WHERE 1=1 " . $filters . "
        GROUP BY ep.school_year, a.status";
    $stmt = $pdo->prepare($sqlApps);
    if ($filters) $stmt->execute(['school_year' => $selectedYear]); else $stmt->execute();
    $appsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Enrollments counts by status
    $sqlEnr = "SELECT ep.school_year, e.status, e.grade_level, COUNT(*) AS cnt
        FROM enrollments e
        LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date
        WHERE 1=1 " . $filters . "
        GROUP BY ep.school_year, e.status, e.grade_level";
    $stmt = $pdo->prepare($sqlEnr);
    if ($filters) $stmt->execute(['school_year' => $selectedYear]); else $stmt->execute();
    $enrollmentsBy = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Bills / payments summary
    $sqlBills = "SELECT ep.school_year, b.status AS bill_status, COUNT(*) AS cnt
        FROM bills b
        LEFT JOIN enrollments e ON b.enrollment_id = e.id
        LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date
        WHERE 1=1 " . $filters . "
        GROUP BY ep.school_year, b.status";
    $stmt = $pdo->prepare($sqlBills);
    if ($filters) $stmt->execute(['school_year' => $selectedYear]); else $stmt->execute();
    $billsBy = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly trend (applications/enrollments) for selected year (or current active)
    $trendYear = $selectedYear ?: ($schoolYears[0]['school_year'] ?? null);
    $trend = [];
    if ($trendYear) {
        $sqlTrendApps = "SELECT DATE_FORMAT(a.created_at, '%Y-%m') AS month, COUNT(*) as cnt
            FROM applications a
            LEFT JOIN enrollment_periods ep ON a.created_at >= ep.start_date AND a.created_at <= ep.end_date AND ep.school_year = :sy
            WHERE ep.school_year = :sy
            GROUP BY month ORDER BY month ASC";
        $stmt = $pdo->prepare($sqlTrendApps);
        $stmt->execute(['sy' => $trendYear]);
        $trend['applications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sqlTrendEnroll = "SELECT DATE_FORMAT(e.created_at, '%Y-%m') AS month, COUNT(*) as cnt
            FROM enrollments e
            LEFT JOIN enrollment_periods ep ON e.created_at >= ep.start_date AND e.created_at <= ep.end_date AND ep.school_year = :sy
            WHERE ep.school_year = :sy
            GROUP BY month ORDER BY month ASC";
        $stmt = $pdo->prepare($sqlTrendEnroll);
        $stmt->execute(['sy' => $trendYear]);
        $trend['enrollments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    $message = 'Database error: ' . $e->getMessage();
}

// Helper shape up results for display
function pivotCounts($rows, $keyField = 'status') {
    $out = [];
    foreach ($rows as $r) {
        $sy = $r['school_year'] ?? 'Unassigned';
        $k = $r[$keyField] ?? 'unknown';
        if (!isset($out[$sy])) $out[$sy] = [];
        $out[$sy][$k] = (int)$r['cnt'];
    }
    return $out;
}

$appsPivot = pivotCounts($appsByStatus, 'status');
$enrPivot = [];
foreach ($enrollmentsBy as $r) {
    $sy = $r['school_year'] ?? 'Unassigned';
    $grade = $r['grade_level'] ?? 'Unknown';
    if (!isset($enrPivot[$sy])) $enrPivot[$sy] = [];
    if (!isset($enrPivot[$sy][$grade])) $enrPivot[$sy][$grade] = [];
    $enrPivot[$sy][$grade][$r['status']] = (int)$r['cnt'];
}
$billsPivot = pivotCounts($billsBy, 'bill_status');

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Analytics — MI2</title>
  <link rel="stylesheet" href="/MI2/CSS/app.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Analytics & Reports</h1>
  </div>

  <?php if ($message): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <div class="card mb-3">
    <div class="card-body d-flex gap-3 align-items-center">
      <form method="get" class="d-flex gap-2 align-items-center">
        <label for="school_year">School Year</label>
        <select id="school_year" name="school_year" class="form-select ms-2" style="width:240px">
          <option value="all" <?= ($selectedYear==='' || $selectedYear==='all') ? 'selected' : '' ?>>All</option>
          <?php foreach ($schoolYears as $sy): ?>
            <option value="<?= htmlspecialchars($sy['school_year']) ?>" <?= ($selectedYear === $sy['school_year']) ? 'selected' : '' ?>><?= htmlspecialchars($sy['school_year'] . ($sy['is_active'] ? ' (active)' : '')) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Apply</button>
      </form>
          <div>
            <a href="/MI2/admin/analytics_export.php?type=applications&school_year=<?= urlencode($selectedYear ?: 'all') ?>" class="btn btn-outline-secondary btn-sm me-1">Export Applications CSV</a>
            <a href="/MI2/admin/analytics_export.php?type=bills&school_year=<?= urlencode($selectedYear ?: 'all') ?>" class="btn btn-outline-secondary btn-sm">Export Bills CSV</a>
          </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Applications by Status</div>
        <div class="card-body">
          <?php if (empty($appsPivot)): ?>
            <p class="text-muted">No application data available.</p>
          <?php else: ?>
            <?php foreach ($appsPivot as $sy => $map): ?>
              <h6><?= htmlspecialchars($sy) ?></h6>
              <ul class="list-group mb-3">
                <?php foreach ($map as $st => $c): ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?= htmlspecialchars(ucfirst($st)) ?>
                    <span class="badge bg-primary rounded-pill"><?= $c ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header">Bills / Payment Status</div>
        <div class="card-body">
        <?php if (empty($billsPivot)): ?>
          <p class="text-muted">No billing data available.</p>
        <?php else: ?>
            <div class="mt-3 w-100 text-end"><a href="/MI2/admin/analytics_export.php?type=bills&school_year=<?= urlencode($selectedYear ?: 'all') ?>" class="btn btn-sm btn-outline-primary">Export Bills CSV</a></div>
          <?php foreach ($billsPivot as $sy => $map): ?>
            <h6><?= htmlspecialchars($sy) ?></h6>
            <ul class="list-group mb-3">
              <?php foreach ($map as $st => $c): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <?= htmlspecialchars(ucfirst(str_replace('_',' ',$st))) ?>
                  <span class="badge bg-success rounded-pill"><?= $c ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endforeach; ?>
        <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header">Enrollments by Grade / Status</div>
    <div class="card-body">
      <?php if (empty($enrPivot)): ?>
        <p class="text-muted">No enrollment data available.</p>
      <?php else: ?>
            <div class="mt-3 w-100 text-end"><a href="/MI2/admin/analytics_export.php?type=enrollments&school_year=<?= urlencode($selectedYear ?: 'all') ?>" class="btn btn-sm btn-outline-primary">Export Enrollments CSV</a></div>
        <?php foreach ($enrPivot as $sy => $byGrade): ?>
          <h6><?= htmlspecialchars($sy) ?></h6>
          <?php foreach ($byGrade as $grade => $statMap): ?>
            <div class="mb-2">
              <strong><?= htmlspecialchars($grade) ?></strong>
              <div class="d-flex gap-2 flex-wrap mt-1">
              <?php foreach ($statMap as $st => $c): ?>
                <div class="p-2 border rounded small bg-light"><?= htmlspecialchars($st) ?>: <strong><?= $c ?></strong></div>
              <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header">Monthly Trend (<?= htmlspecialchars($trendYear ?: 'N/A') ?>)</div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <h6>Applications</h6>
          <?php if (!empty($trend['applications'])): ?>
            <ul class="list-group">
              <?php foreach ($trend['applications'] as $t): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <?= htmlspecialchars($t['month']) ?>
                  <span class="badge bg-primary rounded-pill"><?= htmlspecialchars($t['cnt']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="text-muted">No application trend data</p>
          <?php endif; ?>
          <div class="mt-2 text-end"><a href="/MI2/admin/analytics_export.php?type=trend_applications&school_year=<?= urlencode($trendYear ?: '') ?>" class="btn btn-sm btn-outline-secondary">Export Apps Trend CSV</a></div>
        </div>

        <div class="col-md-6">
          <h6>Enrollments</h6>
          <?php if (!empty($trend['enrollments'])): ?>
            <ul class="list-group">
              <?php foreach ($trend['enrollments'] as $t): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <?= htmlspecialchars($t['month']) ?>
                  <span class="badge bg-success rounded-pill"><?= htmlspecialchars($t['cnt']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p class="text-muted">No enrollment trend data</p>
          <?php endif; ?>
          <div class="mt-2 text-end"><a href="/MI2/admin/analytics_export.php?type=trend_enrollments&school_year=<?= urlencode($trendYear ?: '') ?>" class="btn btn-sm btn-outline-secondary">Export Enrollments Trend CSV</a></div>
        </div>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
