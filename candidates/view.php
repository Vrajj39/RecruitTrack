
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

// Database connection
$database = new Database();
$db = $database->connect();

// Get candidate ID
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

function profileEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Candidate Profile | RecruitTrack</title>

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
            transition: 0.2s;
        }

        .btn-back {
            background: #1b2420;
            color: #dce9e2;
            border: 1px solid #34483d;
        }

        .btn-back:hover {
            background: #26372e;
            border-color: #3e9b68;
        }

        .profile-card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 13px;
            overflow: hidden;
        }

        .profile-top {
            padding: 30px;
            border-bottom: 1px solid #29352e;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .avatar {
            width: 65px;
            height: 65px;
            border-radius: 14px;
            background: rgba(22, 163, 106, 0.15);
            color: #39d995;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            font-weight: bold;
        }

        .profile-top h2 {
            font-size: 22px;
            margin-bottom: 7px;
        }

        .profile-top p {
            color: #8e9b95;
            font-size: 13px;
        }

        .section {
            padding: 25px 30px;
        }

        .section h3 {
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
            color: #84938a;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .detail-item p {
            color: #e4ece7;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .qualification {
            display: inline-block;
            background: rgba(22, 163, 106, 0.12);
            color: #51d99b;
            border: 1px solid rgba(22, 163, 106, 0.25);
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .profile-footer {
            padding: 20px 30px;
            border-top: 1px solid #29352e;
            color: #84938a;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            .details-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .profile-top {
                padding: 22px;
            }

            .section {
                padding: 22px;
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
            <h1>Candidate Profile</h1>
            <p>Complete information about this candidate.</p>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">

    <a href="index.php" class="btn btn-back">
        ← Back to Candidates
    </a>

    <a href="edit.php?id=<?= (int)$candidate['id'] ?>"
       class="btn btn-back">
        ✎ Edit Candidate
    </a>

</div>
    </div>

    <div class="profile-card">

        <div class="profile-top">

            <div class="avatar">
                <?= strtoupper(substr($candidate['name'], 0, 1)) ?>
            </div>

            <div>
                <h2><?= profileEscape($candidate['name']) ?></h2>
                <p><?= profileEscape($candidate['email']) ?></p>
            </div>

        </div>

        <div class="section">

            <h3>Personal & Professional Details</h3>

            <div class="details-grid">

                <div class="detail-item">
                    <label>Full Name</label>
                    <p><?= profileEscape($candidate['name']) ?></p>
                </div>

                <div class="detail-item">
                    <label>Email Address</label>
                    <p><?= profileEscape($candidate['email']) ?></p>
                </div>

                <div class="detail-item">
                    <label>Phone Number</label>
                    <p><?= profileEscape($candidate['phone'] ?: 'Not provided') ?></p>
                </div>

                <div class="detail-item">
                    <label>Qualification</label>
                    <p>
                        <span class="qualification">
                            <?= profileEscape($candidate['qualification'] ?: 'Not specified') ?>
                        </span>
                    </p>
                </div>

                <div class="detail-item">
                    <label>Experience</label>
                    <p><?= profileEscape($candidate['experience'] ?: 'Not specified') ?></p>
                </div>

                <div class="detail-item">
                    <label>Resume</label>
                    <p>
                        <?php if (!empty($candidate['resume_path'])): ?>

    <a href="resume.php?id=<?= (int)$candidate['id'] ?>"
       class="btn btn-back"
       target="_blank">
        View / Download Resume
    </a>

<?php else: ?>

    <span>No resume uploaded</span>

<?php endif; ?>
                    </p>
                </div>

                <div class="detail-item">
                    <label>Registration Date</label>
                    <p>
                        <?= !empty($candidate['created_at'])
                            ? date('d M Y', strtotime($candidate['created_at']))
                            : 'Not available' ?>
                    </p>
                </div>

                <div class="detail-item">
                    <label>Candidate ID</label>
                    <p>#<?= (int)$candidate['id'] ?></p>
                </div>

            </div>

        </div>

        <div class="profile-footer">
            RecruitTrack Candidate Management System
        </div>

    </div>

</div>

</body>
</html>
