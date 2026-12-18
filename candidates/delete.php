
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Validate candidate ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

// Validate CSRF token
if (
    empty($_SESSION['candidate_delete_csrf']) ||
    !isset($_POST['csrf_token']) ||
    !hash_equals($_SESSION['candidate_delete_csrf'], $_POST['csrf_token'])
) {
    header("Location: index.php?error=invalid");
    exit;
}

// Check whether candidate has applications
$check = $db->prepare(
    "SELECT COUNT(*) FROM applications WHERE candidate_id = ?"
);
$check->execute([$id]);

$applicationCount = (int)$check->fetchColumn();

if ($applicationCount > 0) {
    header("Location: index.php?error=has_applications");
    exit;
}

// Fetch candidate and resume path
$checkCandidate = $db->prepare(
    "SELECT id, resume_path FROM candidates WHERE id = ?"
);
$checkCandidate->execute([$id]);

$candidate = $checkCandidate->fetch(PDO::FETCH_ASSOC);

if (!$candidate) {
    header("Location: index.php?error=not_found");
    exit;
}

try {

    // Delete candidate from database first
    $delete = $db->prepare(
        "DELETE FROM candidates WHERE id = ?"
    );

    $delete->execute([$id]);

    if ($delete->rowCount() !== 1) {
        header("Location: index.php?error=delete_failed");
        exit;
    }

    // Delete resume file only after successful database deletion
    $resumePath = $candidate['resume_path'];

    if (!empty($resumePath)) {

        $resumeFileName = basename($resumePath);
        $resumeExtension = strtolower(
            pathinfo($resumeFileName, PATHINFO_EXTENSION)
        );

        // Allow only files inside uploads/resumes
        $safeResumePath =
            strpos($resumePath, 'uploads/resumes/') === 0 &&
            !str_contains($resumeFileName, '/') &&
            !str_contains($resumeFileName, '\\') &&
            in_array($resumeExtension, ['pdf', 'doc', 'docx'], true);

        if ($safeResumePath) {

            $resumeAbsolutePath =
                __DIR__ . '/../uploads/resumes/' . $resumeFileName;

            if (is_file($resumeAbsolutePath)) {
                if (!unlink($resumeAbsolutePath)) {
                    error_log("Unable to delete resume file for candidate ID: " . $id);
                }
            }
        }
    }

    unset($_SESSION['candidate_delete_csrf']);

    header("Location: index.php?success=deleted");
    exit;

} catch (Throwable $e) {

    error_log($e->getMessage());

    header("Location: index.php?error=delete_failed");
    exit;
}
