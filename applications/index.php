
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

function applicationEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// --------------------------------------------------
// CSRF TOKEN
// --------------------------------------------------

if (empty($_SESSION['application_status_csrf'])) {
    $_SESSION['application_status_csrf'] = bin2hex(random_bytes(32));
}

// --------------------------------------------------
// APPLICATION NOTIFICATIONS
// --------------------------------------------------

$successMessage = $_SESSION['application_success'] ?? '';
$errorMessage = $_SESSION['application_error'] ?? '';

unset(
    $_SESSION['application_success'],
    $_SESSION['application_error']
);

// Support existing GET redirects
if ($successMessage === '') {
    $successMessages = [
        'created' => 'Application added successfully.',
        'status_updated' => 'Application status updated successfully.',
        'deleted' => 'Application deleted successfully.'
    ];

    $successCode = $_GET['success'] ?? '';

    if (isset($successMessages[$successCode])) {
        $successMessage = $successMessages[$successCode];
    }
}

if ($errorMessage === '') {
    $errorMessages = [
        'invalid' => 'Invalid request or security token. Please try again.',
        'not_found' => 'Application not found.',
        'update_failed' => 'Unable to update application status.',
        'delete_failed' => 'Unable to delete application.'
    ];

    $errorCode = $_GET['error'] ?? '';

    if (isset($errorMessages[$errorCode])) {
        $errorMessage = $errorMessages[$errorCode];
    }
}

// --------------------------------------------------
// SEARCH AND FILTER
// --------------------------------------------------

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$allowedStatuses = [
    'Pending',
    'Under Review',
    'Shortlisted',
    'Rejected',
    'Hired'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(
        candidates.name LIKE ?
        OR candidates.email LIKE ?
        OR jobs.title LIKE ?
    )";

    $searchValue = '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}

if ($statusFilter !== '') {
    $conditions[] = "applications.status = ?";
    $params[] = $statusFilter;
}

$whereSQL = '';

if (!empty($conditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $conditions);
}

// --------------------------------------------------
// PAGINATION
// --------------------------------------------------

$perPage = 10;

$countSQL = "
    SELECT COUNT(*)
    FROM applications
    INNER JOIN candidates
        ON applications.candidate_id = candidates.id
    INNER JOIN jobs
        ON applications.job_id = jobs.id
    $whereSQL
";

$countStmt = $db->prepare($countSQL);
$countStmt->execute($params);

$filteredApplications = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($filteredApplications / $perPage));

$currentPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($currentPage && $currentPage > 0) ? $currentPage : 1;
$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

// --------------------------------------------------
// FETCH APPLICATIONS
// --------------------------------------------------

$sql = "
    SELECT
        applications.id,
        applications.status,
        applications.applied_at,
        candidates.name AS candidate_name,
        candidates.email AS candidate_email,
        candidates.phone AS candidate_phone,
        jobs.title AS job_title,
        jobs.department AS job_department
    FROM applications
    INNER JOIN candidates
        ON applications.candidate_id = candidates.id
    INNER JOIN jobs
        ON applications.job_id = jobs.id
    $whereSQL
    ORDER BY applications.applied_at DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// STATISTICS
// --------------------------------------------------

$totalApplications = (int)$db->query(
    "SELECT COUNT(*) FROM applications"
)->fetchColumn();

$pendingApplications = (int)$db->query(
    "SELECT COUNT(*) FROM applications WHERE status = 'Pending'"
)->fetchColumn();

$shortlistedApplications = (int)$db->query(
    "SELECT COUNT(*) FROM applications WHERE status = 'Shortlisted'"
)->fetchColumn();

$hiredApplications = (int)$db->query(
    "SELECT COUNT(*) FROM applications WHERE status = 'Hired'"
)->fetchColumn();

// --------------------------------------------------
// PRESERVE SEARCH AND FILTER IN PAGINATION
// --------------------------------------------------

$queryParams = [];

if ($search !== '') {
    $queryParams['search'] = $search;
}

if ($statusFilter !== '') {
    $queryParams['status'] = $statusFilter;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Applications | RecruitTrack</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #101413;
            color: #f1f5f3;
            font-family: Arial, Helvetica, sans-serif;
            min-height: 100vh;
        }

        .container {
            width: 94%;
            max-width: 1250px;
            margin: auto;
            padding: 35px 0;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 7px;
        }

        .header p {
            color: #8e9b95;
            font-size: 14px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid #34483d;
            background: #1b2420;
            color: #dce9e2;
        }

        .btn:hover {
            background: #26372e;
            border-color: #3e9b68;
        }

        /* Application Notifications */

        .application-notification {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
            animation: notificationSlide 0.3s ease;
        }

        .application-notification.success {
            background: rgba(22, 163, 106, .12);
            color: #4ade9a;
            border: 1px solid rgba(22, 163, 106, .3);
        }

        .application-notification.error {
            background: rgba(239, 68, 68, .12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, .3);
        }

        .application-notification-content {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .application-notification-icon {
            font-size: 17px;
            font-weight: bold;
        }

        .application-notification-close {
            background: transparent;
            border: none;
            color: inherit;
            font-size: 21px;
            cursor: pointer;
            opacity: .8;
            padding: 0 3px;
        }

        .application-notification-close:hover {
            opacity: 1;
        }

        @keyframes notificationSlide {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            padding: 22px;
        }

        .stat-card p {
            color: #8e9b95;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .stat-card h2 {
            font-size: 28px;
        }

        .search-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 22px;
        }

        .search-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .search-form input,
        .search-form select {
            flex: 1;
            min-width: 180px;
            background: #101714;
            border: 1px solid #34443a;
            border-radius: 8px;
            padding: 12px;
            color: #f1f5f3;
            font-size: 13px;
            outline: none;
        }

        .search-form input:focus,
        .search-form select:focus {
            border-color: #16a36a;
        }

        .search-button {
            background: #16a36a;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .search-button:hover {
            background: #128556;
        }

        .reset-button {
            display: inline-flex;
            align-items: center;
            padding: 12px 17px;
            border: 1px solid #34483d;
            border-radius: 8px;
            color: #dce9e2;
            text-decoration: none;
            font-size: 13px;
        }

        .table-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            overflow: hidden;
        }

        .table-heading {
            padding: 21px 23px;
            border-bottom: 1px solid #29352e;
        }

        .table-heading h2 {
            font-size: 17px;
            margin-bottom: 5px;
        }

        .table-heading p {
            font-size: 12px;
            color: #8e9b95;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1150px;
        }

        th {
            text-align: left;
            padding: 15px 20px;
            color: #8e9b95;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
            background: #141b17;
        }

        td {
            padding: 17px 20px;
            border-top: 1px solid #29352e;
            font-size: 13px;
            color: #dce9e2;
        }

        .candidate-name,
        .job-name {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .candidate-email,
        .department {
            color: #8e9b95;
            font-size: 12px;
        }

        .status-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-form select {
            min-width: 135px;
            padding: 9px;
            border: 1px solid #34483d;
            border-radius: 7px;
            background: #101714;
            color: #f1f5f3;
            font-size: 12px;
            outline: none;
        }

        .status-form select:focus {
            border-color: #16a36a;
        }

        .update-button {
            padding: 9px 12px;
            border: none;
            border-radius: 7px;
            background: #16a36a;
            color: white;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .update-button:hover {
            background: #128556;
        }

        .view-button {
            display: inline-block;
            padding: 9px 12px;
            background: #1b3026;
            color: #4ade9a;
            border: 1px solid #28533e;
            border-radius: 7px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .view-button:hover {
            background: #263f32;
            border-color: #16a36a;
        }

        .action-buttons {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .delete-button {
            background: #7f1d1d;
            color: #ffffff;
            border: 1px solid #991b1b;
            padding: 9px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }

        .delete-button:hover {
            background: #991b1b;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
            color: #8e9b95;
        }

        .empty-state h3 {
            color: #dce9e2;
            margin-bottom: 9px;
            font-size: 17px;
        }

        .empty-state p {
            font-size: 13px;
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

        @media (max-width: 850px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 500px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .container {
                width: 92%;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input,
            .search-form select {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Applications</h1>
            <p>Manage and track candidate applications.</p>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="create.php" class="btn">+ Add Application</a>
            <a href="../admin/dashboard.php" class="btn">← Back to Dashboard</a>
        </div>
    </div>

    <!-- SUCCESS NOTIFICATION -->

    <?php if ($successMessage !== ''): ?>

        <div class="application-notification success" role="status">

            <div class="application-notification-content">
                <span class="application-notification-icon">✓</span>

                <span>
                    <?= applicationEscape($successMessage) ?>
                </span>
            </div>

            <button
                type="button"
                class="application-notification-close"
                aria-label="Dismiss notification"
                onclick="this.closest('.application-notification').remove()"
            >
                &times;
            </button>

        </div>

    <?php endif; ?>


    <!-- ERROR NOTIFICATION -->

    <?php if ($errorMessage !== ''): ?>

        <div class="application-notification error" role="alert">

            <div class="application-notification-content">
                <span class="application-notification-icon">!</span>

                <span>
                    <?= applicationEscape($errorMessage) ?>
                </span>
            </div>

            <button
                type="button"
                class="application-notification-close"
                aria-label="Dismiss notification"
                onclick="this.closest('.application-notification').remove()"
            >
                &times;
            </button>

        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">
            <p>Total Applications</p>
            <h2><?= $totalApplications ?></h2>
        </div>

        <div class="stat-card">
            <p>Pending</p>
            <h2><?= $pendingApplications ?></h2>
        </div>

        <div class="stat-card">
            <p>Shortlisted</p>
            <h2><?= $shortlistedApplications ?></h2>
        </div>

        <div class="stat-card">
            <p>Hired</p>
            <h2><?= $hiredApplications ?></h2>
        </div>

    </div>


    <!-- SEARCH AND FILTERS -->

    <div class="search-card">

        <form method="GET" action="index.php" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search candidate or job..."
                value="<?= applicationEscape($search) ?>"
            >

            <select name="status">

                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $status): ?>

                    <option
                        value="<?= applicationEscape($status) ?>"
                        <?= $statusFilter === $status ? 'selected' : '' ?>
                    >
                        <?= applicationEscape($status) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="search-button">
                Search
            </button>

            <a href="index.php" class="reset-button">
                Reset
            </a>

        </form>

    </div>


    <!-- APPLICATIONS TABLE -->

    <div class="table-card">

        <div class="table-heading">

            <h2>All Applications</h2>

            <p>
                Showing <?= count($applications) ?> of
                <?= $filteredApplications ?> matching application(s)
            </p>

        </div>

        <?php if (!empty($applications)): ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Candidate</th>
                            <th>Job Position</th>
                            <th>Applied Date</th>
                            <th>Update Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($applications as $application): ?>

                            <tr>

                                <td>
                                    #<?= (int)$application['id'] ?>
                                </td>

                                <td>

                                    <div class="candidate-name">
                                        <?= applicationEscape($application['candidate_name']) ?>
                                    </div>

                                    <div class="candidate-email">
                                        <?= applicationEscape($application['candidate_email']) ?>
                                    </div>

                                </td>

                                <td>

                                    <div class="job-name">
                                        <?= applicationEscape($application['job_title']) ?>
                                    </div>

                                    <div class="department">
                                        <?= applicationEscape($application['job_department']) ?>
                                    </div>

                                </td>

                                <td>
                                    <?= applicationEscape(
                                        $application['applied_at']
                                            ? date('d M Y', strtotime($application['applied_at']))
                                            : 'N/A'
                                    ) ?>
                                </td>

                                <td>

                                    <form
                                        action="update_status.php"
                                        method="POST"
                                        class="status-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="application_id"
                                            value="<?= (int)$application['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= applicationEscape($_SESSION['application_status_csrf']) ?>"
                                        >

                                        <select name="status" required>

                                            <?php foreach ($allowedStatuses as $status): ?>

                                                <option
                                                    value="<?= applicationEscape($status) ?>"
                                                    <?= $application['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= applicationEscape($status) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button type="submit" class="update-button">
                                            Update
                                        </button>

                                    </form>

                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <a
                                            href="view.php?id=<?= (int)$application['id'] ?>"
                                            class="view-button"
                                        >
                                            View Details
                                        </a>

                                        <form
                                            action="delete.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this application?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="application_id"
                                                value="<?= (int)$application['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= applicationEscape($_SESSION['application_status_csrf']) ?>"
                                            >

                                            <button type="submit" class="delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>No Applications Found</h3>

                <p>
                    Applications will appear here once candidates apply for jobs.
                </p>

            </div>

        <?php endif; ?>


        <!-- PAGINATION -->

        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($currentPage > 1): ?>

                    <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $currentPage - 1])) ?>">
                        Previous
                    </a>

                <?php else: ?>

                    <span class="disabled-page">
                        Previous
                    </span>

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

                    <span class="disabled-page">
                        Next
                    </span>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</div>


<!-- AUTO DISMISS NOTIFICATIONS -->

<script>
document.querySelectorAll('.application-notification').forEach(function(notification) {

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
