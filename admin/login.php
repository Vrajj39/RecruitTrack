
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

requireGuest();

$database = new Database();
$db = $database->connect();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = "Please enter your email and password.";
        } elseif (strlen($email) > 150 || strlen($password) > 72) {
            $error = "Invalid email or password.";
        } else {

            $sql = "SELECT id, name, email, password
                    FROM admins
                    WHERE email = :email
                    LIMIT 1";

            $stmt = $db->prepare($sql);
            $stmt->execute([':email' => $email]);

            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {

                session_regenerate_id(true);

                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];

                unset($_SESSION['csrf_token']);

                redirect('dashboard.php');

            } else {
                $error = "Invalid email or password.";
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

    <title>Admin Login | RecruitTrack</title>

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <div class="brand">
            <div class="brand-icon">R</div>
            <h1>RecruitTrack</h1>
        </div>

        <div class="auth-heading">
            <h2>Welcome Back</h2>
            <p>Sign in to manage your recruitment activities.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert error">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(generateCsrfToken()) ?>">

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       placeholder="Enter your email"
                       maxlength="150" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Enter your password"
                       maxlength="72" required>
            </div>

            <button type="submit" class="auth-button">
                Sign In
            </button>

        </form>

        <div class="auth-footer">
            <p>Recruitment Management System</p>
        </div>

    </div>

</div>

</body>
</html>
