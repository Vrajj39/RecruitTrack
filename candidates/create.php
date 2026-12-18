<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

$database = new Database();
$db = $database->connect();

$errors = [];

$name = '';
$email = '';
$phone = '';
$qualification = '';
$experience = '';

$uploadedResume = null;

$uploadDirectory = __DIR__ . '/../uploads/resumes/';
$allowedExtensions = ['pdf', 'doc', 'docx'];

$allowedMimeTypes = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip'
    ]
];

if (empty($_SESSION['candidate_create_csrf'])) {
    $_SESSION['candidate_create_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['candidate_create_csrf'], $token)
    ) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $experience = trim($_POST['experience'] ?? '');

    if ($name === '') {
        $errors[] = 'Candidate name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone === '') {
        $errors[] = 'Phone number is required.';
    }

    if ($qualification === '') {
        $errors[] = 'Qualification is required.';
    }

    if ($experience === '') {
        $errors[] = 'Experience is required. Enter Fresher if applicable.';
    }

    // Validate uploaded resume

    if (isset($_FILES['resume']) && $_FILES['resume']['error'] !== UPLOAD_ERR_NO_FILE) {

        $file = $_FILES['resume'];

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Resume upload failed. Please try again.';

        } elseif (!is_uploaded_file($file['tmp_name'])) {

            $errors[] = 'Invalid uploaded file.';

        } elseif ($file['size'] > 5 * 1024 * 1024) {

            $errors[] = 'Resume size must not exceed 5 MB.';

        } else {

            $extension = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            if (!in_array($extension, $allowedExtensions, true)) {

                $errors[] = 'Only PDF, DOC and DOCX files are allowed.';

            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                if (!in_array($mimeType, $allowedMimeTypes[$extension], true)) {
                    $errors[] = 'The uploaded file does not match its extension.';
                } else {
                    $uploadedResume = [
                        'tmp_name' => $file['tmp_name'],
                        'extension' => $extension
                    ];
                }
            }
        }
    }

    // Save candidate and resume

    if (empty($errors)) {

        $newFilePath = null;
        $relativeResumePath = null;

        try {

            if ($uploadedResume !== null) {

                if (!is_dir($uploadDirectory)) {
                    throw new RuntimeException('Resume upload folder does not exist.');
                }

                $fileName = bin2hex(random_bytes(16))
                    . '.' . $uploadedResume['extension'];

                $newFilePath = $uploadDirectory . $fileName;

                if (!move_uploaded_file(
                    $uploadedResume['tmp_name'],
                    $newFilePath
                )) {
                    throw new RuntimeException('Unable to save resume file.');
                }

                $relativeResumePath = 'uploads/resumes/' . $fileName;
            }

            $sql = "INSERT INTO candidates
                    (name, email, phone, qualification, experience,
                     resume_path, created_at)
                    VALUES
                    (:name, :email, :phone, :qualification, :experience,
                     :resume_path, NOW())";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':qualification' => $qualification,
                ':experience' => $experience,
                ':resume_path' => $relativeResumePath
            ]);

            $_SESSION['candidate_create_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=created');
            exit;

        } catch (Throwable $e) {

            if ($newFilePath !== null && file_exists($newFilePath)) {
                unlink($newFilePath);
            }

            error_log($e->getMessage());

            if ($e instanceof PDOException && $e->getCode() === '23000') {
                $errors[] = 'A candidate with this email may already exist.';
            } else {
                $errors[] = 'Unable to add candidate. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Candidate | RecruitTrack</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            min-height: 100%;
            background: #101311;
            color: #f3f5f3;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            padding: 30px 20px;
        }

        .candidate-form-container {
            max-width: 850px;
            margin: 30px auto;
            padding: 30px;
            background: #191f1b;
            border: 1px solid #2b342e;
            border-radius: 14px;
        }

        /* BACK TO DASHBOARD */

        .back-dashboard {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 25px;
            padding: 10px 15px;
            background: #202822;
            border: 1px solid #354039;
            border-radius: 8px;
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

        h1 {
            margin-bottom: 8px;
        }

        .subtitle {
            color: #929c95;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #e5ebe6;
            margin-bottom: 9px;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            background: #101311;
            border: 1px solid #354039;
            border-radius: 8px;
            color: #f3f5f3;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #38b879;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .required {
            color: #64d69a;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .btn-save,
        .btn-cancel {
            padding: 12px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .btn-save {
            background: #38b879;
            color: #101311;
        }

        .btn-save:hover {
            background: #64d69a;
        }

        .btn-cancel {
            background: #2b342e;
            color: #f3f5f3;
        }

        .error-list {
            background: #351d20;
            color: #ffaaaa;
            border: 1px solid #71383e;
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .upload-help {
            color: #929c95;
            font-size: 12px;
            margin-top: 9px;
            line-height: 1.6;
        }

        .form-group input[type="file"] {
            padding: 11px;
        }

        @media (max-width: 600px) {

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .candidate-form-container {
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn-save,
            .btn-cancel {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="candidate-form-container">

    <!-- BACK TO DASHBOARD -->

    <a href="../admin/dashboard.php" class="back-dashboard">
        <span>←</span>
        Back to Dashboard
    </a>

    <h1>Add New Candidate</h1>

    <p class="subtitle">
        Enter candidate information to add them to RecruitTrack.
    </p>

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <?php foreach ($errors as $error): ?>
                <p><?= escape($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape($_SESSION['candidate_create_csrf']) ?>"
        >

        <div class="form-group">
            <label>Candidate Name <span class="required">*</span></label>
            <input
                type="text"
                name="name"
                placeholder="Enter full name"
                value="<?= escape($name) ?>"
                required
            >
        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Email Address <span class="required">*</span></label>
                <input
                    type="email"
                    name="email"
                    placeholder="example@email.com"
                    value="<?= escape($email) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Phone Number <span class="required">*</span></label>
                <input
                    type="tel"
                    name="phone"
                    placeholder="Enter phone number"
                    value="<?= escape($phone) ?>"
                    required
                >
            </div>

        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Qualification <span class="required">*</span></label>
                <input
                    type="text"
                    name="qualification"
                    placeholder="e.g. Diploma in Information Technology"
                    value="<?= escape($qualification) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Experience <span class="required">*</span></label>
                <input
                    type="text"
                    name="experience"
                    placeholder="e.g. Fresher or 1 year"
                    value="<?= escape($experience) ?>"
                    required
                >
            </div>

        </div>

        <!-- RESUME UPLOAD -->

        <div class="form-group">
            <label for="resume">Upload Resume (Optional)</label>

            <input
                type="file"
                id="resume"
                name="resume"
                accept=".pdf,.doc,.docx"
            >

            <p class="upload-help">
                Accepted formats: PDF, DOC, DOCX.
                Maximum file size: 5 MB.
            </p>
        </div>

        <div class="form-actions">

            <button type="submit" class="btn-save">
                Add Candidate
            </button>

            <a href="index.php" class="btn-cancel">
                Cancel
            </a>

        </div>

    </form>

</div>

</body>
</html>
