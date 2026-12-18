
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php");
    exit;
}

// Fetch candidate
$stmt = $db->prepare("SELECT * FROM candidates WHERE id = ?");
$stmt->execute([$id]);
$candidate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$candidate) {
    header("Location: index.php");
    exit;
}

// CSRF token
if (empty($_SESSION['candidate_edit_csrf'])) {
    $_SESSION['candidate_edit_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $experience = trim($_POST['experience'] ?? '');

    $newResumePath = null;

    // CSRF validation
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['candidate_edit_csrf'], $_POST['csrf_token'])
    ) {
        $errors[] = "Invalid request. Please refresh and try again.";
    }

    // Field validation
    if ($name === '') {
        $errors[] = "Candidate name is required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = "Please enter a valid phone number.";
    }

    // Check duplicate email
    if (empty($errors)) {
        $check = $db->prepare(
            "SELECT id FROM candidates WHERE email = ? AND id != ?"
        );
        $check->execute([$email, $id]);

        if ($check->fetch()) {
            $errors[] = "This email address is already registered.";
        }
    }

    // Resume upload validation
    if (
        isset($_FILES['resume']) &&
        $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['resume'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Resume upload failed. Please try again.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = "Resume must not exceed 5 MB.";
        } else {

            $extension = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            $allowedMimeTypes = [
                'pdf' => ['application/pdf'],
                'doc' => ['application/msword'],
                'docx' => [
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/zip'
                ]
            ];

            if (!array_key_exists($extension, $allowedMimeTypes)) {
                $errors[] = "Only PDF, DOC, and DOCX files are allowed.";
            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                if (!in_array($mimeType, $allowedMimeTypes[$extension], true)) {
                    $errors[] = "The uploaded file does not match its file extension.";
                }
            }
        }
    }

    // Save new resume and update candidate
    if (empty($errors)) {

        $uploadDirectory = __DIR__ . '/../uploads/resumes/';

        if (
            isset($_FILES['resume']) &&
            $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if (!is_dir($uploadDirectory)) {
                $errors[] = "Resume upload folder is missing.";
            } else {

                $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
                $destination = $uploadDirectory . $fileName;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $newResumePath = 'uploads/resumes/' . $fileName;
                } else {
                    $errors[] = "Unable to save the new resume.";
                }
            }
        }

        if (empty($errors)) {

            $oldResumePath = $candidate['resume_path'];

            $resumePathToSave = $newResumePath !== null
                ? $newResumePath
                : $oldResumePath;

            try {

                $update = $db->prepare("
                    UPDATE candidates
                    SET name = ?,
                        email = ?,
                        phone = ?,
                        qualification = ?,
                        experience = ?,
                        resume_path = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $name,
                    $email,
                    $phone,
                    $qualification,
                    $experience,
                    $resumePathToSave,
                    $id
                ]);

                // Delete old resume only after successful database update
                if ($newResumePath !== null && !empty($oldResumePath)) {

                    $oldFileName = basename($oldResumePath);
                    $oldExtension = strtolower(
                        pathinfo($oldFileName, PATHINFO_EXTENSION)
                    );

                    $oldFileIsSafe =
                        strpos($oldResumePath, 'uploads/resumes/') === 0 &&
                        $oldFileName !== '' &&
                        in_array($oldExtension, ['pdf', 'doc', 'docx'], true) &&
                        $oldFileName === $oldResumePath
                            ? false
                            : (
                                strpos($oldResumePath, 'uploads/resumes/') === 0 &&
                                !str_contains($oldFileName, '/') &&
                                !str_contains($oldFileName, '\\') &&
                                in_array($oldExtension, ['pdf', 'doc', 'docx'], true)
                            );

                    if ($oldFileIsSafe) {
                        $oldFileAbsolutePath = $uploadDirectory . $oldFileName;

                        if (is_file($oldFileAbsolutePath)) {
                            unlink($oldFileAbsolutePath);
                        }
                    }
                }

                unset($_SESSION['candidate_edit_csrf']);

                header("Location: view.php?id=" . $id . "&success=updated");
                exit;

            } catch (Throwable $e) {

                error_log($e->getMessage());

                // Remove newly uploaded file if database update fails
                if ($newResumePath !== null) {
                    $newFileAbsolutePath = __DIR__ . '/../' . $newResumePath;

                    if (is_file($newFileAbsolutePath)) {
                        unlink($newFileAbsolutePath);
                    }
                }

                $errors[] = "Unable to update candidate details. Please try again.";
            }
        }
    }

    // Preserve submitted values
    $candidate['name'] = $name;
    $candidate['email'] = $email;
    $candidate['phone'] = $phone;
    $candidate['qualification'] = $qualification;
    $candidate['experience'] = $experience;
}

function editEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Candidate | RecruitTrack</title>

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
            cursor: pointer;
            border: 1px solid transparent;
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
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            font-size: 13px;
            color: #c5d0c9;
            font-weight: 600;
        }

        input {
            width: 100%;
            background: #101714;
            border: 1px solid #34443a;
            border-radius: 8px;
            padding: 13px;
            color: #f1f5f3;
            font-size: 13px;
            outline: none;
        }

        input:focus {
            border-color: #16a36a;
        }

        .resume-note {
            background: #101714;
            border: 1px solid #34443a;
            border-radius: 8px;
            padding: 13px;
            color: #aab8af;
            font-size: 13px;
            line-height: 1.7;
        }

        .resume-note a {
            color: #4ade9a;
            text-decoration: none;
            font-weight: 600;
        }

        .resume-note a:hover {
            text-decoration: underline;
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

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full-width {
                grid-column: auto;
            }

            .form-card {
                padding: 20px;
            }

            .header {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Edit Candidate</h1>
            <p>Update candidate information.</p>
        </div>

        <a href="view.php?id=<?= (int)$id ?>" class="btn btn-back">
            ← Back to Profile
        </a>
    </div>

    <div class="form-card">

        <div class="form-heading">
            <h2>Candidate Information</h2>
            <p>Make changes to the candidate's details below.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= editEscape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form
            method="POST"
            action="edit.php?id=<?= (int)$id ?>"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= editEscape($_SESSION['candidate_edit_csrf']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= editEscape($candidate['name']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= editEscape($candidate['email']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= editEscape($candidate['phone']) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="qualification">Qualification</label>
                    <input
                        type="text"
                        id="qualification"
                        name="qualification"
                        value="<?= editEscape($candidate['qualification']) ?>"
                    >
                </div>

                <div class="form-group full-width">
                    <label for="experience">Experience</label>
                    <input
                        type="text"
                        id="experience"
                        name="experience"
                        value="<?= editEscape($candidate['experience']) ?>"
                        placeholder="Example: Fresher, 1 year, 2 years"
                    >
                </div>

                <div class="form-group full-width">
                    <label>Current Resume</label>

                    <div class="resume-note">
                        <?php if (!empty($candidate['resume_path'])): ?>
                            Resume uploaded.
                            <a href="resume.php?id=<?= (int)$id ?>" target="_blank">
                                View Current Resume
                            </a>
                        <?php else: ?>
                            No resume uploaded yet.
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="resume">Replace Resume (Optional)</label>

                    <input
                        type="file"
                        id="resume"
                        name="resume"
                        accept=".pdf,.doc,.docx"
                    >

                    <p class="help-text">
                        Select a new file only if you want to replace the current resume.
                        Allowed formats: PDF, DOC, DOCX. Maximum size: 5 MB.
                    </p>
                </div>

            </div>

            <div class="form-actions">

                <a href="view.php?id=<?= (int)$id ?>" class="btn btn-back">
                    Cancel
                </a>

                <button type="submit" class="btn-primary">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>
