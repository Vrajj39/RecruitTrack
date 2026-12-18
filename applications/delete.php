
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// --------------------------------------------------
// DATABASE CONNECTION
// --------------------------------------------------

$database = new Database();
$db = $database->connect();

// --------------------------------------------------
// REQUEST METHOD CHECK
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $_SESSION['application_error'] =
        'Invalid request. Please try again.';

    header("Location: index.php");
    exit;
}

// --------------------------------------------------
// VALIDATE APPLICATION ID
// --------------------------------------------------

$applicationId = filter_input(
    INPUT_POST,
    'application_id',
    FILTER_VALIDATE_INT
);

if (!$applicationId || $applicationId <= 0) {

    $_SESSION['application_error'] =
        'Invalid application ID. Please try again.';

    header("Location: index.php");
    exit;
}

// --------------------------------------------------
// VALIDATE CSRF TOKEN
// --------------------------------------------------

$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['application_status_csrf']) ||
    !hash_equals($_SESSION['application_status_csrf'], $csrfToken)
) {

    $_SESSION['application_error'] =
        'Security verification failed. Please try again.';

    header("Location: index.php");
    exit;
}

// --------------------------------------------------
// DELETE APPLICATION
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

    // Delete application
    $delete = $db->prepare(
        "DELETE FROM applications WHERE id = :id"
    );

    $delete->execute([
        ':id' => $applicationId
    ]);

    // Success notification
    $_SESSION['application_success'] =
        'Application deleted successfully.';

    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION['application_error'] =
        'Unable to delete application. Please try again.';

    header("Location: index.php");
    exit;
}
