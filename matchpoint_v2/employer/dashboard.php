<?php
session_start();
include("../config.php");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'employer') {
    header("Location: ../login.php");
    exit();
}

$employer_id = (int)$_SESSION['id'];
$message = "";
$error = "";

/*
 * Accept / Reject application
 * The application must belong to a job posted by the logged-in employer.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_action'])) {

    $application_id = isset($_POST['application_id'])
        ? (int)$_POST['application_id']
        : 0;

    $action = $_POST['application_action'];

    if ($application_id <= 0 || !in_array($action, ['Accepted', 'Rejected'], true)) {
        $error = "Invalid application action.";
    } else {

        $update = $conn->prepare("
            UPDATE applications a
            INNER JOIN jobs j ON j.id = a.job_id
            SET a.status = ?
            WHERE a.id = ?
              AND j.employer_id = ?
        ");

        $update->bind_param("sii", $action, $application_id, $employer_id);

        if ($update->execute() && $update->affected_rows > 0) {
            $message = "Application marked as " . $action . ".";
        } else {
            $error = "Application could not be updated.";
        }
    }
}


/* Get employer's posted jobs */
$stmt = $conn->prepare("
    SELECT *
    FROM jobs
    WHERE employer_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $employer_id);
$stmt->execute();

$jobs = $stmt->get_result();


/* Count jobs */
$stmtCount = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM jobs
    WHERE employer_id = ?
");

$stmtCount->bind_param("i", $employer_id);
$stmtCount->execute();

$totalJobs = (int)$stmtCount->get_result()->fetch_assoc()['total'];


/* Count applicants */
$stmtApplicants = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    WHERE j.employer_id = ?
");

$stmtApplicants->bind_param("i", $employer_id);
$stmtApplicants->execute();

$totalApplicants = (int)$stmtApplicants->get_result()->fetch_assoc()['total'];

/* Application status statistics */
$statusStats = ['Pending'=>0,'Accepted'=>0,'Rejected'=>0];
$stmtStatus = $conn->prepare("
    SELECT a.status, COUNT(*) AS total
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    WHERE j.employer_id = ?
    GROUP BY a.status
");
$stmtStatus->bind_param("i", $employer_id);
$stmtStatus->execute();
$statusResult = $stmtStatus->get_result();
while ($row = $statusResult->fetch_assoc()) {
    $st = $row['status'] ?? 'Pending';
    if (isset($statusStats[$st])) $statusStats[$st] = (int)$row['total'];
}


/* Count OJT applicants */
$stmtOjt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    WHERE j.employer_id = ?
      AND j.job_type = 'OJT'
");

$stmtOjt->bind_param("i", $employer_id);
$stmtOjt->execute();

$totalOjtApplicants = (int)$stmtOjt->get_result()->fetch_assoc()['total'];


/*
 * Get applicants for this employer.
 *
 * Resume source:
 * 1. student_profiles.resume_path
 * 2. applications.resume (fallback)
 */
$appStmt = $conn->prepare("
    SELECT
        a.id AS application_id,
        a.status,
        a.cover_letter,
        a.resume AS application_resume,

        u.id AS student_id,
        u.fullname,
        u.email,

        sp.course,
        sp.year_level,
        sp.skills,
        sp.experience,
        sp.resume_path,

        j.id AS job_id,
        j.job_title,
        j.company_name,
        j.job_type,
        j.location

    FROM applications a

    INNER JOIN jobs j
        ON j.id = a.job_id

    INNER JOIN users u
        ON u.id = a.student_id

    LEFT JOIN student_profiles sp
        ON sp.user_id = u.id

    WHERE j.employer_id = ?

    ORDER BY a.id DESC
");

$appStmt->bind_param("i", $employer_id);
$appStmt->execute();

$applicants = $appStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Employer Dashboard | MatchPoint</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f7f6;
    color: #172033;
}

.header {
    background: #0f766e;
    color: white;
    padding: 18px 40px;

    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-size: 24px;
    font-weight: bold;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 20px;
}

.logout {
    color: white;
    text-decoration: none;
    background: rgba(255,255,255,.15);
    padding: 8px 14px;
    border-radius: 7px;
}

.container {
    max-width: 1150px;
    margin: 35px auto;
    padding: 0 20px;
}

.welcome {
    margin-bottom: 25px;
}

.welcome h1 {
    margin-bottom: 5px;
}

.welcome p {
    color: #666;
}

.cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(0,0,0,.06);
}

.stat-number {
    font-size: 32px;
    font-weight: bold;
    color: #0f766e;
}

.stat-label {
    color: #666;
    margin-top: 5px;
}

.actions {
    margin-bottom: 30px;
}

.post-btn {
    display: inline-block;
    background: #0f766e;
    color: white;
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
}

.notice {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.section {
    margin-top: 35px;
}

.section h2 {
    margin-bottom: 18px;
}

.jobs-section,
.applicants-section {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(0,0,0,.06);
}

.job {
    border-bottom: 1px solid #eee;
    padding: 18px 0;
}

.job:last-child {
    border-bottom: none;
}

.job h3 {
    margin: 0 0 7px;
}

.job-info {
    color: #666;
    margin-bottom: 8px;
}

.job-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #dcfce7;
    color: #166534;
    font-size: 13px;
}

.applicant-card {
    border: 1px solid #e5e7eb;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 15px;
}

.applicant-card:last-child {
    margin-bottom: 0;
}

.applicant-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
}

.applicant-name {
    margin: 0 0 6px;
    font-size: 19px;
}

.job-title {
    color: #0f766e;
    font-weight: bold;
    margin-bottom: 10px;
}

.meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
    color: #6b7280;
    font-size: 14px;
}

.skills {
    margin-top: 15px;
    background: #f8fafc;
    padding: 13px;
    border-radius: 9px;
    color: #374151;
    line-height: 1.5;
}

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.pending {
    background: #fef3c7;
    color: #92400e;
}

.accepted {
    background: #dcfce7;
    color: #166534;
}

.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.applicant-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 18px;
}

.btn {
    border: none;
    border-radius: 8px;
    padding: 9px 14px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    display: inline-block;
}

.resume-btn {
    background: #0f766e;
    color: white;
}

.resume-btn:hover {
    background: #115e59;
}

.accept-btn {
    background: #16a34a;
    color: white;
}

.reject-btn {
    background: #dc2626;
    color: white;
}

.view-btn {
    background: white;
    color: #0f766e;
    border: 1px solid #0f766e;
}

.no-resume {
    color: #9ca3af;
    font-size: 13px;
    padding: 9px 0;
}

.empty {
    color: #777;
    padding: 20px 0;
}

@media (max-width: 800px) {

    .cards {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 15px 20px;
    }

    .applicant-top {
        flex-direction: column;
    }

    .header-right {
        gap: 10px;
    }
}

</style>

</head>

<body>


<header class="header">

    <div class="logo">
        MatchPoint
    </div>

    <div class="header-right">

        <span>
            Welcome,
            <?php echo htmlspecialchars($_SESSION['fullname']); ?>
        </span>

        <a href="../logout.php" class="logout">
            Logout
        </a>

    </div>

</header>


<main class="container">


    <div class="welcome">

        <h1>
            Employer Dashboard
        </h1>

        <p>
            Manage your job and OJT opportunities and review applicants.
        </p>

    </div>


    <?php if ($message): ?>

        <div class="notice success">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <?php if ($error): ?>

        <div class="notice error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="cards">

        <div class="stat-card"><div class="stat-number"><?php echo $totalJobs; ?></div><div class="stat-label">Posted Jobs</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $totalApplicants; ?></div><div class="stat-label">Total Applicants</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $statusStats['Pending']; ?></div><div class="stat-label">Pending Applications</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $statusStats['Accepted']; ?></div><div class="stat-label">Accepted Applications</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $statusStats['Rejected']; ?></div><div class="stat-label">Rejected Applications</div></div>
        <div class="stat-card"><div class="stat-number"><?php echo $totalOjtApplicants; ?></div><div class="stat-label">OJT Applicants</div></div>

    </div>

    <section class="section">
        <h2>Application Summary</h2>
        <div class="jobs-section">
            <div class="job">
                <h3>Application Workflow</h3>
                <div class="job-info">Review pending applications, then accept or reject applicants. These totals come from your actual application records.</div>
                <span class="job-status"><?php echo $statusStats['Pending']; ?> Pending</span>
                <span class="job-status" style="margin-left:8px;"><?php echo $statusStats['Accepted']; ?> Accepted</span>
                <span class="job-status" style="margin-left:8px; background:#fee2e2; color:#991b1b;"><?php echo $statusStats['Rejected']; ?> Rejected</span>
            </div>
        </div>
    </section>

    <!-- POST JOB -->

    <div class="actions">

        <a href="post_jobs.php" class="post-btn">
            + Post Job / OJT
        </a>

    </div>


    <!-- JOB POSTS -->

    <section class="section">

        <h2>
            My Job Posts
        </h2>

        <div class="jobs-section">

            <?php if ($jobs->num_rows > 0): ?>

                <?php while ($job = $jobs->fetch_assoc()): ?>

                    <div class="job">

                        <h3>
                            <?php echo htmlspecialchars($job['job_title']); ?>
                        </h3>

                        <div class="job-info">

                            <?php echo htmlspecialchars($job['company_name']); ?>

                            ·

                            <?php echo htmlspecialchars($job['location']); ?>

                        </div>

                        <span class="job-status">
                            <?php echo htmlspecialchars($job['status']); ?>
                        </span>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty">
                    You haven't posted any jobs yet.
                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- APPLICANTS -->

    <section class="section" id="applicants">

        <h2>
            My Applicants
        </h2>

        <div class="applicants-section">

            <?php if ($applicants->num_rows > 0): ?>

                <?php while ($app = $applicants->fetch_assoc()): ?>

                    <?php
                    $status = $app['status'] ?? 'Pending';

                    if ($status === 'Accepted') {
                        $status_class = 'accepted';
                    } elseif ($status === 'Rejected') {
                        $status_class = 'rejected';
                    } else {
                        $status_class = 'pending';
                    }

                    $resume = "";

                    if (!empty($app['resume_path'])) {
                        $resume = $app['resume_path'];
                    } elseif (!empty($app['application_resume'])) {
                        $resume = $app['application_resume'];
                    }
                    ?>

                    <div class="applicant-card">

                        <div class="applicant-top">

                            <div>

                                <h3 class="applicant-name">
                                    <?php echo htmlspecialchars($app['fullname']); ?>
                                </h3>

                                <div class="job-title">
                                    Applied for:
                                    <?php echo htmlspecialchars($app['job_title']); ?>
                                </div>

                                <div class="meta">

                                    <span>
                                        📧
                                        <?php echo htmlspecialchars($app['email']); ?>
                                    </span>

                                    <?php if (!empty($app['course'])): ?>
                                        <span>
                                            🎓
                                            <?php echo htmlspecialchars($app['course']); ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($app['year_level'])): ?>
                                        <span>
                                            Year
                                            <?php echo htmlspecialchars($app['year_level']); ?>
                                        </span>
                                    <?php endif; ?>

                                    <span>
                                        <?php echo htmlspecialchars($app['job_type']); ?>
                                    </span>

                                </div>

                            </div>


                            <span class="status <?php echo $status_class; ?>">
                                <?php echo htmlspecialchars(strtoupper($status)); ?>
                            </span>

                        </div>


                        <?php if (!empty($app['skills'])): ?>

                            <div class="skills">

                                <strong>Skills:</strong>

                                <?php echo nl2br(htmlspecialchars($app['skills'])); ?>

                            </div>

                        <?php endif; ?>


                        <div class="applicant-actions">


                            <?php if (!empty($resume)): ?>

                                <a
                                    href="../<?php echo htmlspecialchars($resume); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn resume-btn"
                                >
                                    📄 View Resume
                                </a>

                                <a
    href="applicant_details.php?id=<?php echo (int)$app['application_id']; ?>"
    class="btn view-btn"
>
    👤 View Applicant
</a>

                            <?php else: ?>

                                <span class="no-resume">
                                    No resume uploaded
                                </span>

                            <?php endif; ?>


                            <?php if ($status === 'Pending'): ?>

                                <form method="POST" style="display:inline;">

                                    <input
                                        type="hidden"
                                        name="application_id"
                                        value="<?php echo (int)$app['application_id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="application_action"
                                        value="Accepted"
                                        class="btn accept-btn"
                                    >
                                        ✓ Accept
                                    </button>

                                </form>


                                <form method="POST" style="display:inline;">

                                    <input
                                        type="hidden"
                                        name="application_id"
                                        value="<?php echo (int)$app['application_id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="application_action"
                                        value="Rejected"
                                        class="btn reject-btn"
                                    >
                                        ✕ Reject
                                    </button>

                                </form>

                            <?php endif; ?>


                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty">
                    No students have applied to your jobs or OJT opportunities yet.
                </div>

            <?php endif; ?>

        </div>

    </section>


</main>

</body>

</html>