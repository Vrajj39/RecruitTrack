
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

$errors = [];

$allowedStatuses = [
    'Pending',
    'Under Review',
    'Shortlisted',
    'Rejected',
    'Hired'
];

$candidateId = '';
$jobId = '';
$status = 'Pending';

// --------------------------------------------------
// CSRF TOKEN
// --------------------------------------------------

if (empty($_SESSION['application_create_csrf'])) {
    $_SESSION['application_create_csrf'] = bin2hex(random_bytes(32));
}

// --------------------------------------------------
// FETCH CANDIDATES
// --------------------------------------------------

$candidateStmt = $db->query("
    SELECT id, name, email
    FROM candidates
    ORDER BY name ASC
");

$candidates = $candidateStmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// FETCH ACTIVE JOBS
// --------------------------------------------------

$jobStmt = $db->query("
    SELECT id, title, department
    FROM jobs
    WHERE status = 'Active'
    ORDER BY title ASC
");

$jobs = $jobStmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// PROCESS FORM
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $candidateId = filter_input(INPUT_POST, 'candidate_id', FILTER_VALIDATE_INT);
    $jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
    $status = trim($_POST['status'] ?? '');

    // CSRF validation
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['application_create_csrf'],
            $_POST['csrf_token']
        )
    ) {
        $errors[] = "Invalid request. Please refresh and try again.";
    }

    // Candidate validation
    if (!$candidateId || $candidateId <= 0) {
        $errors[] = "Please select a candidate.";
    }

    // Job validation
    if (!$jobId || $jobId <= 0) {
        $errors[] = "Please select a job.";
    }

    // Status validation
    if (!in_array($status, $allowedStatuses, true)) {
        $errors[] = "Please select a valid application status.";
    }

    // Verify candidate exists
    if (empty($errors)) {

        $checkCandidate = $db->prepare(
            "SELECT id FROM candidates WHERE id = ?"
        );

        $checkCandidate->execute([$candidateId]);

        if (!$checkCandidate->fetch()) {
            $errors[] = "Selected candidate does not exist.";
        }
    }

    // Verify job exists and is active
    if (empty($errors)) {

        $checkJob = $db->prepare(
            "SELECT id FROM jobs WHERE id = ? AND status = 'Active'"
        );

        $checkJob->execute([$jobId]);

        if (!$checkJob->fetch()) {
            $errors[] = "Selected job does not exist or is closed.";
        }
    }

    // Prevent duplicate applications
    if (empty($errors)) {

        $duplicateCheck = $db->prepare("
            SELECT id
            FROM applications
            WHERE candidate_id = ? AND job_id = ?
        ");

        $duplicateCheck->execute([$candidateId, $jobId]);

        if ($duplicateCheck->fetch()) {
            $errors[] = "This candidate already has an application for this job.";
        }
    }

    // --------------------------------------------------
    // INSERT APPLICATION
    // --------------------------------------------------

    if (empty($errors)) {

        try {

            $insert = $db->prepare("
                INSERT INTO applications
                    (candidate_id, job_id, status, applied_at)
                VALUES
                    (?, ?, ?, NOW())
            ");

            $insert->execute([
                $candidateId,
                $jobId,
                $status
            ]);

            // Clear creation CSRF token
            unset($_SESSION['application_create_csrf']);

            // Session-based success notification
            $_SESSION['application_success'] =
                'Application added successfully.';

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $errors[] = "Unable to create application. Please try again.";
        }
    }
}

// --------------------------------------------------
// ESCAPE OUTPUT
// --------------------------------------------------

function createApplicationEscape($value) {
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

    <title>Add Application | RecruitTrack</title>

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
            width: 92%;
            max-width: 850px;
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

        /* Back to Dashboard */

        .back-dashboard {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 10px 15px;
            margin-bottom: 22px;
            border: 1px solid #354039;
            border-radius: 8px;
            background: #202822;
            color: #64d69a;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .back-dashboard:hover {
            background: #294b39;
            border-color: #38b879;
            color: #ffffff;
        }

        .form-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            padding: 28px;
        }

        .form-heading {
            margin-bottom: 25px;
        }

        .form-heading h2 {
            font-size: 18px;
            margin-bottom: 7px;
        }

        .form-heading p {
            font-size: 13px;
            color: #8e9b95;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        label {
            font-size: 13px;
            color: #c5d0c9;
            font-weight: 600;
        }

        select {
            width: 100%;
            background: #101714;
            border: 1px solid #34443a;
            border-radius: 8px;
            padding: 13px;
            color: #f1f5f3;
            font-size: 13px;
            outline: none;
        }

        select:focus {
            border-color: #16a36a;
        }

        .help-text {
            color: #84938a;
            font-size: 12px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #29352e;
        }

        .btn-primary {
            background: #16a36a;
            color: white;
            border: none;
            padding: 13px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #128556;
        }

        .btn-primary:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .error-box {
            background: rgba(220, 60, 60, 0.10);
            border: 1px solid rgba(220, 60, 60, 0.35);
            color: #ff9999;
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .error-box ul {
            padding-left: 20px;
            margin-top: 8px;
        }

        .empty-notice {
            background: #101714;
            border: 1px solid #34443a;
            padding: 16px;
            border-radius: 8px;
            color: #d4a85b;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 600px) {

            .form-card {
                padding: 20px;
            }

            .header {
                align-items: flex-start;
            }

            .header h1 {
                font-size: 24px;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn,
            .form-actions .btn-primary {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <!-- BACK TO DASHBOARD -->

    <a href="../admin/dashboard.php" class="back-dashboard">
        <span>←</span>
        Back to Dashboard
    </a>

    <div class="header">

        <div>
            <h1>Add Application</h1>
            <p>Assign a candidate to an available job.</p>
        </div>

        <a href="index.php" class="btn">
            ← Back to Applications
        </a>

    </div>

    <div class="form-card">

        <div class="form-heading">
            <h2>Application Information</h2>
            <p>Select the candidate, job position, and initial status.</p>
        </div>

        <!-- VALIDATION ERRORS -->

        <?php if (!empty($errors)): ?>

            <div class="error-box" role="alert">

                <strong>Please fix the following errors:</strong>

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li>
                            <?= createApplicationEscape($error) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <?php if (empty($candidates)): ?>

            <div class="empty-notice">
                No candidates are available. Please add a candidate first.
            </div>

        <?php elseif (empty($jobs)): ?>

            <div class="empty-notice">
                No active jobs are available. Please create or activate a job first.
            </div>

        <?php else: ?>

            <form method="POST" action="create.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= createApplicationEscape($_SESSION['application_create_csrf']) ?>"
                >

                <div class="form-grid">

                    <div class="form-group">

                        <label for="candidate_id">
                            Select Candidate *
                        </label>

                        <select id="candidate_id" name="candidate_id" required>

                            <option value="">
                                Choose a candidate
                            </option>

                            <?php foreach ($candidates as $candidate): ?>

                                <option
                                    value="<?= (int)$candidate['id'] ?>"
                                    <?= (string)$candidateId === (string)$candidate['id'] ? 'selected' : '' ?>
                                >
                                    <?= createApplicationEscape($candidate['name']) ?>
                                    (<?= createApplicationEscape($candidate['email']) ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="job_id">
                            Select Job Position *
                        </label>

                        <select id="job_id" name="job_id" required>

                            <option value="">
                                Choose a job
                            </option>

                            <?php foreach ($jobs as $job): ?>

                                <option
                                    value="<?= (int)$job['id'] ?>"
                                    <?= (string)$jobId === (string)$job['id'] ? 'selected' : '' ?>
                                >
                                    <?= createApplicationEscape($job['title']) ?>
                                    - <?= createApplicationEscape($job['department']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="status">
                            Application Status *
                        </label>

                        <select id="status" name="status" required>

                            <?php foreach ($allowedStatuses as $allowedStatus): ?>

                                <option
                                    value="<?= createApplicationEscape($allowedStatus) ?>"
                                    <?= $status === $allowedStatus ? 'selected' : '' ?>
                                >
                                    <?= createApplicationEscape($allowedStatus) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <p class="help-text">
                            New applications are normally created with Pending status.
                        </p>

                    </div>

                </div>


                <div class="form-actions">

                    <a href="index.php" class="btn">
                        Cancel
                    </a>

                    <button type="submit" class="btn-primary">
                        Create Application
                    </button>

                </div>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
