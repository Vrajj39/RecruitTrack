
<?php

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

function profileEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch logged-in admin details
$adminId = (int)$_SESSION['admin_id'];

$stmt = $db->prepare("
    SELECT id, name, email, created_at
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

// Keep session information updated
$_SESSION['admin_name'] = $admin['name'];
$_SESSION['admin_email'] = $admin['email'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | RecruitTrack</title>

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
            max-width: 1000px;
            margin: auto;
            padding: 35px 0;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 27px;
            margin-bottom: 7px;
        }

        .header p {
            color: #8e9b95;
            font-size: 14px;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 8px;
            border: 1px solid #34483d;
            background: #1b2420;
            color: #dce9e2;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .btn:hover {
            background: #26372e;
            border-color: #16a36a;
        }

        .profile-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 13px;
            overflow: hidden;
        }

        .profile-header {
            padding: 28px;
            display: flex;
            align-items: center;
            gap: 20px;
            border-bottom: 1px solid #29352e;
        }

        .profile-avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #1b3829;
            border: 1px solid #28784d;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #4ade9a;
            font-size: 28px;
            font-weight: bold;
        }

        .profile-header h2 {
            font-size: 21px;
            margin-bottom: 6px;
        }

        .profile-header p {
            color: #8e9b95;
            font-size: 13px;
        }

        .profile-body {
            padding: 28px;
        }

        .section-title {
            font-size: 16px;
            margin-bottom: 22px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .detail-item label {
            display: block;
            color: #8e9b95;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .detail-item p {
            color: #e2ebe5;
            font-size: 14px;
            word-break: break-word;
        }

        .profile-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #29352e;
        }

        .edit-btn {
            background: #16a36a;
            border-color: #16a36a;
            color: white;
        }

        .edit-btn:hover {
            background: #128556;
        }

        @media (max-width: 600px) {

            .details-grid {
                grid-template-columns: 1fr;
            }

            .profile-header,
            .profile-body {
                padding: 22px;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <div>
            <h1>My Profile</h1>
            <p>View your RecruitTrack administrator account details.</p>
        </div>

        <a href="dashboard.php" class="btn">
            ← Back to Dashboard
        </a>

    </div>


    <div class="profile-card">

        <div class="profile-header">

            <div class="profile-avatar">
                <?= strtoupper(substr($admin['name'], 0, 1)) ?>
            </div>

            <div>
                <h2><?= profileEscape($admin['name']) ?></h2>
                <p>RecruitTrack Administrator</p>
            </div>

        </div>


        <div class="profile-body">

            <h3 class="section-title">Account Information</h3>

            <div class="details-grid">

                <div class="detail-item">
                    <label>Administrator ID</label>
                    <p>#<?= (int)$admin['id'] ?></p>
                </div>

                <div class="detail-item">
                    <label>Full Name</label>
                    <p><?= profileEscape($admin['name']) ?></p>
                </div>

                <div class="detail-item">
                    <label>Email Address</label>
                    <p><?= profileEscape($admin['email']) ?></p>
                </div>

                <div class="detail-item">
                    <label>Account Created</label>
                    <p>
                        <?= profileEscape(
                            date('d M Y', strtotime($admin['created_at']))
                        ) ?>
                    </p>
                </div>

            </div>


            <div class="profile-actions">

                <a href="edit_profile.php" class="btn edit-btn">
                    Edit Profile
                </a>

                <a href="change_password.php" class="btn">
                    Change Password
                </a>

            </div>

        </div>

    </div>

</div>

</body>
</html>
