
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['recruittrack_toggle_csrf']) ||
    !hash_equals($_SESSION['recruittrack_toggle_csrf'], $token)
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

$database = new Database();
$db = $database->connect();

try {
    $stmt = $db->prepare(
        "UPDATE jobs
         SET status = CASE
             WHEN status = 'Active' THEN 'Closed'
             ELSE 'Active'
         END,
         updated_at = NOW()
         WHERE id = :id
         AND status IN ('Active', 'Closed')"
    );

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['job_success'] = 'Job status updated successfully.';
    } else {
        $_SESSION['job_error'] = 'Job not found or status could not be changed.';
    }

} catch (PDOException $e) {
    $_SESSION['job_error'] = 'Unable to update job status.';
}

$_SESSION['recruittrack_toggle_csrf'] = bin2hex(random_bytes(32));

header('Location: index.php');
exit;
