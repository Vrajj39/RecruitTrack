
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

function changePasswordEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$adminId = (int)$_SESSION['admin_id'];

$stmt = $db->prepare("
    SELECT id, password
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

$errors = [];
$successMessage = '';

// CSRF token
if (empty($_SESSION['change_password_csrf'])) {
    $_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['change_password_csrf'], $csrfToken)
    ) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    if (!is_string($currentPassword) || $currentPassword === '') {
        $errors[] = 'Current password is required.';
    } elseif (!password_verify($currentPassword, $admin['password'])) {
        $errors[] = 'Current password is incorrect.';
    }

    if (!is_string($newPassword) || strlen($newPassword) < 8) {
        $errors[] = 'New password must contain at least 8 characters.';
    }

    if (is_string($newPassword) && strlen($newPassword) > 4096) {
        $errors[] = 'New password is too long.';
    }

    if (
        !is_string($confirmPassword) ||
        $confirmPassword !== $newPassword
    ) {
        $errors[] = 'New password and confirmation do not match.';
    }

    if (
        empty($errors) &&
        password_verify($newPassword, $admin['password'])
    ) {
        $errors[] = 'New password must be different from your current password.';
    }

    if (empty($errors)) {

        try {

            $hashedPassword = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $updateStmt = $db->prepare("
                UPDATE admins
                SET password = ?
                WHERE id = ?
            ");

            $updateStmt->execute([
                $hashedPassword,
                $adminId
            ]);

            // Rotate CSRF token after successful update
            $_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));

            $successMessage = 'Your password has been changed successfully.';

            // Clear password fields
            $currentPassword = '';
            $newPassword = '';
            $confirmPassword = '';

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $errors[] = 'Unable to change password. Please try again.';

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password | RecruitTrack</title>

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

        .help-text {
            color: #8e9b95;
            font-size: 12px;
            margin-top: 8px;
        }

        .alert-error,
        .alert-success {
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-error {
            background: rgba(239, 68, 68, .12);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, .3);
        }

        .alert-success {
            background: rgba(22, 163, 106, .12);
            color: #4ade9a;
            border: 1px solid rgba(22, 163, 106, .3);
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
        <h1>Change Password</h1>
        <p>Keep your RecruitTrack administrator account secure.</p>
    </div>

    <div class="form-card">

        <h2>Update Your Password</h2>

        <?php if (!empty($successMessage)): ?>

            <div class="alert-success">
                <?= changePasswordEscape($successMessage) ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($errors)): ?>

            <div class="alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= changePasswordEscape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php endif; ?>

        <form method="POST" action="change_password.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= changePasswordEscape($_SESSION['change_password_csrf']) ?>"
            >

            <div class="form-group">

                <label for="current_password">Current Password</label>

                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <div class="form-group">

                <label for="new_password">New Password</label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    minlength="8"
                    maxlength="4096"
                    autocomplete="new-password"
                    required
                >

                <p class="help-text">
                    Password must contain at least 8 characters.
                </p>

            </div>

            <div class="form-group">

                <label for="confirm_password">Confirm New Password</label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    maxlength="4096"
                    autocomplete="new-password"
                    required
                >

            </div>

            <div class="form-actions">

                <button type="submit" class="btn save-btn">
                    Update Password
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
