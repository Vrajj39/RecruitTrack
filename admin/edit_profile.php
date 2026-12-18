
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

function editProfileEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$adminId = (int)$_SESSION['admin_id'];

$stmt = $db->prepare("
    SELECT id, name, email
    FROM admins
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$adminId]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$name = $admin['name'];
$email = $admin['email'];

$errors = [];
$successMessage = '';

// CSRF token
if (empty($_SESSION['edit_profile_csrf'])) {
    $_SESSION['edit_profile_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['edit_profile_csrf'], $csrfToken)
    ) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    if ($name === '') {
        $errors[] = 'Full name is required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors[] = 'Name must be between 2 and 100 characters.';
    }

    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Email address is too long.';
    }

    if (empty($errors)) {

        // Check duplicate email
        $checkStmt = $db->prepare("
            SELECT id
            FROM admins
            WHERE email = ? AND id != ?
            LIMIT 1
        ");

        $checkStmt->execute([$email, $adminId]);

        if ($checkStmt->fetch()) {
            $errors[] = 'This email address is already registered.';
        }
    }

    if (empty($errors)) {

        try {

            $updateStmt = $db->prepare("
                UPDATE admins
                SET name = ?, email = ?
                WHERE id = ?
            ");

            $updateStmt->execute([
                $name,
                $email,
                $adminId
            ]);

            // Update session immediately
            $_SESSION['admin_name'] = $name;
            $_SESSION['admin_email'] = $email;

            header('Location: profile.php?success=updated');
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = 'Unable to update profile. Please try again.';

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | RecruitTrack</title>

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
            max-width: 750px;
            margin: auto;
            padding: 35px 0;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 7px;
        }

        .header p {
            color: #8e9b95;
            font-size: 14px;
        }

        .form-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            padding: 28px;
        }

        .form-card h2 {
            font-size: 18px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            color: #cbd5cf;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            padding: 13px;
            background: #101714;
            border: 1px solid #34443a;
            border-radius: 8px;
            color: #f1f5f3;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #16a36a;
        }

        .alert-error {
            background: rgba(239, 68, 68, .12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, .3);
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-error ul {
            padding-left: 20px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .btn {
            padding: 12px 18px;
            border-radius: 8px;
            border: 1px solid #34483d;
            background: #1b2420;
            color: #dce9e2;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .save-btn {
            background: #16a36a;
            border-color: #16a36a;
            color: white;
        }

        .save-btn:hover {
            background: #128556;
        }

        .btn:hover {
            border-color: #16a36a;
        }

        @media(max-width: 500px) {
            .form-card {
                padding: 20px;
            }
        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">
        <h1>Edit Profile</h1>
        <p>Update your administrator account information.</p>
    </div>

    <div class="form-card">

        <h2>Personal Information</h2>

        <?php if (!empty($errors)): ?>

            <div class="alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= editProfileEscape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php endif; ?>

        <form method="POST" action="edit_profile.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= editProfileEscape($_SESSION['edit_profile_csrf']) ?>"
            >

            <div class="form-group">

                <label for="name">Full Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= editProfileEscape($name) ?>"
                    maxlength="100"
                    required
                >

            </div>

            <div class="form-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= editProfileEscape($email) ?>"
                    maxlength="150"
                    required
                >

            </div>

            <div class="form-actions">

                <button type="submit" class="btn save-btn">
                    Save Changes
                </button>

                <a href="profile.php" class="btn">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
