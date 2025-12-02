<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admission') {
    header('Location: ../index.php');
    exit;
}

// Include database connection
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

// Get real application statistics
try {
    // Total applications
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM applications");
    $totalApplications = $stmt->fetch()['count'];
    
    // Applications by status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM applications GROUP BY status");
    $applicationStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convert to associative array for easy access
    $stats = [];
    foreach ($applicationStats as $stat) {
        $stats[$stat['status']] = $stat['count'];
    }
    
    $pendingCount = isset($stats['pending']) ? $stats['pending'] : 0;
    $approvedCount = isset($stats['approved']) ? $stats['approved'] : 0;
    $rejectedCount = isset($stats['rejected']) ? $stats['rejected'] : 0;
    
} catch (PDOException $e) {
    error_log("Database error in admission dashboard: " . $e->getMessage());
    $totalApplications = 0;
    $pendingCount = 0;
    $approvedCount = 0;
    $rejectedCount = 0;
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
				<h1 class="h2">Admission Dashboard</h1>
			</div>
			
			<div class="mb-4">
				<h3>Welcome to the Admission Area</h3>
				<p>As an admission officer, you can review and manage student applications.</p>
				<a href="/MI2/admission/manage_applications.php" class="btn btn-primary">Manage Applications</a>
				<div class="mt-3">
				  <input id="admission-search" class="form-control" placeholder="Quick search applicants by name or id..." style="max-width:480px; display:inline-block;">
				  <div id="admission-search-results" class="list-group mt-2" style="max-height:200px; overflow:auto; display:none; width:480px;"></div>
				</div>
			</div>
			
			<div class="row mb-4">
				<div class="col-md-6">
					<div class="card">
						<div class="card-header">
							<h5 class="mb-0">Application Statistics</h5>
						</div>
						<div class="card-body">
							<ul class="list-group list-group-flush">
								<li class="list-group-item d-flex justify-content-between align-items-center">
									Total Applications
									<span class="badge bg-primary rounded-pill"><?php echo $totalApplications; ?></span>
								</li>
								<li class="list-group-item d-flex justify-content-between align-items-center">
									Pending Review
									<span class="badge bg-warning rounded-pill"><?php echo $pendingCount; ?></span>
								</li>
								<li class="list-group-item d-flex justify-content-between align-items-center">
									Approved
									<span class="badge bg-success rounded-pill"><?php echo $approvedCount; ?></span>
								</li>
								<li class="list-group-item d-flex justify-content-between align-items-center">
									Rejected
									<span class="badge bg-danger rounded-pill"><?php echo $rejectedCount; ?></span>
								</li>
							</ul>
						</div>
					</div>
				</div>
				
				<div class="col-md-6">
					<div class="card">
						<div class="card-header">
							<h5 class="mb-0">Quick Actions</h5>
						</div>
						<div class="card-body">
							<div class="d-grid gap-2">
								<a href="/MI2/admission/manage_applications.php" class="btn btn-primary">Review Applications</a>
								<a href="#" class="btn btn-secondary">View Reports</a>
								<a href="#" class="btn btn-secondary">Settings</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Admission quick search/typeahead
(function(){
	const input = document.getElementById('admission-search');
	const results = document.getElementById('admission-search-results');
	if (!input) return;
	let t;
	input.addEventListener('input', function(){
		const q = input.value.trim();
		clearTimeout(t);
		if (!q) { results.style.display = 'none'; return; }
		t = setTimeout(async ()=>{
			try {
				const res = await fetch('/MI2/PHP/search_applicants.php?q=' + encodeURIComponent(q));
				const json = await res.json();
				if (json.success && json.data.length) {
					results.innerHTML = json.data.map(r => `<a class="list-group-item list-group-item-action" href="/MI2/admission/manage_applications.php?highlight=${r.id}">${r.label} — ${r.application_type || ''} <small class='text-muted'>${r.created_at || ''}</small></a>`).join('');
					results.style.display = '';
				} else { results.style.display = 'none'; }
			} catch (e) { results.style.display = 'none'; }
		}, 200);
	});
	document.addEventListener('click', (e)=>{ if (!e.target.closest('#admission-search-results') && !e.target.closest('#admission-search')) results.style.display='none' });

	// Load recent applicants (small quick list under quick actions if present)
	(async ()=>{
		try {
			const res = await fetch('/MI2/PHP/recent_applicants.php?limit=6');
			const json = await res.json();
			if (json.success && json.data.length) {
				const container = document.createElement('div');
				container.className = 'mt-3';
				container.innerHTML = '<strong>Recent applicants:</strong> ' + json.data.map(r => `<button class="btn btn-sm btn-outline-secondary ms-1" onclick="location='/MI2/admission/manage_applications.php?highlight=${r.id}'">${r.label}</button>`).join('');
				const quickActions = document.querySelector('.card .card-body .d-grid');
				if (quickActions) quickActions.appendChild(container);
			}
		} catch (e) {}
	})();
})();
</script>
</body>
</html>