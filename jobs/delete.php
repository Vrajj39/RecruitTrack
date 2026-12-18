
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$database = new Database();
$db = $database->connect();

// Verify CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['recruittrack_delete_csrf']) ||
    !hash_equals($_SESSION['recruittrack_delete_csrf'], $token)
) {
    $_SESSION['job_error'] = 'Invalid request. Please try again.';
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    $_SESSION['job_error'] = 'Invalid job selected.';
    header('Location: index.php');
    exit;
}

try {
    // Check whether this job has applications
    $check = $db->prepare(
        "SELECT COUNT(*) FROM applications WHERE job_id = :job_id"
    );
    $check->execute([':job_id' => $id]);

    if ((int)$check->fetchColumn() > 0) {
        $_SESSION['job_error'] =
            'This job has applications and cannot be deleted. You can close it instead.';
        header('Location: index.php');
        exit;
    }

    // Delete the job
    $stmt = $db->prepare("DELETE FROM jobs WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['job_success'] = 'Job deleted successfully.';
    } else {
        $_SESSION['job_error'] = 'Job not found.';
    }

} catch (PDOException $e) {
    $_SESSION['job_error'] = 'Unable to delete this job. Please try again.';
}

$_SESSION['recruittrack_delete_csrf'] = bin2hex(random_bytes(32));

header('Location: index.php');
exit;
