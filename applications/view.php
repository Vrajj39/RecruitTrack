
<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireLogin();

$database = new Database();
$db = $database->connect();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php?error=invalid");
    exit;
}

$sql = "
    SELECT
        applications.id AS application_id,
        applications.status,
        applications.applied_at,

        candidates.id AS candidate_id,
        candidates.name AS candidate_name,
        candidates.email,
        candidates.phone,
        candidates.qualification,
        candidates.experience,
        candidates.resume_path,

        jobs.title AS job_title,
        jobs.department,
        jobs.location,
        jobs.employment_type,
        jobs.salary_range,
        jobs.description,
        jobs.requirements

    FROM applications

    INNER JOIN candidates
        ON applications.candidate_id = candidates.id

    INNER JOIN jobs
        ON applications.job_id = jobs.id

    WHERE applications.id = :id
    LIMIT 1
";

$stmt = $db->prepare($sql);
$stmt->execute([':id' => $id]);

$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    header("Location: index.php?error=not_found");
    exit;
}

function viewEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$statusClass = strtolower(
    str_replace(' ', '-', $application['status'])
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Application Details | RecruitTrack</title>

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
        }

        .container {
            width: 94%;
            max-width: 1100px;
            margin: auto;
            padding: 35px 0;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        h1 {
            font-size: 27px;
            margin-bottom: 7px;
        }

        .subtitle {
            color: #8e9b95;
            font-size: 13px;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border: 1px solid #34483d;
            border-radius: 8px;
            background: #1b2420;
            color: #dce9e2;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        .btn:hover {
            border-color: #16a36a;
        }

        .card {
            background: #171e1b;
            border: 1px solid #29352e;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .card h2 {
            font-size: 17px;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #29352e;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .detail-label {
            color: #8e9b95;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .detail-value {
            color: #e5eee9;
            font-size: 14px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: rgba(234, 179, 8, .12);
            color: #eab308;
        }

        .status-under-review {
            background: rgba(59, 130, 246, .12);
            color: #60a5fa;
        }

        .status-shortlisted {
            background: rgba(22, 163, 106, .13);
            color: #4ade9a;
        }

        .status-rejected {
            background: rgba(239, 68, 68, .12);
            color: #f87171;
        }

        .status-hired {
            background: rgba(139, 92, 246, .13);
            color: #a78bfa;
        }

        .resume-link {
            color: #4ade9a;
            text-decoration: none;
            font-weight: 600;
        }

        .resume-link:hover {
            text-decoration: underline;
        }

        .description {
            color: #c3cec8;
            font-size: 13px;
            line-height: 1.8;
            white-space: pre-line;
        }

        .empty-value {
            color: #69766f;
        }

        @media (max-width: 600px) {
            .details-grid {
                grid-template-columns: 1fr;
            }

            .container {
                width: 92%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Application Details</h1>
            <p class="subtitle">
                Application #<?= (int)$application['application_id'] ?>
            </p>
        </div>

        <a href="index.php" class="btn">
            ← Back to Applications
        </a>
    </div>

    <!-- Application Information -->
    <div class="card">

        <h2>Application Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Application ID</div>
                <div class="detail-value">
                    #<?= (int)$application['application_id'] ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Applied Date</div>
                <div class="detail-value">
                    <?= viewEscape($application['applied_at']
                        ? date('d M Y, h:i A', strtotime($application['applied_at']))
                        : 'N/A') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Current Status</div>
                <div class="detail-value">
                    <span class="status status-<?= viewEscape($statusClass) ?>">
                        <?= viewEscape($application['status']) ?>
                    </span>
                </div>
            </div>

        </div>

    </div>

    <!-- Candidate Information -->
    <div class="card">

        <h2>Candidate Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Full Name</div>
                <div class="detail-value">
                    <?= viewEscape($application['candidate_name']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Email Address</div>
                <div class="detail-value">
                    <?= viewEscape($application['email']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Phone Number</div>
                <div class="detail-value">
                    <?= viewEscape($application['phone'] ?: 'Not provided') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Qualification</div>
                <div class="detail-value">
                    <?= viewEscape($application['qualification'] ?: 'Not provided') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Experience</div>
                <div class="detail-value">
                    <?= viewEscape($application['experience'] ?: 'Not provided') ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Resume</div>
                <div class="detail-value">

                    <?php if (!empty($application['resume_path'])): ?>

                        <a
                            href="../candidates/resume.php?id=<?= (int)$application['candidate_id'] ?>"
                            target="_blank"
                            class="resume-link"
                        >
                            View / Download Resume
                        </a>

                    <?php else: ?>

                        <span class="empty-value">No resume uploaded</span>

                    <?php endif; ?>

                </div>
            </div>

        </div>

    </div>

    <!-- Job Information -->
    <div class="card">

        <h2>Job Information</h2>

        <div class="details-grid">

            <div>
                <div class="detail-label">Job Title</div>
                <div class="detail-value">
                    <?= viewEscape($application['job_title']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Department</div>
                <div class="detail-value">
                    <?= viewEscape($application['department']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Location</div>
                <div class="detail-value">
                    <?= viewEscape($application['location']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Employment Type</div>
                <div class="detail-value">
                    <?= viewEscape($application['employment_type']) ?>
                </div>
            </div>

            <div>
                <div class="detail-label">Salary Range</div>
                <div class="detail-value">
                    <?= viewEscape($application['salary_range'] ?: 'Not specified') ?>
                </div>
            </div>

        </div>

        <div style="margin-top:25px;">
            <div class="detail-label">Job Description</div>
            <div class="description">
                <?= viewEscape($application['description'] ?: 'Not provided') ?>
            </div>
        </div>

        <div style="margin-top:22px;">
            <div class="detail-label">Requirements</div>
            <div class="description">
                <?= viewEscape($application['requirements'] ?: 'Not provided') ?>
            </div>
        </div>

    </div>

</div>

</body>
</html>
