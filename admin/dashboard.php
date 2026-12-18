
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

$database = new Database();
$db = $database->connect();

// Fetch dashboard statistics
$totalJobs = $db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();

$totalCandidates = $db->query("SELECT COUNT(*) FROM candidates")->fetchColumn();

$totalApplications = $db->query("SELECT COUNT(*) FROM applications")->fetchColumn();

$shortlisted = $db->query(
    "SELECT COUNT(*) FROM applications WHERE status = 'Shortlisted'"
)->fetchColumn();

$pending = $db->query(
    "SELECT COUNT(*) FROM applications WHERE status = 'Pending'"
)->fetchColumn();

$hired = $db->query(
    "SELECT COUNT(*) FROM applications WHERE status = 'Hired'"
)->fetchColumn();

// Fetch application status statistics
$statusQuery = $db->query(
    "SELECT status, COUNT(*) AS total
     FROM applications
     GROUP BY status"
);

$statusCounts = [
    'Pending' => 0,
    'Under Review' => 0,
    'Shortlisted' => 0,
    'Rejected' => 0,
    'Hired' => 0
];

foreach ($statusQuery->fetchAll() as $row) {
    if (array_key_exists($row['status'], $statusCounts)) {
        $statusCounts[$row['status']] = (int)$row['total'];
    }
}

// Fetch recent applications
$recentQuery = $db->query(
    "SELECT
        applications.id,
        applications.status,
        applications.applied_at,
        candidates.name AS candidate_name,
        candidates.email AS candidate_email,
        jobs.title AS job_title
     FROM applications
     INNER JOIN candidates
        ON applications.candidate_id = candidates.id
     INNER JOIN jobs
        ON applications.job_id = jobs.id
     ORDER BY applications.applied_at DESC
     LIMIT 5"
);

$recentApplications = $recentQuery->fetchAll();

// Status styling
function getStatusClass($status)
{
    $classes = [
        'Pending' => 'pending',
        'Under Review' => 'review',
        'Shortlisted' => 'shortlisted',
        'Rejected' => 'rejected',
        'Hired' => 'hired'
    ];

    return $classes[$status] ?? 'pending';
}

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$initial = strtoupper(substr($adminName, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | RecruitTrack</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<div class="dashboard-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar" id="sidebar">

        <div class="sidebar-brand">
            <div class="sidebar-logo">R</div>
            <h2>Recruit<span>Track</span></h2>
        </div>

        <p class="nav-label">MAIN MENU</p>

        <nav class="sidebar-nav">

            <a href="dashboard.php" class="nav-link active">
                <span class="nav-icon">▦</span>
                Dashboard
            </a>

            <a href="../jobs/index.php" class="nav-link">
                <span class="nav-icon">▣</span>
                Jobs
            </a>

            <a href="../candidates/index.php" class="nav-link">
                <span class="nav-icon">♙</span>
                Candidates
            </a>

            <a href="../applications/index.php" class="nav-link">
                <span class="nav-icon">▤</span>
                Applications
            </a>

            <a href="profile.php" class="nav-link">
                <span class="nav-icon">👤</span>
                My Profile
            </a>

        </nav>

        <p class="nav-label">PREFERENCES</p>

        <nav class="sidebar-nav">

            <span class="nav-link disabled">
                <span class="nav-icon">⚙</span>
                Settings
                <small class="coming-soon">SOON</small>
            </span>

        </nav>

        <div class="sidebar-bottom">

            <div class="admin-mini">

                <div class="admin-avatar">
                    <?= escape($initial) ?>
                </div>

                <div class="admin-mini-info">
                    <h4><?= escape($adminName) ?></h4>
                    <p>Administrator</p>
                </div>

            </div>

            <form action="logout.php" method="POST" class="logout-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escape(generateCsrfToken()) ?>"
                >

                <button type="submit" class="nav-link logout-link">
                    <span class="nav-icon">↪</span>
                    Logout
                </button>

            </form>

        </div>

    </aside>

    <!-- MOBILE SIDEBAR BACKDROP -->

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <!-- TOPBAR -->

        <header class="topbar">

            <div class="topbar-left">

                <button
                    class="mobile-menu"
                    id="menuToggle"
                    aria-label="Toggle navigation"
                    aria-expanded="false"
                    aria-controls="sidebar"
                    type="button"
                >
                    ☰
                </button>

                <h3>Dashboard Overview</h3>

            </div>

            <div class="topbar-right">

                <span class="topbar-date">
                    <?= date('d F Y') ?>
                </span>

            </div>

        </header>


        <!-- PAGE CONTENT -->

        <section class="page-content">

            <div class="page-heading">

                <div>

                    <h1>Welcome back, <?= escape($adminName) ?> 👋</h1>

                    <p>
                        Here's what's happening with your recruitment today.
                    </p>

                </div>

                <div class="live-badge">
                    <span class="live-dot"></span>
                    SYSTEM ACTIVE
                </div>

            </div>


            <!-- STATISTICS CARDS -->

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon icon-green">▣</span>
                    </div>

                    <h2 class="stat-number">
                        <?= number_format((int)$totalJobs) ?>
                    </h2>

                    <p class="stat-title">Total Jobs</p>
                </div>


                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon icon-blue">♙</span>
                    </div>

                    <h2 class="stat-number">
                        <?= number_format((int)$totalCandidates) ?>
                    </h2>

                    <p class="stat-title">Total Candidates</p>
                </div>


                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon icon-purple">▤</span>
                    </div>

                    <h2 class="stat-number">
                        <?= number_format((int)$totalApplications) ?>
                    </h2>

                    <p class="stat-title">Total Applications</p>
                </div>


                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon icon-green">✓</span>
                    </div>

                    <h2 class="stat-number">
                        <?= number_format((int)$shortlisted) ?>
                    </h2>

                    <p class="stat-title">Shortlisted Candidates</p>
                </div>


                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon icon-yellow">◷</span>
                    </div>

                    <h2 class="stat-number">
                        <?= number_format((int)$pending) ?>
                    </h2>

                    <p class="stat-title">Pending Applications</p>
                </div>


                <div class="stat-card">
                    <div class="stat-top">
                        <span class="stat-icon icon-purple">★</span>
                    </div>

                    <h2 class="stat-number">
                        <?= number_format((int)$hired) ?>
                    </h2>

                    <p class="stat-title">Hired Applications</p>
                </div>

            </div>


            <!-- QUICK ACTIONS -->

            <div class="quick-actions-section">

                <div class="quick-actions-heading">

                    <div>
                        <h3>Quick Actions</h3>
                        <p>Manage your recruitment activities quickly.</p>
                    </div>

                </div>

                <div class="quick-actions-grid">

                    <!-- ADD JOB -->

                    <a href="../jobs/create.php" class="quick-action-card">

                        <span class="quick-action-icon">＋</span>

                        <div>
                            <h4>Add New Job</h4>
                            <p>Create and publish a job opening.</p>
                        </div>

                        <span class="quick-action-arrow">→</span>

                    </a>


                    <!-- ADD CANDIDATE -->

                    <a href="../candidates/create.php" class="quick-action-card">

                        <span class="quick-action-icon">♙</span>

                        <div>
                            <h4>Add Candidate</h4>
                            <p>Register a new candidate profile.</p>
                        </div>

                        <span class="quick-action-arrow">→</span>

                    </a>


                    <!-- ADD APPLICATION -->

                    <a href="../applications/create.php" class="quick-action-card">

                        <span class="quick-action-icon">▤</span>

                        <div>
                            <h4>Add Application</h4>
                            <p>Connect a candidate with a job.</p>
                        </div>

                        <span class="quick-action-arrow">→</span>

                    </a>

                </div>

            </div>


            <!-- ANALYTICS SECTION -->

            <div class="dashboard-grid">

                <div class="panel">

                    <div class="panel-header">

                        <div>
                            <h3>Recruitment Analytics</h3>
                            <p>Overview of application activity</p>
                        </div>

                        <span class="panel-tag">All Time</span>

                    </div>

                    <div class="chart-container">
                        <canvas id="applicationChart"></canvas>
                    </div>

                </div>


                <div class="panel">

                    <div class="panel-header">

                        <div>
                            <h3>Application Overview</h3>
                            <p>Current application statuses</p>
                        </div>

                    </div>

                    <div class="status-list">

                        <?php
                        $statusColors = [
                            'Pending' => '#e8bd63',
                            'Under Review' => '#83b7f2',
                            'Shortlisted' => '#38b879',
                            'Rejected' => '#ef6868',
                            'Hired' => '#b99bea'
                        ];
                        ?>

                        <?php foreach ($statusCounts as $status => $count): ?>

                            <div class="status-item">

                                <div class="status-name">

                                    <span
                                        class="status-dot"
                                        style="background: <?= $statusColors[$status] ?>;"
                                    ></span>

                                    <?= escape($status) ?>

                                </div>

                                <span class="status-count">
                                    <?= number_format($count) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>


            <!-- RECENT APPLICATIONS -->

            <div class="table-panel">

                <div class="panel-header">

                    <div>
                        <h3>Recent Applications</h3>
                        <p>Latest candidate applications received</p>
                    </div>

                    <span class="panel-tag">
                        Latest 5
                    </span>

                </div>


                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Candidate</th>
                                <th>Position</th>
                                <th>Applied Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($recentApplications) > 0): ?>

                                <?php foreach ($recentApplications as $application): ?>

                                    <tr>

                                        <td>
                                            <div class="candidate-name">
                                                <?= escape($application['candidate_name']) ?>
                                            </div>

                                            <div class="candidate-email">
                                                <?= escape($application['candidate_email']) ?>
                                            </div>
                                        </td>

                                        <td>
                                            <?= escape($application['job_title']) ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                'd M Y',
                                                strtotime($application['applied_at'])
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= escape(getStatusClass($application['status'])) ?>">
                                                <?= escape($application['status']) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4" class="empty-state">
                                        No applications found yet.
                                        Applications will appear here when candidates apply.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

</div>


<!-- CHART.JS -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    window.recruitmentStats = <?= json_encode(
        $statusCounts,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    ) ?>;
</script>

<script src="../assets/js/dashboard.js"></script>

</body>
</html>
