<?php
session_start();
include("config.php");

$job_id = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;

if ($job_id <= 0) {
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT
        id,
        job_title,
        company_name,
        job_type,
        employment_type,
        location,
        salary,
        description,
        requirements,
        course_required,
        skills_required,
        vacancies,
        deadline,
        created_at
    FROM jobs
    WHERE id = ? AND status = 'Open'
    LIMIT 1
");

$stmt->bind_param("i", $job_id);
$stmt->execute();

$result = $stmt->get_result();
$job = $result->fetch_assoc();

if (!$job) {
    http_response_code(404);
    echo "Job or OJT opportunity not found.";
    exit();
}

$is_student = isset($_SESSION['id']) && isset($_SESSION['role'])
    && $_SESSION['role'] === 'student';

$already_applied = false;
$existing_application_id = 0;
$existing_application_status = '';

if ($is_student) {
    $student_id = (int) $_SESSION['id'];

    $check = $conn->prepare("
        SELECT id, status
        FROM applications
        WHERE student_id = ? AND job_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $check->bind_param("ii", $student_id, $job_id);
    $check->execute();

    $check_result = $check->get_result();
    $existing_application = $check_result->fetch_assoc();

    if ($existing_application) {
        $already_applied = true;
        $existing_application_id = (int) $existing_application['id'];
        $existing_application_status = $existing_application['status'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($job['job_title']); ?> | MatchPoint</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f6f8fa;
    color: #172033;
}

.header {
    background: #ffffff;
    border-bottom: 1px solid #e5e7eb;
    padding: 18px 7%;
}

.header-inner {
    max-width: 1150px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.logo {
    text-decoration: none;
    font-size: 25px;
    font-weight: 800;
    color: #0f766e;
}

.logo span {
    color: #172033;
}

.header a {
    text-decoration: none;
}

.back-link {
    color: #0f766e;
    font-weight: 600;
    font-size: 14px;
}

.container {
    max-width: 1050px;
    margin: 40px auto;
    padding: 0 20px;
}

.job-header {
    background: #0f766e;
    color: white;
    border-radius: 18px;
    padding: 35px;
    margin-bottom: 24px;
}

.badge {
    display: inline-block;
    background: rgba(255,255,255,.18);
    border: 1px solid rgba(255,255,255,.3);
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 800;
    margin-bottom: 14px;
}

.job-header h1 {
    margin: 0 0 8px;
    font-size: 34px;
}

.company {
    margin: 0 0 20px;
    font-size: 17px;
    font-weight: 700;
}

.meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 22px;
    font-size: 14px;
    color: #d1fae5;
}

.content-grid {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: 24px;
}

.card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 15px;
    padding: 27px;
    margin-bottom: 20px;
}

.card h2 {
    margin: 0 0 15px;
    font-size: 20px;
}

.card p {
    color: #4b5563;
    line-height: 1.75;
    white-space: pre-line;
}

.info-row {
    padding: 12px 0;
    border-bottom: 1px solid #eef0f2;
}

.info-row:last-child {
    border-bottom: 0;
}

.info-label {
    display: block;
    color: #6b7280;
    font-size: 12px;
    margin-bottom: 4px;
}

.info-value {
    font-weight: 700;
    color: #172033;
}

.apply-card {
    position: sticky;
    top: 25px;
}

.apply-card h2 {
    margin-bottom: 8px;
}

.apply-card p {
    font-size: 13px;
    margin-top: 0;
}

.apply-btn {
    display: block;
    width: 100%;
    text-align: center;
    text-decoration: none;
    border: 0;
    background: #0f766e;
    color: white;
    padding: 13px 16px;
    border-radius: 9px;
    font-weight: 800;
    font-size: 14px;
}

.apply-btn:hover {
    background: #115e59;
}

.login-note {
    display: block;
    margin-top: 12px;
    text-align: center;
    color: #6b7280;
    font-size: 12px;
}

@media (max-width: 800px) {
    .content-grid {
        grid-template-columns: 1fr;
    }

    .apply-card {
        position: static;
    }

    .job-header h1 {
        font-size: 27px;
    }
}
</style>
</head>

<body>

<header class="header">
    <div class="header-inner">

        <a href="index.php" class="logo">
            Match<span>Point</span>
        </a>

        <a href="javascript:history.back()" class="back-link">
            ← Back
        </a>

    </div>
</header>

<main class="container">

    <section class="job-header">

        <span class="badge">
            <?php echo htmlspecialchars($job['job_type']); ?>
        </span>

        <h1>
            <?php echo htmlspecialchars($job['job_title']); ?>
        </h1>

        <p class="company">
            <?php echo htmlspecialchars($job['company_name']); ?>
        </p>

        <div class="meta">

            <span>
                📍 <?php echo htmlspecialchars($job['location']); ?>
            </span>

            <span>
                💼 <?php echo htmlspecialchars($job['employment_type']); ?>
            </span>

            <?php if (!empty($job['salary'])): ?>
                <span>
                    💰 <?php echo htmlspecialchars($job['salary']); ?>
                </span>
            <?php endif; ?>

        </div>

    </section>


    <div class="content-grid">

        <div>

            <section class="card">
                <h2>Job Description</h2>

                <p>
                    <?php
                    echo !empty($job['description'])
                        ? htmlspecialchars($job['description'])
                        : "No description provided.";
                    ?>
                </p>
            </section>


            <section class="card">
                <h2>Requirements</h2>

                <p>
                    <?php
                    echo !empty($job['requirements'])
                        ? htmlspecialchars($job['requirements'])
                        : "No specific requirements provided.";
                    ?>
                </p>
            </section>


            <section class="card">
                <h2>Required Course & Skills</h2>

                <div class="info-row">
                    <span class="info-label">Required Course</span>

                    <span class="info-value">
                        <?php
                        echo !empty($job['course_required'])
                            ? htmlspecialchars($job['course_required'])
                            : "Not specified";
                        ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="info-label">Required Skills</span>

                    <span class="info-value">
                        <?php
                        echo !empty($job['skills_required'])
                            ? htmlspecialchars($job['skills_required'])
                            : "Not specified";
                        ?>
                    </span>
                </div>

            </section>

        </div>


        <aside>

            <section class="card apply-card">

                <?php if ($already_applied): ?>

                    <h2>Application Submitted</h2>

                    <p>
                        You have already applied for this opportunity.
                    </p>

                <?php else: ?>

                    <h2>Ready to apply?</h2>

                    <p>
                        Review the opportunity details before submitting your application.
                    </p>

                <?php endif; ?>

                <div class="info-row">
                    <span class="info-label">Vacancies</span>
                    <span class="info-value">
                        <?php echo (int)$job['vacancies']; ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="info-label">Application Deadline</span>
                    <span class="info-value">
                        <?php
                        echo !empty($job['deadline'])
                            ? htmlspecialchars($job['deadline'])
                            : "Not specified";
                        ?>
                    </span>
                </div>

                <br>

                <?php if ($already_applied): ?>

                    <div class="info-row">
                        <span class="info-label">Application Status</span>

                        <span class="info-value">
                            <?php echo htmlspecialchars($existing_application_status); ?>
                        </span>
                    </div>

                    <a
                        href="application_details.php?application_id=<?php echo $existing_application_id; ?>"
                        class="apply-btn"
                    >
                        View Application
                    </a>

                    <span class="login-note">
                        You cannot submit another application for this opportunity.
                    </span>

                <?php elseif ($is_student): ?>

                    <a
                        href="apply.php?job_id=<?php echo (int)$job['id']; ?>"
                        class="apply-btn"
                    >
                        Apply Now
                    </a>

                <?php else: ?>

                    <a href="login.php" class="apply-btn">
                        Login to Apply
                    </a>

                    <span class="login-note">
                        Student account required to submit an application.
                    </span>

                <?php endif; ?>

            </section>

        </aside>

    </div>

</main>

</body>
</html>