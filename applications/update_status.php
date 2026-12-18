
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --------------------------------------------------
// REQUEST METHOD CHECK
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $_SESSION['application_error'] = 'Invalid request. Please try again.';

    header("Location: index.php");
    exit;
}

// --------------------------------------------------
// DATABASE CONNECTION
// --------------------------------------------------

$database = new Database();
$db = $database->connect();

// --------------------------------------------------
// ALLOWED APPLICATION STATUSES
// --------------------------------------------------

$allowedStatuses = [
    'Pending',
    'Under Review',
    'Shortlisted',
    'Rejected',
    'Hired'
];

// --------------------------------------------------
// GET FORM DATA
// --------------------------------------------------

$applicationId = filter_input(
    INPUT_POST,
    'application_id',
    FILTER_VALIDATE_INT
);

$newStatus = trim($_POST['status'] ?? '');
$csrfToken = $_POST['csrf_token'] ?? '';

// --------------------------------------------------
// VALIDATE REQUEST AND CSRF TOKEN
// --------------------------------------------------

if (
    !$applicationId ||
    !in_array($newStatus, $allowedStatuses, true) ||
    empty($_SESSION['application_status_csrf']) ||
    !hash_equals($_SESSION['application_status_csrf'], $csrfToken)
) {

    $_SESSION['application_error'] =
        'Invalid request or security verification failed. Please try again.';

    header("Location: index.php");
    exit;
}

// --------------------------------------------------
// UPDATE APPLICATION STATUS
// --------------------------------------------------

try {

    // Check whether application exists
    $check = $db->prepare(
        "SELECT id FROM applications WHERE id = :id"
    );

    $check->execute([
        ':id' => $applicationId
    ]);

    if (!$check->fetch()) {

        $_SESSION['application_error'] =
            'Application not found.';

        header("Location: index.php");
        exit;
    }

    // Update application status
    $update = $db->prepare(
        "UPDATE applications
         SET status = :status
         WHERE id = :id"
    );

    $update->execute([
        ':status' => $newStatus,
        ':id' => $applicationId
    ]);

    // Success notification
    $_SESSION['application_success'] =
        'Application status updated successfully.';

    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION['application_error'] =
        'Unable to update application status. Please try again.';

    header("Location: index.php");
    exit;
}
