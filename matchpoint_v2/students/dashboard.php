<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../config.php");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$student_id = (int) $_SESSION['id'];
$student_name = $_SESSION['fullname'] ?? 'Student';

/* Student profile for job matching */
$profile_stmt = $conn->prepare("
    SELECT course, skills, career_preferences
    FROM student_profiles
    WHERE user_id = ?
    LIMIT 1
");
$profile_stmt->bind_param("i", $student_id);
$profile_stmt->execute();
$profile = $profile_stmt->get_result()->fetch_assoc() ?: [];

$student_course = trim($profile['course'] ?? '');
$student_skills = trim($profile['skills'] ?? '');
$career_preferences = trim($profile['career_preferences'] ?? '');

/* Recommended jobs: course 40%, skills 40%, career preference/job title 20% */
$recommended_result = $conn->query("
    SELECT id, job_title, company_name, job_type, employment_type, location, salary,
           course_required, skills_required
    FROM jobs
    WHERE status = 'Open'
    ORDER BY id DESC
");

$recommended_jobs = [];

function match_words($text) {
    $text = strtolower((string)$text);
    $text = preg_replace('/[^a-z0-9+#.]+/i', ' ', $text);
    $parts = preg_split('/\s+/', trim($text));
    return array_values(array_filter($parts, function($word) {
        return strlen($word) >= 2;
    }));
}

$student_skill_words = match_words($student_skills);
$preference_words = match_words($career_preferences);

if ($recommended_result) {
    while ($job = $recommended_result->fetch_assoc()) {
        $score = 0;
        $course_match = false;
        $skill_score = 0;
        $preference_match = false;

        $required_course = trim($job['course_required'] ?? '');
        if ($student_course !== '' && $required_course !== '') {
            $course_match = strcasecmp($student_course, $required_course) === 0
                || stripos($required_course, $student_course) !== false
                || stripos($student_course, $required_course) !== false;
        }
        if ($course_match) {
            $score += 40;
        }

        $required_skill_words = match_words($job['skills_required'] ?? '');
        if (count($required_skill_words) > 0 && count($student_skill_words) > 0) {
            $matched = 0;
            foreach ($required_skill_words as $required_word) {
                foreach ($student_skill_words as $student_word) {
                    if ($required_word === $student_word || stripos($student_word, $required_word) !== false || stripos($required_word, $student_word) !== false) {
                        $matched++;
                        break;
                    }
                }
            }
            $skill_score = min(40, (int) round(($matched / count($required_skill_words)) * 40));
            $score += $skill_score;
        }

        $job_title_lower = strtolower($job['job_title'] ?? '');
        if ($job_title_lower !== '' && count($preference_words) > 0) {
            foreach ($preference_words as $pref) {
                if (strlen($pref) >= 3 && stripos($job_title_lower, $pref) !== false) {
                    $preference_match = true;
                    break;
                }
            }
        }
        if ($preference_match) {
            $score += 20;
        }

        $job['match_score'] = $score;
        $job['course_match'] = $course_match;
        $job['skill_score'] = $skill_score;
        $job['preference_match'] = $preference_match;

        if ($score > 0) {
            $recommended_jobs[] = $job;
        }
    }
}

usort($recommended_jobs, function($a, $b) {
    if ($a['match_score'] === $b['match_score']) {
        return $b['id'] <=> $a['id'];
    }
    return $b['match_score'] <=> $a['match_score'];
});

$recommended_jobs = array_slice($recommended_jobs, 0, 6);

/* Available jobs and OJT */
$jobs = $conn->query("
    SELECT *
    FROM jobs
    WHERE status = 'Open'
    ORDER BY id DESC
");

/* Student applications */
$applications = $conn->prepare("
    SELECT
        a.id AS application_id,
        a.status,
        a.resume,
        a.cover_letter,
        j.id AS job_id,
        j.job_title,
        j.company_name,
        j.location,
        j.job_type,
        j.employment_type
    FROM applications a
    INNER JOIN jobs j ON a.job_id = j.id
    WHERE a.student_id = ?
    ORDER BY a.id DESC
");

$applications->bind_param("i", $student_id);
$applications->execute();
$applications_result = $applications->get_result();

/* Application status notifications */
$notification_stmt = $conn->prepare("
    SELECT
        a.id AS application_id,
        a.status,
        j.job_title,
        j.company_name
    FROM applications a
    INNER JOIN jobs j ON j.id = a.job_id
    WHERE a.student_id = ?
      AND a.status IN ('Accepted', 'Rejected')
    ORDER BY a.id DESC
    LIMIT 5
");

$notification_stmt->bind_param("i", $student_id);
$notification_stmt->execute();
$notifications_result = $notification_stmt->get_result();

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | MatchPoint</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f7f6;
    color: #222;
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
    font-size: 25px;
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
    padding: 9px 15px;
    border-radius: 7px;
}

.container {
    max-width: 1150px;
    margin: 35px auto;
    padding: 0 20px;
}

.welcome {
    margin-bottom: 30px;
}

.welcome h1 {
    margin-bottom: 5px;
}

.welcome p {
    color: #666;
}

.recommended-section { margin-bottom: 35px; }
.recommended-intro { color:#6b7280; margin-top:-10px; margin-bottom:20px; }
.recommended-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; }
.recommended-card { background:white; padding:22px; border-radius:14px; box-shadow:0 5px 20px rgba(0,0,0,.06); border:1px solid #d1fae5; }
.match-score { display:inline-block; background:#ccfbf1; color:#115e59; padding:6px 10px; border-radius:20px; font-weight:800; font-size:13px; }
.match-reasons { margin:14px 0 0; padding-left:18px; color:#4b5563; font-size:13px; line-height:1.7; }
.profile-needed { background:#f0fdfa; border:1px solid #99f6e4; padding:18px; border-radius:12px; color:#115e59; }
@media (max-width:850px){ .recommended-grid{grid-template-columns:1fr 1fr;} }
@media (max-width:600px){ .recommended-grid{grid-template-columns:1fr;} }

.section-title {
    margin: 35px 0 20px;
}

.jobs-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.job-card {
    background: white;
    padding: 22px;
    border-radius: 14px;
    box-shadow: 0 5px 20px rgba(0,0,0,.06);
}

.job-card h3 {
    margin: 8px 0;
}

.company {
    color: #0f766e;
    font-weight: bold;
}

.info {
    color: #666;
    margin: 8px 0;
}

.badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #ccfbf1;
    color: #115e59;
    font-size: 13px;
}

.apply-btn {
    display: block;
    text-align: center;
    margin-top: 18px;
    padding: 11px;
    background: #0f766e;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
}

.apply-btn:hover {
    background: #115e59;
}

.notification-section {
    margin-bottom: 35px;
}

.notification-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-left: 5px solid #0f766e;
    padding: 18px 20px;
    margin-bottom: 12px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.notification-card.accepted {
    border-left-color: #16a34a;
}

.notification-card.rejected {
    border-left-color: #dc2626;
}

.notification-title {
    font-weight: 800;
    margin-bottom: 6px;
}

.notification-text {
    color: #4b5563;
    margin: 0;
    line-height: 1.5;
}

.notification-status {
    display: inline-block;
    margin-top: 9px;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 800;
}

.notification-status.accepted {
    background: #dcfce7;
    color: #166534;
}

.notification-status.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.applications-section {
    margin-top: 55px;
    scroll-margin-top: 95px;
}

.application-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    padding: 22px 24px;
    margin-bottom: 14px;
    border-radius: 14px;
    box-shadow: 0 4px 16px rgba(0,0,0,.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}

.application-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(0,0,0,.08);
    border-color: #99f6e4;
}

.application-main {
    min-width: 0;
}

.application-card h3 {
    margin: 0 0 6px;
    color: #111827;
    font-size: 18px;
}

.application-company {
    margin: 0 0 10px;
    color: #0f766e;
    font-weight: 700;
}

.application-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
    color: #6b7280;
    font-size: 14px;
}

.application-side {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}

.status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 13px;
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

.view-job-btn {
    display: inline-block;
    padding: 9px 13px;
    border: 1px solid #0f766e;
    color: #0f766e;
    background: #ffffff;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
}

.view-job-btn:hover {
    background: #f0fdfa;
}

.empty {
    background: white;
    padding: 25px;
    border-radius: 12px;
    color: #777;
}

@media (max-width: 850px) {
    .jobs-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .jobs-grid {
        grid-template-columns: 1fr;
    }

    .application-card {
        flex-direction: column;
        align-items: stretch;
    }

    .application-side {
        justify-content: space-between;
        width: 100%;
    }

    .header {
        padding: 15px 20px;
    }
}

.main-header {
    background: #ffffff;
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 0;
    z-index: 100;
}

.nav-container {
    max-width: 1200px;
    margin: auto;
    padding: 0 24px;
    height: 72px;

    display: flex;
    align-items: center;
    justify-content: space-between;
}

.brand {
    font-size: 25px;
    font-weight: 800;
    color: #0f766e;
    text-decoration: none;
}

.brand span {
    color: #111827;
}

.main-nav {
    display: flex;
    align-items: center;
    gap: 30px;
}

.main-nav a {
    color: #4b5563;
    text-decoration: none;
    font-size: 15px;
    font-weight: 600;
    padding: 25px 0;
}

.main-nav a:hover,
.main-nav a.active {
    color: #0f766e;
}

.main-nav a.active {
    border-bottom: 3px solid #0f766e;
}

.user-menu {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-name {
    color: #374151;
    font-size: 14px;
    font-weight: 600;
}

.logout-link {
    color: #374151;
    text-decoration: none;
    border: 1px solid #d1d5db;
    padding: 8px 14px;
    border-radius: 7px;
    font-size: 14px;
}

.logout-link:hover {
    background: #f3f4f6;
}

@media (max-width: 800px) {

    .nav-container {
        height: auto;
        padding: 15px 20px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .main-nav {
        order: 3;
        width: 100%;
        justify-content: center;
        gap: 20px;
    }

    .main-nav a {
        padding: 8px 0;
    }

    .user-name {
        display: none;
    }

}

.search-hero {
    background: #0f766e;
    border-radius: 18px;
    margin-bottom: 35px;
    overflow: hidden;
}

.search-content {
    max-width: 900px;
    margin: auto;
    padding: 55px 35px;
    text-align: center;
}

.search-content h1 {
    color: white;
    font-size: 34px;
    margin: 0 0 10px;
}

.search-content p {
    color: #d1fae5;
    margin-bottom: 28px;
}

.search-form {
    display: flex;
    gap: 10px;
    background: white;
    padding: 8px;
    border-radius: 10px;
    text-align: left;
}

.search-input {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 12px;
}

.search-input input {
    width: 100%;
    border: none;
    outline: none;
    padding: 12px 5px;
    font-size: 14px;
}

.search-btn {
    border: none;
    background: #115e59;
    color: white;
    padding: 0 25px;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}

.search-btn:hover {
    background: #134e4a;
}

@media (max-width: 700px) {

    .search-form {
        flex-direction: column;
        padding: 10px;
    }

    .search-input {
        border: 1px solid #e5e7eb;
        border-radius: 7px;
    }

    .search-btn {
        padding: 13px;
    }

    .search-content h1 {
        font-size: 26px;
    }

}
</style>
</head>

<body>

<header class="main-header">

    <div class="nav-container">

        <a href="dashboard.php" class="brand">
            Match<span>Point</span>
        </a>

        <nav class="main-nav">

            <a href="dashboard.php" class="active">
                Find Jobs
            </a>

            <a href="#ojt">
                OJT
            </a>

            <a href="#applications">
                My Applications
            </a>

            <a href="profile.php">
                My Profile
            </a>

        </nav>

        <div class="user-menu">

            <span class="user-name">
                <?php echo htmlspecialchars($student_name); ?>
            </span>

            <a href="../logout.php" class="logout-link">
                Logout
            </a>

        </div>

    </div>

</header>

<main class="container">

    <section class="search-hero">

    <div class="search-content">

        <h1>
            Find the right job or OJT for you
        </h1>

        <p>
            Search for opportunities that match your skills, course, and location.
        </p>

        <form method="GET" class="search-form">

            <div class="search-input">

                <span>🔎</span>

                <input
                    type="text"
                    name="keyword"
                    placeholder="Job title, keyword, or company"
                    value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>"
                >

            </div>

            <div class="search-input">

                <span>📍</span>

                <input
                    type="text"
                    name="location"
                    placeholder="Location"
                    value="<?php echo htmlspecialchars($_GET['location'] ?? ''); ?>"
                >

            </div>

            <button type="submit" class="search-btn">
                Search
            </button>

        </form>

    </div>

</section>

    <!-- RECOMMENDED JOBS -->
    <section class="recommended-section">
        <h2 class="section-title">Recommended for You</h2>
        <p class="recommended-intro">
            Recommendations are based on your course, skills, and career preferences.
        </p>

        <?php if ($student_course === '' && $student_skills === '' && $career_preferences === ''): ?>
            <div class="profile-needed">
                Complete your <a href="profile.php" style="color:#0f766e;font-weight:800;">My Profile</a> first so MatchPoint can recommend jobs and OJT opportunities for you.
            </div>
        <?php elseif (count($recommended_jobs) > 0): ?>
            <div class="recommended-grid">
                <?php foreach ($recommended_jobs as $recommended): ?>
                    <div class="recommended-card">
                        <span class="match-score"><?php echo (int)$recommended['match_score']; ?>% Match</span>
                        <span class="badge" style="float:right;"><?php echo htmlspecialchars($recommended['job_type']); ?></span>
                        <h3><?php echo htmlspecialchars($recommended['job_title']); ?></h3>
                        <p class="company"><?php echo htmlspecialchars($recommended['company_name']); ?></p>
                        <p class="info">📍 <?php echo htmlspecialchars($recommended['location']); ?></p>
                        <p class="info">💼 <?php echo htmlspecialchars($recommended['employment_type']); ?></p>
                        <ul class="match-reasons">
                            <?php if ($recommended['course_match']): ?><li>Course matches</li><?php endif; ?>
                            <?php if ($recommended['skill_score'] > 0): ?><li>Skills match (<?php echo (int)$recommended['skill_score']; ?>/40)</li><?php endif; ?>
                            <?php if ($recommended['preference_match']): ?><li>Career preference matches</li><?php endif; ?>
                        </ul>
                        <a href="../job_details.php?job_id=<?php echo (int)$recommended['id']; ?>" class="apply-btn">View & Apply</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">No matching jobs yet. Complete your profile or wait for employers to post suitable jobs/OJT.</div>
        <?php endif; ?>
    </section>

    <!-- APPLICATION NOTIFICATIONS -->
    <section class="notification-section">

        <h2 class="section-title">🔔 Application Updates</h2>

        <?php if ($notifications_result->num_rows > 0): ?>

            <?php while ($notice = $notifications_result->fetch_assoc()): ?>

                <?php
                $notice_status = $notice['status'];
                $notice_class = ($notice_status === 'Accepted') ? 'accepted' : 'rejected';
                ?>

                <div class="notification-card <?php echo $notice_class; ?>">

                    <div class="notification-title">
                        Application Update
                    </div>

                    <p class="notification-text">

                        Your application for
                        <strong>
                            <?php echo htmlspecialchars($notice['job_title']); ?>
                        </strong>
                        at
                        <strong>
                            <?php echo htmlspecialchars($notice['company_name']); ?>
                        </strong>

                        has been
                        <strong>
                            <?php echo strtolower(htmlspecialchars($notice_status)); ?>
                        </strong>.

                    </p>

                    <span class="notification-status <?php echo $notice_class; ?>">
                        <?php echo strtoupper(htmlspecialchars($notice_status)); ?>
                    </span>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                No new application updates.
            </div>

        <?php endif; ?>

    </section>

    <h2 class="section-title" id="ojt">Available Jobs & OJT</h2>

    <?php if ($jobs && $jobs->num_rows > 0): ?>

        <div class="jobs-grid">

            <?php while ($job = $jobs->fetch_assoc()): ?>

                <div class="job-card">

                    <span class="badge">
                        <?php echo htmlspecialchars($job['job_type']); ?>
                    </span>

                    <h3>
                        <?php echo htmlspecialchars($job['job_title']); ?>
                    </h3>

                    <p class="company">
                        <?php echo htmlspecialchars($job['company_name']); ?>
                    </p>

                    <p class="info">
                        📍 <?php echo htmlspecialchars($job['location']); ?>
                    </p>

                    <p class="info">
                        💼 <?php echo htmlspecialchars($job['employment_type']); ?>
                    </p>

                    <?php if (!empty($job['salary'])): ?>
                        <p class="info">
                            💰 <?php echo htmlspecialchars($job['salary']); ?>
                        </p>
                    <?php endif; ?>

                    <a
                        href="../job_details.php?job_id=<?php echo (int)$job['id']; ?>"
                        class="apply-btn"
                    >
                        View & Apply
                    </a>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty">
            No jobs or OJT opportunities are currently available.
        </div>

    <?php endif; ?>


    <div class="applications-section" id="applications">

        <h2 class="section-title">My Applications</h2>

        <?php if ($applications_result->num_rows > 0): ?>

            <?php while ($app = $applications_result->fetch_assoc()): ?>

                <div class="application-card">

                    <div class="application-main">

                        <h3>
                            <?php echo htmlspecialchars($app['job_title']); ?>
                        </h3>

                        <p class="application-company">
                            <?php echo htmlspecialchars($app['company_name']); ?>
                        </p>

                        <div class="application-meta">
                            <span>
                                📍 <?php echo htmlspecialchars($app['location']); ?>
                            </span>

                            <span>
                                💼 <?php echo htmlspecialchars($app['employment_type']); ?>
                            </span>

                            <span>
                                <?php echo htmlspecialchars($app['job_type']); ?>
                            </span>
                        </div>

                    </div>

                    <div class="application-side">

                        <?php if ($app['status'] === 'Accepted'): ?>

                            <span class="status accepted">
                                ACCEPTED ✓
                            </span>

                        <?php elseif ($app['status'] === 'Rejected'): ?>

                            <span class="status rejected">
                                REJECTED
                            </span>

                        <?php else: ?>

                            <span class="status pending">
                                PENDING
                            </span>

                        <?php endif; ?>

                        <a
                            href="../application_details.php?application_id=<?php echo (int)$app['application_id']; ?>"
                            class="view-job-btn"
                        >
                            View
                        </a>

                    </div>

                </div><?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                You haven't applied for any jobs or OJT yet.
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>