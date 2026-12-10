<?php
session_start();
include("../config.php");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['id'];

$message = "";
$error = "";

/* Get current user information */
$user_stmt = $conn->prepare("
    SELECT fullname, email
    FROM users
    WHERE id = ?
    LIMIT 1
");

$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();

$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    die("Student account not found.");
}

/* Get existing profile */
$profile_stmt = $conn->prepare("
    SELECT
        course,
        year_level,
        skills,
        experience,
        career_preferences,
        resume_path
    FROM student_profiles
    WHERE user_id = ?
    LIMIT 1
");

$profile_stmt->bind_param("i", $user_id);
$profile_stmt->execute();

$profile_result = $profile_stmt->get_result();
$profile = $profile_result->fetch_assoc();

/* Default values */
$course = $profile['course'] ?? "";
$year_level = $profile['year_level'] ?? "";
$skills = $profile['skills'] ?? "";
$experience = $profile['experience'] ?? "";
$career_preferences = $profile['career_preferences'] ?? "";
$resume_path = $profile['resume_path'] ?? "";


/* Resume upload */
if (isset($_POST['upload_resume'])) {

    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please select a resume file.";
    } else {

        $file = $_FILES['resume'];
        $allowed_extensions = ['pdf', 'doc', 'docx'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $max_size = 5 * 1024 * 1024;

        if (!in_array($extension, $allowed_extensions, true)) {
            $error = "Only PDF, DOC, and DOCX files are allowed.";
        } elseif ($file['size'] > $max_size) {
            $error = "Resume must not exceed 5 MB.";
        } else {

            $upload_dir = __DIR__ . "/../uploads/resumes/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $safe_name = 'resume_' . $user_id . '_' . time() . '.' . $extension;
            $destination = $upload_dir . $safe_name;
            $relative_path = "uploads/resumes/" . $safe_name;

            if (move_uploaded_file($file['tmp_name'], $destination)) {

                if (!empty($resume_path)) {
                    $old_file = __DIR__ . "/../" . $resume_path;
                    if (is_file($old_file)) {
                        @unlink($old_file);
                    }
                }

                $check_profile = $conn->prepare("
                    SELECT id
                    FROM student_profiles
                    WHERE user_id = ?
                    LIMIT 1
                ");
                $check_profile->bind_param("i", $user_id);
                $check_profile->execute();
                $profile_result = $check_profile->get_result();

                if ($profile_result->num_rows > 0) {

                    $resume_stmt = $conn->prepare("
                        UPDATE student_profiles
                        SET resume_path = ?
                        WHERE user_id = ?
                    ");
                    $resume_stmt->bind_param("si", $relative_path, $user_id);

                } else {

                    $resume_stmt = $conn->prepare("
                        INSERT INTO student_profiles
                        (user_id, resume_path)
                        VALUES (?, ?)
                    ");
                    $resume_stmt->bind_param("is", $user_id, $relative_path);
                }

                if ($resume_stmt->execute()) {
                    $resume_path = $relative_path;
                    $message = "Resume uploaded successfully!";
                } else {
                    @unlink($destination);
                    $error = "Resume was uploaded but could not be saved to your profile.";
                }

            } else {
                $error = "Unable to upload the resume. Check the uploads/resumes folder.";
            }
        }
    }
}

/* Save profile */
if (isset($_POST['save_profile'])) {

    $course = trim($_POST['course']);
    $year_level = trim($_POST['year_level']);
    $skills = trim($_POST['skills']);
    $experience = trim($_POST['experience']);
    $career_preferences = trim($_POST['career_preferences']);

    if ($course === "") {
        $error = "Please enter your course.";
    } else {

        /* Check if profile already exists */
        $check_stmt = $conn->prepare("
            SELECT id
            FROM student_profiles
            WHERE user_id = ?
            LIMIT 1
        ");

        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();

        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {

            /* Update existing profile */
            $update_stmt = $conn->prepare("
                UPDATE student_profiles
                SET
                    course = ?,
                    year_level = ?,
                    skills = ?,
                    experience = ?,
                    career_preferences = ?
                WHERE user_id = ?
            ");

            $update_stmt->bind_param(
                "sisssi",
                $course,
                $year_level,
                $skills,
                $experience,
                $career_preferences,
                $user_id
            );

            if ($update_stmt->execute()) {
                $message = "Profile updated successfully!";
            } else {
                $error = "Unable to update profile.";
            }

        } else {

            /* Create new profile */
            $insert_stmt = $conn->prepare("
                INSERT INTO student_profiles
                (
                    user_id,
                    course,
                    year_level,
                    skills,
                    experience,
                    career_preferences
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $insert_stmt->bind_param(
                "isisss",
                $user_id,
                $course,
                $year_level,
                $skills,
                $experience,
                $career_preferences
            );

            if ($insert_stmt->execute()) {
                $message = "Profile saved successfully!";
            } else {
                $error = "Unable to save profile.";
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

<title>My Profile | MatchPoint</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f7f8;
    color: #172033;
}

/* NAVBAR */

.navbar {
    height: 64px;
    background: white;
    border-bottom: 1px solid #e5e7eb;

    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 0 8%;
}

.logo {
    text-decoration: none;
    font-size: 28px;
    font-weight: 800;
    color: #0f766e;
}

.logo span {
    color: #172033;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 28px;
}

.nav-links a {
    text-decoration: none;
    color: #374151;
    font-weight: 600;
}

.nav-links a:hover {
    color: #0f766e;
}

.logout {
    padding: 9px 16px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
}

/* PAGE */

.container {
    width: 90%;
    max-width: 1000px;
    margin: 40px auto;
}

.page-title {
    margin-bottom: 25px;
}

.page-title h1 {
    margin: 0 0 8px;
    font-size: 32px;
}

.page-title p {
    margin: 0;
    color: #6b7280;
}

/* CARD */

.card {
    background: white;
    border-radius: 16px;
    padding: 30px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
}

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.full {
    grid-column: 1 / -1;
}

label {
    font-weight: 700;
    margin-bottom: 8px;
}

input,
textarea {
    width: 100%;
    padding: 12px 14px;

    border: 1px solid #d1d5db;
    border-radius: 8px;

    font-size: 15px;
    font-family: Arial, sans-serif;
}

input:focus,
textarea:focus {
    outline: none;
    border-color: #0f766e;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

/* READ ONLY */

.readonly {
    background: #f3f4f6;
    color: #6b7280;
}

/* BUTTON */

.save-btn {
    margin-top: 25px;

    background: #0f766e;
    color: white;

    border: none;
    border-radius: 9px;

    padding: 13px 25px;

    font-size: 16px;
    font-weight: 700;

    cursor: pointer;
}

.save-btn:hover {
    background: #115e59;
}

/* MESSAGE */

.success {
    background: #dcfce7;
    color: #166534;

    padding: 13px 15px;
    border-radius: 8px;

    margin-bottom: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;

    padding: 13px 15px;
    border-radius: 8px;

    margin-bottom: 20px;
}

/* PROFILE COMPLETION */

.info-box {
    margin-top: 25px;

    background: #f0fdfa;
    border: 1px solid #ccfbf1;

    padding: 18px;
    border-radius: 10px;

    color: #115e59;
}

@media (max-width: 750px) {

    .navbar {
        padding: 0 4%;
    }

    .nav-links {
        gap: 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
    }
}

</style>

</head>

<body>


<!-- NAVBAR -->

<nav class="navbar">

    <a href="dashboard.php" class="logo">
        Match<span>Point</span>
    </a>

    <div class="nav-links">

        <a href="dashboard.php">
            Find Jobs
        </a>

        <a href="dashboard.php">
            My Applications
        </a>

        <a href="profile.php">
            My Profile
        </a>

        <a href="../logout.php" class="logout">
            Logout
        </a>

    </div>

</nav>


<!-- CONTENT -->

<div class="container">


    <div class="page-title">

        <h1>
            My Profile
        </h1>

        <p>
            Complete your profile to improve job and OJT matching.
        </p>

    </div>


    <div class="card">


        <?php if ($message): ?>

            <div class="success">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <form method="POST" enctype="multipart/form-data">


            <div class="form-grid">


                <!-- NAME -->

                <div class="form-group">

                    <label>
                        Full Name
                    </label>

                    <input
                        type="text"
                        value="<?php echo htmlspecialchars($user['fullname']); ?>"
                        class="readonly"
                        readonly
                    >

                </div>


                <!-- EMAIL -->

                <div class="form-group">

                    <label>
                        Email
                    </label>

                    <input
                        type="email"
                        value="<?php echo htmlspecialchars($user['email']); ?>"
                        class="readonly"
                        readonly
                    >

                </div>


                <!-- COURSE -->

                <div class="form-group">

                    <label>
                        Course *
                    </label>

                    <input
                        type="text"
                        name="course"
                        placeholder="Example: BSIT"
                        value="<?php echo htmlspecialchars($course); ?>"
                        required
                    >

                </div>


                <!-- YEAR -->

                <div class="form-group">

                    <label>
                        Year Level
                    </label>

                    <input
                        type="number"
                        name="year_level"
                        min="1"
                        max="6"
                        placeholder="Example: 3"
                        value="<?php echo htmlspecialchars($year_level); ?>"
                    >

                </div>


                <!-- SKILLS -->

                <div class="form-group full">

                    <label>
                        Skills
                    </label>

                    <textarea
                        name="skills"
                        placeholder="Example: HTML, CSS, PHP, MySQL, JavaScript"
                    ><?php echo htmlspecialchars($skills); ?></textarea>

                </div>


                <!-- EXPERIENCE -->

                <div class="form-group full">

                    <label>
                        Experience
                    </label>

                    <textarea
                        name="experience"
                        placeholder="Describe your work, school, project, or volunteer experience."
                    ><?php echo htmlspecialchars($experience); ?></textarea>

                </div>


                <!-- CAREER PREFERENCES -->

                <div class="form-group full">

                    <label>
                        Career Preferences
                    </label>

                    <textarea
                        name="career_preferences"
                        placeholder="Example: Web development, software development, IT support, UI/UX"
                    ><?php echo htmlspecialchars($career_preferences); ?></textarea>

                </div>


            </div>



            <!-- RESUME -->

            <div class="form-group full">

                <label>
                    Resume
                </label>

                <input
                    type="file"
                    name="resume"
                    accept=".pdf,.doc,.docx"
                >

                <small style="margin-top:8px;color:#6b7280;">
                    Accepted formats: PDF, DOC, DOCX. Maximum size: 5 MB.
                </small>

                <?php if (!empty($resume_path)): ?>

                    <div style="margin-top:12px;">

                        <strong>Current Resume:</strong>

                        <a
                            href="../<?php echo htmlspecialchars($resume_path); ?>"
                            target="_blank"
                            style="color:#0f766e;font-weight:700;margin-left:8px;"
                        >
                            View Resume
                        </a>

                    </div>

                <?php endif; ?>

                <button
                    type="submit"
                    name="upload_resume"
                    class="save-btn"
                    style="margin-top:15px;"
                >
                    Upload Resume
                </button>

            </div>

            <button
                type="submit"
                name="save_profile"
                class="save-btn"
            >
                Save Profile
            </button>


        </form>


        <div class="info-box">

            <strong>Why complete your profile?</strong>

            <br><br>

            Your course, skills, experience, and career preferences
            can be used by MatchPoint to help identify job and OJT
            opportunities that may be suitable for you.

        </div>


    </div>


</div>

</body>

</html>