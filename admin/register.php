
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

$error = '';
$success = '';

$count = $db->query("SELECT COUNT(*) FROM admins")->fetchColumn();

if ((int)$count > 0) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            $error = "Please fill in all required fields.";
        } elseif (strlen($name) > 100) {
            $error = "Name must not exceed 100 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 8) {
            $error = "Password must contain at least 8 characters.";
        } elseif (strlen($password) > 72) {
            $error = "Password is too long.";
        } elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";
        } else {

            try {
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $sql = "INSERT INTO admins (name, email, password)
                        VALUES (:name, :email, :password)";

                $stmt = $db->prepare($sql);

                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashedPassword
                ]);

                $success = "Admin registered successfully! You can now login.";

            } catch (PDOException $e) {
                error_log($e->getMessage());

                $error = "Registration failed. Please try again.";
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

    <title>Admin Registration | RecruitTrack</title>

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
            <h2>Create Administrator</h2>
            <p>Set up your recruitment management account.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert error">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success">
                <?= escape($success) ?>
                <a href="login.php">Go to Login</a>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(generateCsrfToken()) ?>">

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name"
                       placeholder="Enter your name"
                       maxlength="100" required>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       placeholder="admin@example.com"
                       maxlength="150" required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password"
                       placeholder="Minimum 8 characters"
                       minlength="8" maxlength="72" required>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password"
                       placeholder="Confirm your password"
                       minlength="8" maxlength="72" required>
            </div>

            <button type="submit" class="auth-button">
                Create Account
            </button>

        </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
