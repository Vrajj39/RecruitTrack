
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// Get and clear one-time notifications
$jobSuccess = $_SESSION['job_success'] ?? '';
$jobError = $_SESSION['job_error'] ?? '';

unset($_SESSION['job_success'], $_SESSION['job_error']);

if (empty($_SESSION['recruittrack_toggle_csrf'])) {
    $_SESSION['recruittrack_toggle_csrf'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['recruittrack_delete_csrf'])) {
    $_SESSION['recruittrack_delete_csrf'] = bin2hex(random_bytes(32));
}

$database = new Database();
$db = $database->connect();

// Search and filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$department = trim($_GET['department'] ?? '');

if (!in_array($status, ['Active', 'Closed'], true)) {
    $status = '';
}

// Build WHERE conditions
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(jobs.title LIKE :search OR jobs.location LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($status !== '') {
    $conditions[] = "jobs.status = :status";
    $params[':status'] = $status;
}

if ($department !== '') {
    $conditions[] = "jobs.department = :department";
    $params[':department'] = $department;
}

$whereSQL = '';

if (!empty($conditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $conditions);
}

// Pagination
$perPage = 10;

$countSQL = "
    SELECT COUNT(*)
    FROM jobs
    INNER JOIN admins ON jobs.posted_by = admins.id
    $whereSQL
";

$countStmt = $db->prepare($countSQL);
$countStmt->execute($params);

$filteredJobs = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($filteredJobs / $perPage));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

$currentPage = ($currentPage && $currentPage > 0)
    ? $currentPage
    : 1;

$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

// Fetch jobs for current page
$sql = "
    SELECT jobs.*, admins.name AS admin_name
    FROM jobs
    INNER JOIN admins ON jobs.posted_by = admins.id
    $whereSQL
    ORDER BY jobs.created_at DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Departments
$departments = $db->query(
    "SELECT DISTINCT department
     FROM jobs
     WHERE department IS NOT NULL AND department != ''
     ORDER BY department"
)->fetchAll(PDO::FETCH_COLUMN);

// Global statistics
$totalJobs = $db->query(
    "SELECT COUNT(*) FROM jobs"
)->fetchColumn();

$activeJobs = $db->query(
    "SELECT COUNT(*) FROM jobs WHERE status = 'Active'"
)->fetchColumn();

$closedJobs = $db->query(
    "SELECT COUNT(*) FROM jobs WHERE status = 'Closed'"
)->fetchColumn();

function jobStatusClass($status)
{
    return $status === 'Active' ? 'active-status' : 'closed-status';
}

// Preserve filters in pagination
$queryParams = [];

if ($search !== '') {
    $queryParams['search'] = $search;
}

if ($status !== '') {
    $queryParams['status'] = $status;
}

if ($department !== '') {
    $queryParams['department'] = $department;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Job Management | RecruitTrack</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/jobs.css">

    <style>

        /* Notifications */

        .job-notification {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 14px;
            line-height: 1.5;
            border: 1px solid;
        }

        .job-notification.success {
            background: rgba(22, 163, 106, .12);
            border-color: rgba(56, 184, 121, .45);
            color: #8ce3b2;
        }

        .job-notification.error {
            background: rgba(220, 60, 60, .12);
            border-color: rgba(255, 100, 100, .4);
            color: #ffaaaa;
        }

        .job-notification-content {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .job-notification-icon {
            font-weight: 700;
        }

        .job-notification-close {
            border: 0;
            background: transparent;
            color: inherit;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
            padding: 0 3px;
        }

        /* Pagination */

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding: 22px;
            border-top: 1px solid #29352e;
        }

        .pagination a,
        .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            padding: 10px 13px;
            border-radius: 7px;
            border: 1px solid #34483d;
            background: #101714;
            color: #dce9e2;
            text-decoration: none;
            font-size: 13px;
        }

        .pagination a:hover {
            background: #26372e;
            border-color: #16a36a;
        }

        .pagination .active-page {
            background: #16a36a;
            color: white;
            border-color: #16a36a;
        }

        .pagination .disabled-page {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .pagination-info {
            text-align: center;
            padding: 15px 10px;
            color: #8e9b95;
            font-size: 13px;
        }

    </style>

</head>

<body>

<div class="jobs-page">

    <header class="jobs-header">

        <a href="../admin/dashboard.php" class="back-link">
            ← Dashboard
        </a>

        <div class="jobs-brand">
            <div class="sidebar-logo">R</div>
            <h2>Recruit<span>Track</span></h2>
        </div>

    </header>

    <main class="jobs-content">

        <div class="jobs-heading">

            <div>
                <p class="page-label">RECRUITMENT MANAGEMENT</p>
                <h1>Job Management</h1>
                <p>Manage and organize your organization's job openings.</p>
            </div>

            <a href="create.php" class="add-job-button">
                + Add New Job
            </a>

        </div>

        <!-- SUCCESS NOTIFICATION -->

        <?php if ($jobSuccess !== ''): ?>

            <div class="job-notification success" role="status">

                <div class="job-notification-content">
                    <span class="job-notification-icon">✓</span>
                    <span><?= escape($jobSuccess) ?></span>
                </div>

                <button
                    type="button"
                    class="job-notification-close"
                    aria-label="Dismiss notification"
                    onclick="this.closest('.job-notification').remove()"
                >
                    ×
                </button>

            </div>

        <?php endif; ?>

        <!-- ERROR NOTIFICATION -->

        <?php if ($jobError !== ''): ?>

            <div class="job-notification error" role="alert">

                <div class="job-notification-content">
                    <span class="job-notification-icon">!</span>
                    <span><?= escape($jobError) ?></span>
                </div>

                <button
                    type="button"
                    class="job-notification-close"
                    aria-label="Dismiss notification"
                    onclick="this.closest('.job-notification').remove()"
                >
                    ×
                </button>

            </div>

        <?php endif; ?>

        <!-- JOB STATISTICS -->

        <div class="job-stats">

            <div class="job-stat-card">
                <span>Total Jobs</span>
                <h2><?= number_format((int)$totalJobs) ?></h2>
            </div>

            <div class="job-stat-card">
                <span>Active Jobs</span>
                <h2 class="green-text"><?= number_format((int)$activeJobs) ?></h2>
            </div>

            <div class="job-stat-card">
                <span>Closed Jobs</span>
                <h2 class="yellow-text"><?= number_format((int)$closedJobs) ?></h2>
            </div>

        </div>

        <!-- SEARCH AND FILTER -->

        <form method="GET" class="job-filters">

            <input
                type="text"
                name="search"
                placeholder="Search job title or location..."
                value="<?= escape($search) ?>"
            >

            <select name="status">

                <option value="">All Statuses</option>

                <option value="Active"
                    <?= $status === 'Active' ? 'selected' : '' ?>>
                    Active
                </option>

                <option value="Closed"
                    <?= $status === 'Closed' ? 'selected' : '' ?>>
                    Closed
                </option>

            </select>

            <select name="department">

                <option value="">All Departments</option>

                <?php foreach ($departments as $dept): ?>

                    <option
                        value="<?= escape($dept) ?>"
                        <?= $department === $dept ? 'selected' : '' ?>
                    >
                        <?= escape($dept) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="filter-button">
                Search
            </button>

            <a href="index.php" class="reset-button">
                Reset
            </a>

        </form>

        <!-- JOB TABLE -->

        <div class="jobs-table-panel">

            <div class="table-heading">
                <h3>All Job Openings</h3>

                <span>
                    Showing <?= count($jobs) ?>
                    of <?= $filteredJobs ?> results
                </span>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Department</th>
                            <th>Location</th>
                            <th>Employment</th>
                            <th>Status</th>
                            <th>Posted Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($jobs): ?>

                        <?php foreach ($jobs as $job): ?>

                            <tr>

                                <td>
                                    <strong><?= escape($job['title']) ?></strong>
                                </td>

                                <td><?= escape($job['department'] ?? 'N/A') ?></td>

                                <td><?= escape($job['location'] ?? 'N/A') ?></td>

                                <td><?= escape($job['employment_type']) ?></td>

                                <td>
                                    <span class="job-status <?= jobStatusClass($job['status']) ?>">
                                        <?= escape($job['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($job['created_at'])) ?>
                                </td>

                                <td>

                                    <div class="job-actions">

                                        <a
                                            href="edit.php?id=<?= (int)$job['id'] ?>"
                                            class="edit-action"
                                        >
                                            Edit
                                        </a>

                                        <form action="toggle_status.php" method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= escape($_SESSION['recruittrack_toggle_csrf']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$job['id'] ?>"
                                            >

                                            <button type="submit" class="toggle-action">
                                                <?= $job['status'] === 'Active' ? 'Close' : 'Activate' ?>
                                            </button>

                                        </form>

                                        <form
                                            action="delete.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this job?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= escape($_SESSION['recruittrack_delete_csrf']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$job['id'] ?>"
                                            >

                                            <button type="submit" class="delete-action">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="jobs-empty">
                                No jobs found. Create your first job opening!
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- PAGINATION -->

            <?php if ($totalPages > 1): ?>

                <div class="pagination">

                    <?php if ($currentPage > 1): ?>

                        <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $currentPage - 1])) ?>">
                            Previous
                        </a>

                    <?php else: ?>

                        <span class="disabled-page">Previous</span>

                    <?php endif; ?>

                    <?php for ($page = 1; $page <= $totalPages; $page++): ?>

                        <?php if ($page === $currentPage): ?>

                            <span class="active-page">
                                <?= $page ?>
                            </span>

                        <?php else: ?>

                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page])) ?>">
                                <?= $page ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>

                        <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $currentPage + 1])) ?>">
                            Next
                        </a>

                    <?php else: ?>

                        <span class="disabled-page">Next</span>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<script>

// Automatically dismiss notifications after 5 seconds

document.querySelectorAll('.job-notification').forEach(function(notification) {

    window.setTimeout(function() {

        if (notification && notification.isConnected) {

            notification.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            notification.style.opacity = '0';
            notification.style.transform = 'translateY(-6px)';

            window.setTimeout(function() {

                if (notification.isConnected) {
                    notification.remove();
                }

            }, 300);

        }

    }, 5000);

});

</script>

</body>
</html>
