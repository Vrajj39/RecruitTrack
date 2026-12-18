
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->connect();

// Generate candidate delete CSRF token
if (empty($_SESSION['candidate_delete_csrf'])) {
    $_SESSION['candidate_delete_csrf'] = bin2hex(random_bytes(32));
}

// Search and filter values
$search = trim($_GET['search'] ?? '');
$qualification = trim($_GET['qualification'] ?? '');

// Pagination settings
$perPage = 10;

$currentPage = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT
);

$currentPage = ($currentPage && $currentPage > 0)
    ? $currentPage
    : 1;

// Get available qualifications
$qualificationQuery = $db->query(
    "SELECT DISTINCT qualification
     FROM candidates
     WHERE qualification IS NOT NULL
       AND qualification != ''
     ORDER BY qualification ASC"
);

$qualifications = $qualificationQuery->fetchAll(PDO::FETCH_COLUMN);

// Build search and filter conditions
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(
        name LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
    )";

    $searchTerm = "%{$search}%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($qualification !== '') {
    $conditions[] = "qualification = ?";
    $params[] = $qualification;
}

$whereSQL = '';

if (!empty($conditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $conditions);
}

// Count filtered candidates
$countSQL = "
    SELECT COUNT(*)
    FROM candidates
    $whereSQL
";

$countStmt = $db->prepare($countSQL);
$countStmt->execute($params);

$candidateCount = (int)$countStmt->fetchColumn();

// Calculate pagination
$totalPages = max(
    1,
    (int)ceil($candidateCount / $perPage)
);

$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $perPage;

// Fetch candidates for current page
$sql = "
    SELECT id, name, email, phone, qualification, experience, created_at
    FROM candidates
    $whereSQL
    ORDER BY created_at DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination links preserve search and qualification filters
$queryParams = [];

if ($search !== '') {
    $queryParams['search'] = $search;
}

if ($qualification !== '') {
    $queryParams['qualification'] = $qualification;
}

// Candidate notifications
$candidateSuccess = $_SESSION['candidate_success'] ?? '';
$candidateError = $_SESSION['candidate_error'] ?? '';

unset($_SESSION['candidate_success'], $_SESSION['candidate_error']);

// Support existing delete redirects
if ($candidateSuccess === '' && ($_GET['success'] ?? '') === 'deleted') {
    $candidateSuccess = 'Candidate deleted successfully.';
}

if ($candidateError === '' && isset($_GET['error'])) {

    $messages = [
        'has_applications' => 'This candidate cannot be deleted because they have existing applications.',
        'invalid' => 'Security verification failed. Please try again.',
        'not_found' => 'Candidate not found.',
        'delete_failed' => 'Unable to delete candidate. Please try again.'
    ];

    $candidateError = $messages[$_GET['error']] ?? 'Something went wrong.';
}

// Helper for safe output
function candidateEscape($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Candidates | RecruitTrack</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #101413;
            color: #f1f5f3;
            min-height: 100vh;
        }

        .container {
            width: 92%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 35px 0;
        }

        /* Header */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .page-title h1 {
            font-size: 30px;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .page-title p {
            color: #8e9b95;
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Buttons */

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s ease;
            cursor: pointer;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .btn-back {
            background: #1b2420;
            color: #dce9e2;
            border-color: #34483d;
        }

        .btn-back:hover {
            background: #26372e;
            border-color: #3e9b68;
        }

        .btn-primary {
            background: #16a36a;
            color: #ffffff;
            border-color: #16a36a;
        }

        .btn-primary:hover {
            background: #128556;
            border-color: #128556;
            transform: translateY(-1px);
        }

        .btn-small {
            padding: 9px 13px;
            font-size: 12px;
        }

        .delete-button {
            background: rgba(220, 60, 60, 0.12);
            color: #ff8585;
            border: 1px solid rgba(220, 60, 60, 0.3);
            padding: 9px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .delete-button:hover {
            background: rgba(220, 60, 60, 0.22);
            border-color: #dc5555;
        }

        /* Notifications */

        .candidate-notification {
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

        .candidate-notification.success {
            background: rgba(22, 163, 106, .12);
            border-color: rgba(56, 184, 121, .45);
            color: #8ce3b2;
        }

        .candidate-notification.error {
            background: rgba(220, 60, 60, .12);
            border-color: rgba(255, 100, 100, .4);
            color: #ffaaaa;
        }

        .candidate-notification-content {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .candidate-notification-icon {
            font-weight: 700;
        }

        .candidate-notification-close {
            border: 0;
            background: transparent;
            color: inherit;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
            padding: 0 3px;
        }

        /* Summary card */

        .summary-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            padding: 22px 25px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .summary-label {
            color: #9aa9a0;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .summary-number {
            font-size: 30px;
            font-weight: 700;
            color: #ffffff;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            background: rgba(22, 163, 106, 0.13);
            color: #39d995;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
        }

        /* Main panel */

        .content-panel {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            overflow: hidden;
        }

        .panel-header {
            padding: 22px 25px;
            border-bottom: 1px solid #29352e;
        }

        .panel-header h2 {
            font-size: 18px;
            margin-bottom: 6px;
        }

        .panel-header p {
            font-size: 13px;
            color: #8e9b95;
        }

        /* Search */

        .filter-section {
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            border-bottom: 1px solid #29352e;
        }

        .search-input,
        .filter-select {
            background: #101714;
            border: 1px solid #34443a;
            color: #f1f5f3;
            padding: 12px 14px;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            min-height: 42px;
        }

        .search-input {
            flex: 1;
            min-width: 220px;
        }

        .filter-select {
            min-width: 190px;
        }

        .search-input:focus,
        .filter-select:focus {
            border-color: #16a36a;
        }

        .search-input::placeholder {
            color: #738078;
        }

        .filter-button {
            background: #16a36a;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .filter-button:hover {
            background: #128556;
        }

        .reset-link {
            color: #9aa9a0;
            text-decoration: none;
            font-size: 13px;
            padding: 10px;
        }

        .reset-link:hover {
            color: #39d995;
        }

        /* Table */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        thead {
            background: #1c2621;
        }

        th {
            color: #aab8af;
            font-size: 12px;
            font-weight: 600;
            text-align: left;
            padding: 16px 20px;
            white-space: nowrap;
        }

        td {
            padding: 17px 20px;
            border-top: 1px solid #29352e;
            font-size: 13px;
            color: #dce5df;
            vertical-align: middle;
        }

        tbody tr {
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: #1c2621;
        }

        .candidate-name {
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 5px;
        }

        .candidate-email {
            color: #8e9b95;
            font-size: 12px;
        }

        .qualification-badge {
            display: inline-block;
            background: rgba(22, 163, 106, 0.12);
            color: #51d99b;
            border: 1px solid rgba(22, 163, 106, 0.25);
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            white-space: nowrap;
        }

        .experience-text {
            color: #b7c3bb;
        }

        .date-text {
            color: #8e9b95;
            white-space: nowrap;
        }

        .candidate-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Empty state */

        .empty-state {
            text-align: center;
            padding: 55px 20px;
        }

        .empty-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            font-size: 18px;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: #8e9b95;
            font-size: 13px;
            margin-bottom: 20px;
        }

        /* Table footer */

        .table-footer {
            padding: 17px 25px;
            border-top: 1px solid #29352e;
            color: #8e9b95;
            font-size: 12px;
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

        /* Responsive */

        @media (max-width: 650px) {

            .container {
                width: 94%;
                padding: 22px 0;
            }

            .page-header {
                align-items: flex-start;
            }

            .page-title h1 {
                font-size: 25px;
            }

            .header-actions {
                width: 100%;
            }

            .header-actions .btn {
                flex: 1;
            }

            .summary-card {
                padding: 18px;
            }

            .filter-section {
                padding: 16px;
            }

            .search-input,
            .filter-select,
            .filter-button {
                width: 100%;
            }

            .candidate-actions {
                flex-wrap: wrap;
            }

            .pagination {
                gap: 6px;
                padding: 16px 10px;
            }

            .pagination a,
            .pagination span {
                min-width: 34px;
                padding: 9px 10px;
            }
        }

    </style>

</head>

<body>

<div class="container">

    <!-- Success Notification -->

    <?php if ($candidateSuccess !== ''): ?>

        <div class="candidate-notification success" role="status">

            <div class="candidate-notification-content">
                <span class="candidate-notification-icon">✓</span>
                <span><?= candidateEscape($candidateSuccess) ?></span>
            </div>

            <button
                type="button"
                class="candidate-notification-close"
                aria-label="Dismiss notification"
                onclick="this.closest('.candidate-notification').remove()"
            >
                ×
            </button>

        </div>

    <?php endif; ?>


    <!-- Error Notification -->

    <?php if ($candidateError !== ''): ?>

        <div class="candidate-notification error" role="alert">

            <div class="candidate-notification-content">
                <span class="candidate-notification-icon">!</span>
                <span><?= candidateEscape($candidateError) ?></span>
            </div>

            <button
                type="button"
                class="candidate-notification-close"
                aria-label="Dismiss notification"
                onclick="this.closest('.candidate-notification').remove()"
            >
                ×
            </button>

        </div>

    <?php endif; ?>


    <!-- Page Header -->

    <div class="page-header">

        <div class="page-title">
            <h1>Candidates</h1>
            <p>Manage and organize your recruitment candidates.</p>
        </div>

        <div class="header-actions">

            <a href="../admin/dashboard.php" class="btn btn-back">
                ← Back to Dashboard
            </a>

            <a href="create.php" class="btn btn-primary">
                + Add Candidate
            </a>

        </div>

    </div>


    <!-- Candidate Summary -->

    <div class="summary-card">

        <div>
            <div class="summary-label">Candidates Found</div>

            <div class="summary-number">
                <?= number_format($candidateCount) ?>
            </div>
        </div>

        <div class="summary-icon">
            ♙
        </div>

    </div>


    <!-- Candidate Management Panel -->

    <div class="content-panel">

        <div class="panel-header">

            <h2>All Candidates</h2>

            <p>
                View and search your registered candidates.
            </p>

        </div>


        <!-- Search and Filters -->

        <form method="GET" action="index.php" class="filter-section">

            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search name, email or phone..."
                value="<?= candidateEscape($search) ?>"
            >

            <select name="qualification" class="filter-select">

                <option value="">All Qualifications</option>

                <?php foreach ($qualifications as $item): ?>

                    <option
                        value="<?= candidateEscape($item) ?>"
                        <?= $qualification === $item ? 'selected' : '' ?>
                    >
                        <?= candidateEscape($item) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="filter-button">
                Search
            </button>

            <a href="index.php" class="reset-link">
                Reset
            </a>

        </form>


        <!-- Candidates Table -->

        <?php if (!empty($candidates)): ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Candidate</th>
                            <th>Phone</th>
                            <th>Qualification</th>
                            <th>Experience</th>
                            <th>Added On</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($candidates as $candidate): ?>

                            <tr>

                                <td>

                                    <div class="candidate-name">
                                        <?= candidateEscape($candidate['name']) ?>
                                    </div>

                                    <div class="candidate-email">
                                        <?= candidateEscape($candidate['email']) ?>
                                    </div>

                                </td>

                                <td>
                                    <?= candidateEscape(
                                        $candidate['phone'] ?: 'Not provided'
                                    ) ?>
                                </td>

                                <td>

                                    <span class="qualification-badge">
                                        <?= candidateEscape(
                                            $candidate['qualification'] ?: 'Not specified'
                                        ) ?>
                                    </span>

                                </td>

                                <td class="experience-text">
                                    <?= candidateEscape(
                                        $candidate['experience'] ?: 'Not specified'
                                    ) ?>
                                </td>

                                <td class="date-text">

                                    <?php

                                    if (!empty($candidate['created_at'])) {
                                        echo date(
                                            'd M Y',
                                            strtotime($candidate['created_at'])
                                        );
                                    } else {
                                        echo 'N/A';
                                    }

                                    ?>

                                </td>

                                <td>

                                    <div class="candidate-actions">

                                        <a
                                            href="view.php?id=<?= (int)$candidate['id'] ?>"
                                            class="btn btn-back btn-small"
                                        >
                                            View
                                        </a>

                                        <a
                                            href="edit.php?id=<?= (int)$candidate['id'] ?>"
                                            class="btn btn-primary btn-small"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="delete.php"
                                            onsubmit="return confirm('Are you sure you want to delete this candidate? This action cannot be undone.');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$candidate['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= candidateEscape(
                                                    $_SESSION['candidate_delete_csrf']
                                                ) ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="delete-button"
                                            >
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


            <!-- Pagination -->

            <?php if ($totalPages > 1): ?>

                <div class="pagination">

                    <!-- Previous Button -->

                    <?php if ($currentPage > 1): ?>

                        <?php
                        $previousParams = $queryParams;
                        $previousParams['page'] = $currentPage - 1;
                        ?>

                        <a href="?<?= http_build_query($previousParams) ?>">
                            ← Previous
                        </a>

                    <?php else: ?>

                        <span class="disabled-page">
                            ← Previous
                        </span>

                    <?php endif; ?>


                    <!-- Page Numbers -->

                    <?php for (
                        $page = 1;
                        $page <= $totalPages;
                        $page++
                    ): ?>

                        <?php
                        $pageParams = $queryParams;
                        $pageParams['page'] = $page;
                        ?>

                        <?php if ($page === $currentPage): ?>

                            <span class="active-page">
                                <?= $page ?>
                            </span>

                        <?php else: ?>

                            <a href="?<?= http_build_query($pageParams) ?>">
                                <?= $page ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>


                    <!-- Next Button -->

                    <?php if ($currentPage < $totalPages): ?>

                        <?php
                        $nextParams = $queryParams;
                        $nextParams['page'] = $currentPage + 1;
                        ?>

                        <a href="?<?= http_build_query($nextParams) ?>">
                            Next →
                        </a>

                    <?php else: ?>

                        <span class="disabled-page">
                            Next →
                        </span>

                    <?php endif; ?>

                </div>

            <?php endif; ?>


        <?php else: ?>

            <!-- Empty State -->

            <div class="empty-state">

                <div class="empty-icon">♙</div>

                <h3>No Candidates Found</h3>

                <p>
                    No candidates match your search.
                    Try another keyword or add a new candidate.
                </p>

                <a href="create.php" class="btn btn-primary">
                    + Add Candidate
                </a>

            </div>

        <?php endif; ?>


        <!-- Table Footer -->

        <div class="table-footer">

            <?php if ($candidateCount > 0): ?>

                Showing
                <?= $offset + 1 ?>
                -
                <?= min($offset + count($candidates), $candidateCount) ?>
                of
                <?= number_format($candidateCount) ?>
                candidates

            <?php else: ?>

                Showing 0 candidates

            <?php endif; ?>

        </div>

    </div>

</div>

<script>

// Automatically dismiss notifications after 5 seconds

document.querySelectorAll('.candidate-notification').forEach(function(notification) {

    window.setTimeout(function() {

        if (notification && notification.isConnected) {

            notification.style.transition =
                'opacity 0.3s ease, transform 0.3s ease';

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
