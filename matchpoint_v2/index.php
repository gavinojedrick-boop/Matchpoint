<?php
include("config.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Latest employer-posted jobs */
$query = mysqli_query(
    $conn,
    "SELECT * FROM jobs WHERE status='Open' ORDER BY created_at DESC LIMIT 6"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>MatchPoint | Find Jobs & OJT</title>

<link rel="stylesheet" href="assets/css/style.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: #f8fafc;
    color: #111827;
}

/* HEADER */
.mp-header {
    background: #ffffff;
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 0;
    z-index: 100;
}

.mp-nav {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 30px;
    display: flex;
    align-items: center;
    gap: 42px;
}

.mp-logo {
    text-decoration: none;
    font-size: 25px;
    font-weight: 800;
    color: #0f766e;
}

.mp-logo span {
    color: #111827;
}

.mp-links {
    display: flex;
    align-items: center;
    gap: 28px;
}

.mp-links a {
    text-decoration: none;
    color: #374151;
    font-size: 14px;
    font-weight: 600;
}

.mp-links a:hover,
.mp-links a.active {
    color: #0f766e;
}

.mp-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.mp-login {
    text-decoration: none;
    color: #0f766e;
    font-weight: 600;
    font-size: 14px;
    padding: 9px 14px;
}

.mp-register {
    text-decoration: none;
    color: white;
    background: #0f766e;
    padding: 10px 17px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
}

.mp-register:hover {
    background: #115e59;
}

/* HERO */
.mp-hero {
    background: #0f766e;
    min-height: 430px;
    color: white;
}

.mp-hero-inner {
    max-width: 1200px;
    min-height: 430px;
    margin: auto;
    padding: 55px 24px;

    display: grid;
    grid-template-columns: 1.1fr .9fr;
    align-items: center;
    gap: 45px;
}

.mp-hero-text h1 {
    font-size: 46px;
    line-height: 1.15;
    margin: 0 0 18px;
    font-weight: 800;
}

.mp-hero-text p {
    max-width: 620px;
    margin: 0 0 28px;
    color: #d1fae5;
    font-size: 16px;
    line-height: 1.7;
}

.mp-search {
    background: white;
    border-radius: 11px;
    padding: 8px;

    display: flex;
    gap: 8px;
    max-width: 700px;
}

.mp-search-field {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 10px;
}

.mp-search-field input {
    width: 100%;
    border: 0;
    outline: 0;
    padding: 13px 5px;
    font-family: inherit;
    font-size: 14px;
}

.mp-search button {
    border: 0;
    background: #115e59;
    color: white;
    padding: 0 25px;
    border-radius: 8px;
    font-family: inherit;
    font-weight: 700;
    cursor: pointer;
}

.mp-search button:hover {
    background: #134e4a;
}

.mp-hero-image {
    display: flex;
    justify-content: center;
    align-items: center;
}

.mp-hero-image img {
    width: 100%;
    max-width: 440px;
    height: auto;
    object-fit: contain;
}

/* STATS */
.mp-stats {
    max-width: 1050px;
    margin: -35px auto 55px;
    padding: 0 20px;

    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    position: relative;
}

.mp-stat {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 7px 20px rgba(0,0,0,.06);
}

.mp-stat h2 {
    margin: 0;
    color: #0f766e;
    font-size: 25px;
}

.mp-stat p {
    margin: 4px 0 0;
    color: #6b7280;
    font-size: 13px;
}

/* SECTIONS */
.mp-section {
    max-width: 1200px;
    margin: 0 auto 60px;
    padding: 0 24px;
}

.mp-section-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.mp-section-head h2 {
    margin: 0;
    font-size: 25px;
}

.mp-section-head a {
    color: #0f766e;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
}

.mp-card-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

.mp-job-card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 22px;

    min-height: 285px;

    display: flex;
    flex-direction: column;

    transition: .2s ease;
}

.mp-job-card:hover {
    transform: translateY(-3px);
    border-color: #99f6e4;
    box-shadow: 0 10px 25px rgba(0,0,0,.08);
}

.mp-badge {
    display: inline-block;
    width: fit-content;
    background: #ccfbf1;
    color: #0f766e;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    margin-bottom: 12px;
}

.mp-job-card h3 {
    margin: 0 0 7px;
    font-size: 19px;
}

.mp-company {
    color: #0f766e;
    font-weight: 700;
    margin: 0 0 14px;
}

.mp-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.mp-tag {
    background: #f3f4f6;
    color: #4b5563;
    padding: 5px 9px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.mp-location {
    color: #6b7280;
    font-size: 13px;
    margin: 14px 0;
}

.mp-apply {
    margin-top: auto;
    display: block;
    text-align: center;
    text-decoration: none;
    background: #0f766e;
    color: white;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
}

.mp-apply:hover {
    background: #115e59;
}

.mp-empty {
    background: white;
    border: 1px solid #e5e7eb;
    padding: 25px;
    border-radius: 12px;
    color: #6b7280;
}

/* SMART MATCHING */
.mp-matching {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    padding: 28px;
    margin-bottom: 60px;
}

.mp-matching-head {
    text-align: center;
    max-width: 720px;
    margin: 0 auto 25px;
}

.mp-matching-head h2 {
    margin: 0 0 8px;
    font-size: 26px;
}

.mp-matching-head p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.mp-method-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.mp-method {
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
}

.mp-method-icon {
    font-size: 25px;
    margin-bottom: 10px;
}

.mp-method h3 {
    margin: 0 0 7px;
    font-size: 17px;
}

.mp-method p {
    margin: 0;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.6;
}

.mp-capstone-note {
    margin-top: 18px;
    padding: 12px 15px;
    border-left: 4px solid #0f766e;
    background: #f0fdfa;
    color: #134e4a;
    font-size: 13px;
}


/* HOW MATCHPOINT WORKS */
.mp-how-section {
    max-width: 1200px;
    margin: 0 auto 70px;
    padding: 0 24px;
}

.mp-how-header {
    text-align: center;
    margin-bottom: 32px;
}

.mp-how-header h2 {
    margin: 0 0 8px;
    font-size: 27px;
    color: #111827;
}

.mp-how-header p {
    margin: 0 auto;
    max-width: 680px;
    color: #6b7280;
    font-size: 14px;
    line-height: 1.7;
}

.mp-how-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    position: relative;
}

.mp-how-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    padding: 28px 24px;
    text-align: center;
    box-shadow: 0 5px 18px rgba(0,0,0,.05);
}

.mp-how-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    margin-bottom: 14px;
    border-radius: 50%;
    background: #ccfbf1;
    color: #0f766e;
    font-size: 12px;
    font-weight: 800;
}

.mp-how-icon {
    font-size: 32px;
    margin-bottom: 10px;
}

.mp-how-card h3 {
    margin: 0 0 8px;
    font-size: 18px;
    color: #111827;
}

.mp-how-card p {
    margin: 0;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.7;
}

/* RESPONSIVE */
@media (max-width: 900px) {

    .mp-how-grid {
        grid-template-columns: 1fr;
    }

    .mp-links {
        display: none;
    }

    .mp-hero-inner {
        grid-template-columns: 1fr;
        text-align: center;
    }

    .mp-hero-text p,
    .mp-search {
        margin-left: auto;
        margin-right: auto;
    }

    .mp-hero-image img {
        max-width: 350px;
    }

    .mp-card-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 650px) {
    .mp-nav {
        padding: 12px 18px;
        height: auto;
    }

    .mp-hero-text h1 {
        font-size: 34px;
    }

    .mp-search {
        flex-direction: column;
        padding: 10px;
    }

    .mp-search-field {
        border: 1px solid #e5e7eb;
        border-radius: 7px;
    }

    .mp-search button {
        padding: 13px;
    }

    .mp-stats {
        grid-template-columns: repeat(2, 1fr);
        margin-top: -20px;
    }

    .mp-card-grid {
        grid-template-columns: 1fr;
    }

    .mp-actions .mp-login {
        display: none;
    }
}
</style>
</head>

<body>

<header class="mp-header">

    <div class="mp-nav">

        <a href="index.php" class="mp-logo">
            Match<span>Point</span>
        </a>

        <nav class="mp-links">
            <a href="index.php" class="active">Home</a>
            <a href="#jobs">Jobs</a>
            <a href="#ojt">OJT</a>
            <a href="login.php">For Employers</a>
        </nav>

        <div class="mp-actions">
            <a href="login.php" class="mp-login">Login</a>
            <a href="register.php" class="mp-register">Register</a>
        </div>

    </div>

</header>


<section class="mp-hero">

    <div class="mp-hero-inner">

        <div class="mp-hero-text">

            <h1>
                Find the right job.
                Based on your profile and skills.
            </h1>

            <p>
                MatchPoint connects students with jobs and OJT opportunities using
                profile-based matching, skills, course, and career information.
            </p>

            <form action="jobs.php" method="GET" class="mp-search">

                <div class="mp-search-field">
                    🔎
                    <input
                        type="text"
                        name="keyword"
                        placeholder="Job title, skills, or company"
                    >
                </div>

                <div class="mp-search-field">
                    📍
                    <input
                        type="text"
                        name="location"
                        placeholder="Location"
                    >
                </div>

                <button type="submit">
                    Search
                </button>

            </form>

        </div>

        <div class="mp-hero-image">
            <img src="assets/images/hero.png" alt="Find jobs and OJT opportunities">
        </div>

    </div>

</section>


<section class="mp-stats">

    <div class="mp-stat">
        <h2>1,500+</h2>
        <p>Students</p>
    </div>

    <div class="mp-stat">
        <h2>200+</h2>
        <p>Employers</p>
    </div>

    <div class="mp-stat">
        <h2>350+</h2>
        <p>Job Opportunities</p>
    </div>

    <div class="mp-stat">
        <h2>120+</h2>
        <p>OJT Opportunities</p>
    </div>

</section>


<section class="mp-section">

    <div class="mp-matching">

        <div class="mp-matching-head">
            <h2>Smart Employment Matching System</h2>
            <p>
                MatchPoint is designed around your capstone concept: matching opportunities
                to user profiles instead of relying only on job-title keywords.
            </p>
        </div>

        <div class="mp-method-grid">

            <div class="mp-method">
                <div class="mp-method-icon">🎓</div>
                <h3>Profile-Based Matching</h3>
                <p>
                    Student course, education background, skills, and preferences can be used
                    as the basis for finding relevant opportunities.
                </p>
            </div>

            <div class="mp-method">
                <div class="mp-method-icon">🧩</div>
                <h3>Skills & Course Fit</h3>
                <p>
                    Required skills and course-related information help identify opportunities
                    that are relevant to a student's background.
                </p>
            </div>

            <div class="mp-method">
                <div class="mp-method-icon">🎯</div>
                <h3>Recommended Opportunities</h3>
                <p>
                    Relevant jobs and OJT openings are presented first so students can focus
                    on opportunities that fit their profile.
                </p>
            </div>

        </div>

        <div class="mp-capstone-note">
            <strong>Capstone Title:</strong> Development of a Smart Employment Matching System Using Hybrid Data Mining Techniques Based on User Profile
        </div>

    </div>

</section>

<section class="mp-section" id="jobs">

    <div class="mp-section-head">
        <h2>Latest Job Openings</h2>
        <a href="jobs.php">View All Jobs →</a>
    </div>

    <?php if ($query && mysqli_num_rows($query) > 0): ?>

        <div class="mp-card-grid">

            <?php while ($job = mysqli_fetch_assoc($query)): ?>

                <article class="mp-job-card">

                    <span class="mp-badge">
                        JOB
                    </span>

                    <h3>
                        <?php echo htmlspecialchars($job['job_title']); ?>
                    </h3>

                    <p class="mp-company">
                        <?php echo htmlspecialchars($job['company_name']); ?>
                    </p>

                    <div class="mp-tags">

                        <span class="mp-tag">
                            <?php echo htmlspecialchars($job['employment_type']); ?>
                        </span>

                        <?php if (!empty($job['salary'])): ?>
                            <span class="mp-tag">
                                <?php echo htmlspecialchars($job['salary']); ?>
                            </span>
                        <?php endif; ?>

                    </div>

                    <p class="mp-location">
                        📍 <?php echo htmlspecialchars($job['location']); ?>
                    </p>

                    <a
                        href="login.php"
                        class="mp-apply"
                    >
                        View & Apply
                    </a>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="mp-empty">
            No job openings are available right now.
        </div>

    <?php endif; ?>

</section>



<section class="mp-how-section">

    <div class="mp-how-header">
        <h2>How MatchPoint Works</h2>
        <p>
            MatchPoint helps students discover opportunities by connecting
            their profile, skills, and course with available jobs and OJT opportunities.
        </p>
    </div>

    <div class="mp-how-grid">

        <article class="mp-how-card">
            <div class="mp-how-number">01</div>

            <div class="mp-how-icon">👤</div>

            <h3>Create Your Profile</h3>

            <p>
                Build your profile with your course, education,
                skills, and other relevant information.
            </p>
        </article>

        <article class="mp-how-card">
            <div class="mp-how-number">02</div>

            <div class="mp-how-icon">🎯</div>

            <h3>Find Matching Opportunities</h3>

            <p>
                Explore jobs and OJT opportunities that can be
                compared with your profile and requirements.
            </p>
        </article>

        <article class="mp-how-card">
            <div class="mp-how-number">03</div>

            <div class="mp-how-icon">💼</div>

            <h3>Apply for an Opportunity</h3>

            <p>
                Review the opportunity details and submit your
                application to the employer.
            </p>
        </article>

    </div>

</section>

<section class="mp-section" id="ojt">

    <div class="mp-section-head">
        <h2>Featured OJT Opportunities</h2>
        <a href="ojt.php">View All OJT →</a>
    </div>

    <div class="mp-card-grid">

        <article class="mp-job-card">

            <span class="mp-badge">
                OJT
            </span>

            <h3>IT Support Intern</h3>

            <p class="mp-company">
                City Hall ICT Office
            </p>

            <div class="mp-tags">
                <span class="mp-tag">BSIT</span>
                <span class="mp-tag">Technical Support</span>
            </div>

            <p class="mp-location">
                📍 Muntinlupa
            </p>

            <a href="login.php" class="mp-apply">
                View & Apply
            </a>

        </article>


        <article class="mp-job-card">

            <span class="mp-badge">
                OJT
            </span>

            <h3>Software Developer Intern</h3>

            <p class="mp-company">
                NextGen Solutions
            </p>

            <div class="mp-tags">
                <span class="mp-tag">Programming</span>
                <span class="mp-tag">BSCS</span>
            </div>

            <p class="mp-location">
                📍 Pasig
            </p>

            <a href="login.php" class="mp-apply">
                View & Apply
            </a>

        </article>


        <article class="mp-job-card">

            <span class="mp-badge">
                OJT
            </span>

            <h3>Network Intern</h3>

            <p class="mp-company">
                CloudNet Inc.
            </p>

            <div class="mp-tags">
                <span class="mp-tag">Networking</span>
                <span class="mp-tag">BSIT</span>
            </div>

            <p class="mp-location">
                📍 Quezon City
            </p>

            <a href="login.php" class="mp-apply">
                View & Apply
            </a>

        </article>

    </div>

</section>

</body>
</html>