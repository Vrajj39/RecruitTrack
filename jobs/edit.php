
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

$database = new Database();
$db = $database->connect();

$errors = [];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM jobs WHERE id = :id");
$stmt->execute([':id' => $id]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    header('Location: index.php');
    exit;
}

$title = $job['title'];
$department = $job['department'];
$location = $job['location'];
$employment_type = $job['employment_type'];
$salary_range = $job['salary_range'] ?? '';
$description = $job['description'];
$requirements = $job['requirements'] ?? '';

if (empty($_SESSION['recruittrack_edit_csrf'])) {
    $_SESSION['recruittrack_edit_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['recruittrack_edit_csrf'], $csrfToken)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    }

    $title = trim($_POST['title'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $employment_type = trim($_POST['employment_type'] ?? '');
    $salary_range = trim($_POST['salary_range'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');

    if ($title === '') {
        $errors[] = 'Job title is required.';
    }

    if ($department === '') {
        $errors[] = 'Department is required.';
    }

    if ($location === '') {
        $errors[] = 'Location is required.';
    }

    $allowedTypes = ['Full-time', 'Part-time', 'Internship', 'Contract', 'Remote'];

    if (!in_array($employment_type, $allowedTypes, true)) {
        $errors[] = 'Please select a valid employment type.';
    }

    if ($description === '') {
        $errors[] = 'Job description is required.';
    }

    if (empty($errors)) {
        try {
            $sql = "UPDATE jobs SET
                    title = :title,
                    department = :department,
                    location = :location,
                    employment_type = :employment_type,
                    salary_range = :salary_range,
                    description = :description,
                    requirements = :requirements,
                    updated_at = NOW()
                    WHERE id = :id";

            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':title' => $title,
                ':department' => $department,
                ':location' => $location,
                ':employment_type' => $employment_type,
                ':salary_range' => $salary_range !== '' ? $salary_range : null,
                ':description' => $description,
                ':requirements' => $requirements !== '' ? $requirements : null,
                ':id' => $id
            ]);

            $_SESSION['recruittrack_edit_csrf'] = bin2hex(random_bytes(32));

            header('Location: index.php?success=updated');
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Unable to update job. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Job | RecruitTrack</title>
    <link rel="stylesheet" href="../assets/css/jobs.css">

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

        .job-form-container {
            max-width: 850px;
            margin: 30px auto;
            padding: 30px;
            background: #191f1b;
            border: 1px solid #2b342e;
            border-radius: 14px;
        }

        .job-form-container h1 {
            color: #f3f5f3;
            margin-bottom: 8px;
        }

        .form-subtitle {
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
        .form-group select,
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
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #38b879;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .btn-save, .btn-cancel {
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            border: none;
            cursor: pointer;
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

        .required {
            color: #64d69a;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .job-form-container {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="job-form-container">

    <h1>Edit Job</h1>
    <p class="form-subtitle">Update the details of this job opening.</p>

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <?php foreach ($errors as $error): ?>
                <p><?= escape($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= escape($_SESSION['recruittrack_edit_csrf']) ?>">

        <div class="form-group">
            <label>Job Title <span class="required">*</span></label>
            <input type="text" name="title"
                   value="<?= escape($title) ?>" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Department <span class="required">*</span></label>
                <input type="text" name="department"
                       value="<?= escape($department) ?>" required>
            </div>

            <div class="form-group">
                <label>Location <span class="required">*</span></label>
                <input type="text" name="location"
                       value="<?= escape($location) ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Employment Type <span class="required">*</span></label>
                <select name="employment_type" required>
                    <option value="">Select employment type</option>

                    <?php
                    $types = ['Full-time', 'Part-time', 'Internship', 'Contract', 'Remote'];
                    foreach ($types as $type):
                    ?>
                        <option value="<?= escape($type) ?>"
                            <?= $employment_type === $type ? 'selected' : '' ?>>
                            <?= escape($type) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Salary Range</label>
                <input type="text" name="salary_range"
                       value="<?= escape($salary_range) ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Job Description <span class="required">*</span></label>
            <textarea name="description" required><?= escape($description) ?></textarea>
        </div>

        <div class="form-group">
            <label>Requirements</label>
            <textarea name="requirements"><?= escape($requirements) ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-save">Save Changes</button>
            <a href="index.php" class="btn-cancel">Cancel</a>
        </div>

    </form>

</div>

</body>
</html>
