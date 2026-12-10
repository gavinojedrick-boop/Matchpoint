<?php
session_start();
include("../config.php");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'employer') {
    header("Location: ../login.php");
    exit();
}

$employer_id = (int) $_SESSION['id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$application_id = (int) $_GET['id'];

/*
 * Get applicant information.
 * The job must belong to the logged-in employer.
 */
$stmt = $conn->prepare("
    SELECT
        a.id AS application_id,
        a.status,
        a.cover_letter,
        a.resume AS application_resume,

        u.fullname,
        u.email,

        sp.course,
        sp.year_level,
        sp.skills,
        sp.experience,
        sp.career_preferences,
        sp.resume_path,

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
        j.deadline

    FROM applications a

    INNER JOIN jobs j
        ON j.id = a.job_id

    INNER JOIN users u
        ON u.id = a.student_id

    LEFT JOIN student_profiles sp
        ON sp.user_id = u.id

    WHERE a.id = ?
      AND j.employer_id = ?

    LIMIT 1
");

$stmt->bind_param("ii", $application_id, $employer_id);
$stmt->execute();

$result = $stmt->get_result();
$applicant = $result->fetch_assoc();

if (!$applicant) {
    die("Application not found or you do not have permission to view it.");
}


/* Resume */
$resume = "";

if (!empty($applicant['resume_path'])) {
    $resume = $applicant['resume_path'];
} elseif (!empty($applicant['application_resume'])) {
    $resume = $applicant['application_resume'];
}


/* Status */
$status = $applicant['status'] ?? 'Pending';

$status_class = 'pending';

if ($status === 'Accepted') {
    $status_class = 'accepted';
} elseif ($status === 'Rejected') {
    $status_class = 'rejected';
}


/* Accept / Reject */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_action'])) {

    $action = $_POST['application_action'];

    if (in_array($action, ['Accepted', 'Rejected'], true)) {

        $update = $conn->prepare("
            UPDATE applications a
            INNER JOIN jobs j
                ON j.id = a.job_id

            SET a.status = ?

            WHERE a.id = ?
              AND j.employer_id = ?
        ");

        $update->bind_param(
            "sii",
            $action,
            $application_id,
            $employer_id
        );

        if ($update->execute()) {

            header(
                "Location: applicant_details.php?id=" .
                $application_id .
                "&updated=1"
            );

            exit();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Applicant Details | MatchPoint</title>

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

    padding: 18px 7%;

    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    font-size: 25px;
    font-weight: 800;
}

.back {
    color: white;
    text-decoration: none;
}

.container {
    width: 90%;
    max-width: 1050px;
    margin: 35px auto;
}

.card {
    background: white;
    border-radius: 15px;
    padding: 28px;
    margin-bottom: 22px;

    box-shadow:
        0 5px 20px rgba(0,0,0,.05);
}

.profile-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
}

.name {
    font-size: 28px;
    margin: 0 0 7px;
}

.email {
    color: #6b7280;
}

.status {
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 800;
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

.section-title {
    margin-top: 0;
    margin-bottom: 18px;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.info {
    background: #f8fafc;
    padding: 15px;
    border-radius: 9px;
}

.info strong {
    display: block;
    margin-bottom: 6px;
    color: #374151;
}

.info span {
    color: #6b7280;
}

.text-box {
    background: #f8fafc;
    padding: 17px;
    border-radius: 10px;

    line-height: 1.6;
    color: #374151;
}

.resume-btn {
    display: inline-block;

    background: #0f766e;
    color: white;

    text-decoration: none;

    padding: 12px 18px;
    border-radius: 8px;

    font-weight: 700;
}

.resume-btn:hover {
    background: #115e59;
}

.actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.btn {
    border: none;
    border-radius: 8px;

    padding: 11px 20px;

    font-weight: 700;
    cursor: pointer;
}

.accept {
    background: #16a34a;
    color: white;
}

.reject {
    background: #dc2626;
    color: white;
}

.notice {
    background: #dcfce7;
    color: #166534;

    padding: 13px 16px;
    border-radius: 8px;

    margin-bottom: 20px;
}

@media (max-width: 700px) {

    .profile-header {
        flex-direction: column;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>


<header class="header">

    <div class="logo">
        MatchPoint
    </div>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</header>


<div class="container">


<?php if (isset($_GET['updated'])): ?>

    <div class="notice">
        Application status updated successfully.
    </div>

<?php endif; ?>


<!-- APPLICANT -->

<div class="card">

    <div class="profile-header">

        <div>

            <h1 class="name">
                <?php
                echo htmlspecialchars(
                    $applicant['fullname']
                );
                ?>
            </h1>

            <div class="email">
                <?php
                echo htmlspecialchars(
                    $applicant['email']
                );
                ?>
            </div>

        </div>


        <div class="status <?php echo $status_class; ?>">

            <?php
            echo htmlspecialchars(
                strtoupper($status)
            );
            ?>

        </div>

    </div>

</div>


<!-- STUDENT PROFILE -->

<div class="card">

    <h2 class="section-title">
        Student Profile
    </h2>


    <div class="info-grid">


        <div class="info">

            <strong>Course</strong>

            <span>
                <?php
                echo !empty($applicant['course'])
                    ? htmlspecialchars($applicant['course'])
                    : 'Not provided';
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Year Level</strong>

            <span>
                <?php
                echo !empty($applicant['year_level'])
                    ? htmlspecialchars($applicant['year_level'])
                    : 'Not provided';
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Career Preferences</strong>

            <span>
                <?php
                echo !empty($applicant['career_preferences'])
                    ? htmlspecialchars(
                        $applicant['career_preferences']
                    )
                    : 'Not provided';
                ?>
            </span>

        </div>


    </div>

</div>


<!-- SKILLS -->

<div class="card">

    <h2 class="section-title">
        Skills
    </h2>

    <div class="text-box">

        <?php
        echo !empty($applicant['skills'])
            ? nl2br(
                htmlspecialchars($applicant['skills'])
            )
            : 'No skills provided.';
        ?>

    </div>

</div>


<!-- EXPERIENCE -->

<div class="card">

    <h2 class="section-title">
        Experience
    </h2>

    <div class="text-box">

        <?php
        echo !empty($applicant['experience'])
            ? nl2br(
                htmlspecialchars($applicant['experience'])
            )
            : 'No experience provided.';
        ?>

    </div>

</div>


<!-- RESUME -->

<div class="card">

    <h2 class="section-title">
        Resume
    </h2>


    <?php if (!empty($resume)): ?>

        <a
            href="../<?php
                echo htmlspecialchars($resume);
            ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="resume-btn"
        >
            📄 View Resume
        </a>

    <?php else: ?>

        <div class="text-box">
            This student has not uploaded a resume yet.
        </div>

    <?php endif; ?>

</div>


<!-- COVER LETTER -->

<div class="card">

    <h2 class="section-title">
        Cover Letter
    </h2>

    <div class="text-box">

        <?php
        echo !empty($applicant['cover_letter'])
            ? nl2br(
                htmlspecialchars(
                    $applicant['cover_letter']
                )
            )
            : 'No cover letter provided.';
        ?>

    </div>

</div>


<!-- APPLICATION / JOB -->

<div class="card">

    <h2 class="section-title">
        Applied Position
    </h2>


    <div class="info-grid">


        <div class="info">

            <strong>Job Title</strong>

            <span>
                <?php
                echo htmlspecialchars(
                    $applicant['job_title']
                );
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Company</strong>

            <span>
                <?php
                echo htmlspecialchars(
                    $applicant['company_name']
                );
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Type</strong>

            <span>
                <?php
                echo htmlspecialchars(
                    $applicant['job_type']
                );
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Employment Type</strong>

            <span>
                <?php
                echo htmlspecialchars(
                    $applicant['employment_type']
                );
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Location</strong>

            <span>
                <?php
                echo htmlspecialchars(
                    $applicant['location']
                );
                ?>
            </span>

        </div>


        <div class="info">

            <strong>Deadline</strong>

            <span>
                <?php
                echo !empty($applicant['deadline'])
                    ? htmlspecialchars(
                        $applicant['deadline']
                    )
                    : 'No deadline';
                ?>
            </span>

        </div>


    </div>

</div>


<!-- ACTIONS -->

<?php if ($status === 'Pending'): ?>

<div class="card">

    <h2 class="section-title">
        Application Decision
    </h2>


    <div class="actions">


        <form method="POST">

            <button
                type="submit"
                name="application_action"
                value="Accepted"
                class="btn accept"
            >
                ✓ Accept Application
            </button>

        </form>


        <form method="POST">

            <button
                type="submit"
                name="application_action"
                value="Rejected"
                class="btn reject"
            >
                ✕ Reject Application
            </button>

        </form>


    </div>

</div>

<?php endif; ?>


</div>

</body>

</html>