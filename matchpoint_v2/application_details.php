<?php
session_start();
include("config.php");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = (int)$_SESSION['id'];
$application_id = isset($_GET['application_id']) ? (int)$_GET['application_id'] : 0;

if ($application_id <= 0) {
    header("Location: students/dashboard.php");
    exit();
}

/*
 * The applications table in the current MatchPoint database
 * does not have a created_at column, so we do not select it.
 */
$stmt = $conn->prepare("
    SELECT
        a.id AS application_id,
        a.status AS application_status,
        a.resume,
        a.cover_letter,
        j.id AS job_id,
        j.job_title,
        j.company_name,
        j.job_type,
        j.employment_type,
        j.location,
        j.salary,
        j.description,
        j.requirements,
        j.course_required,
        j.skills_required,
        j.vacancies,
        j.deadline
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    WHERE a.id = ? AND a.student_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $application_id, $student_id);
$stmt->execute();

$result = $stmt->get_result();
$application = $result->fetch_assoc();

if (!$application) {
    http_response_code(404);
    echo "Application not found.";
    exit();
}

$status = strtoupper(trim($application['application_status'] ?? 'PENDING'));

$status_class = 'pending';

if ($status === 'ACCEPTED') {
    $status_class = 'accepted';
} elseif ($status === 'REJECTED') {
    $status_class = 'rejected';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Application Details | MatchPoint</title>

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
    max-width: 1100px;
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

.back {
    text-decoration: none;
    color: #0f766e;
    font-weight: 700;
    font-size: 14px;
}

.container {
    max-width: 950px;
    margin: 40px auto;
    padding: 0 20px;
}

.top-card {
    background: #0f766e;
    color: white;
    border-radius: 18px;
    padding: 32px;
    margin-bottom: 22px;
}

.top-card h1 {
    margin: 0 0 8px;
    font-size: 30px;
}

.company {
    margin: 0 0 18px;
    font-weight: 700;
    color: #d1fae5;
}

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 800;
}

.status.pending {
    background: #fef3c7;
    color: #92400e;
}

.status.accepted {
    background: #dcfce7;
    color: #166534;
}

.status.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.grid {
    display: grid;
    grid-template-columns: 1fr 290px;
    gap: 22px;
}

.card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 20px;
}

.card h2 {
    margin: 0 0 15px;
    font-size: 19px;
}

.card p {
    color: #4b5563;
    line-height: 1.7;
    white-space: pre-line;
}

.info-row {
    padding: 13px 0;
    border-bottom: 1px solid #eef0f2;
}

.info-row:last-child {
    border-bottom: 0;
}

.label {
    display: block;
    color: #6b7280;
    font-size: 12px;
    margin-bottom: 4px;
}

.value {
    font-weight: 700;
}

.message {
    background: #f0fdfa;
    border: 1px solid #ccfbf1;
    border-radius: 10px;
    padding: 15px;
    color: #115e59;
    font-size: 14px;
    line-height: 1.6;
}

@media (max-width: 760px) {
    .grid {
        grid-template-columns: 1fr;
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

        <a href="students/dashboard.php" class="back">
            ← My Applications
        </a>

    </div>
</header>

<main class="container">

    <section class="top-card">

        <h1>
            <?php echo htmlspecialchars($application['job_title']); ?>
        </h1>

        <p class="company">
            <?php echo htmlspecialchars($application['company_name']); ?>
        </p>

        <span class="status <?php echo $status_class; ?>">
            <?php echo htmlspecialchars($status); ?>
        </span>

    </section>

    <div class="grid">

        <div>

            <section class="card">
                <h2>Application Information</h2>

                <div class="info-row">
                    <span class="label">Application ID</span>
                    <span class="value">
                        #<?php echo (int)$application['application_id']; ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="label">Application Status</span>
                    <span class="value">
                        <?php echo htmlspecialchars($status); ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="label">Resume</span>
                    <span class="value">
                        <?php echo !empty($application['resume']) ? "Submitted" : "Not provided"; ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="label">Cover Letter</span>
                    <span class="value">
                        <?php echo !empty($application['cover_letter']) ? "Submitted" : "Not provided"; ?>
                    </span>
                </div>

            </section>

            <section class="card">
                <h2>Opportunity Details</h2>

                <div class="info-row">
                    <span class="label">Type</span>
                    <span class="value">
                        <?php echo htmlspecialchars($application['job_type']); ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="label">Employment Type</span>
                    <span class="value">
                        <?php echo htmlspecialchars($application['employment_type']); ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="label">Location</span>
                    <span class="value">
                        <?php echo htmlspecialchars($application['location']); ?>
                    </span>
                </div>

                <?php if (!empty($application['salary'])): ?>
                    <div class="info-row">
                        <span class="label">Salary / Allowance</span>
                        <span class="value">
                            <?php echo htmlspecialchars($application['salary']); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div class="info-row">
                    <span class="label">Deadline</span>
                    <span class="value">
                        <?php
                        echo !empty($application['deadline'])
                            ? htmlspecialchars($application['deadline'])
                            : 'Not specified';
                        ?>
                    </span>
                </div>

            </section>

            <section class="card">
                <h2>Job Description</h2>

                <p>
                    <?php
                    echo !empty($application['description'])
                        ? htmlspecialchars($application['description'])
                        : 'No description provided.';
                    ?>
                </p>
            </section>

            <section class="card">
                <h2>Requirements</h2>

                <p>
                    <?php
                    echo !empty($application['requirements'])
                        ? htmlspecialchars($application['requirements'])
                        : 'No specific requirements provided.';
                    ?>
                </p>
            </section>

        </div>

        <aside>

            <section class="card">

                <h2>Application Status</h2>

                <?php if ($status === 'PENDING'): ?>

                    <div class="message">
                        Your application has been submitted and is waiting
                        for the employer's review.
                    </div>

                <?php elseif ($status === 'ACCEPTED'): ?>

                    <div class="message">
                        Your application has been accepted by the employer.
                    </div>

                <?php elseif ($status === 'REJECTED'): ?>

                    <div class="message">
                        Your application was not accepted for this opportunity.
                    </div>

                <?php else: ?>

                    <div class="message">
                        Your application status is
                        <strong><?php echo htmlspecialchars($status); ?></strong>.
                    </div>

                <?php endif; ?>

            </section>

            <section class="card">

                <h2>Course & Skills</h2>

                <div class="info-row">
                    <span class="label">Required Course</span>
                    <span class="value">
                        <?php
                        echo !empty($application['course_required'])
                            ? htmlspecialchars($application['course_required'])
                            : 'Not specified';
                        ?>
                    </span>
                </div>

                <div class="info-row">
                    <span class="label">Required Skills</span>
                    <span class="value">
                        <?php
                        echo !empty($application['skills_required'])
                            ? htmlspecialchars($application['skills_required'])
                            : 'Not specified';
                        ?>
                    </span>
                </div>

            </section>

        </aside>

    </div>

</main>

</body>
</html>