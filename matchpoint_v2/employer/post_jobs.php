<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../config.php");


// Check if employer is logged in
if (!isset($_SESSION['id']) || $_SESSION['role'] !== "employer") {
    header("Location: ../login.php");
    exit();
}


if (isset($_POST['post_job'])) {

    $employer_id = $_SESSION['id'];

    $job_title = trim($_POST['job_title'] ?? '');
    $company_name = trim($_POST['company_name'] ?? '');
    $job_type = $_POST['job_type'] ?? 'Job';
    $employment_type = $_POST['employment_type'] ?? 'Full-time';
    $location = trim($_POST['location'] ?? '');
    $salary = trim($_POST['salary'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $course_required = trim($_POST['course_required'] ?? '');
    $skills_required = trim($_POST['skills_required'] ?? '');
    $vacancies = (int)($_POST['vacancies'] ?? 1);
    $deadline = $_POST['deadline'] ?? '';


    // Basic validation
    if ($job_title === '' || $company_name === '' || $description === '') {

        $error = "Please fill in all required fields.";

    } else {

        $sql = "INSERT INTO jobs
        (
            employer_id,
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
            deadline
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";


        $stmt = $conn->prepare($sql);


        if (!$stmt) {

            $error = "Database error: " . $conn->error;

        } else {

            $stmt->bind_param(
                "issssssssssis",
                $employer_id,
                $job_title,
                $company_name,
                $job_type,
                $employment_type,
                $location,
                $salary,
                $description,
                $requirements,
                $course_required,
                $skills_required,
                $vacancies,
                $deadline
            );


            if ($stmt->execute()) {

    header("Location: /matchpoint_v2/employer/dashboard.php?posted=success");
    exit();

} else {

    $error = "Failed to post job: " . $stmt->error;

}

            $stmt->close();
        }
    }
}

?>


<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Post Job / OJT | MatchPoint</title>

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

.back {
    color: white;
    text-decoration: none;
    background: rgba(255,255,255,.15);
    padding: 9px 15px;
    border-radius: 7px;
}

.container {
    max-width: 850px;
    margin: 40px auto;
    padding: 0 20px;
}

.form-card {
    background: white;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 5px 25px rgba(0,0,0,.07);
}

h1 {
    margin-top: 0;
    margin-bottom: 8px;
}

.subtitle {
    color: #666;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input,
select,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 15px;
    font-family: Arial, sans-serif;
}

textarea {
    resize: vertical;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: #0f766e;
}

.row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.required {
    color: #dc2626;
}

.submit-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #0f766e;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 10px;
}

.submit-btn:hover {
    background: #115e59;
}

@media (max-width: 700px) {

    .row {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 15px 20px;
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

    <div class="form-card">

        <h1>Post Job / OJT</h1>

        <p class="subtitle">
            Create a new job or OJT opportunity for students and job seekers.
        </p>


        <?php if (isset($error)): ?>

            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <form method="POST">


            <div class="form-group">

                <label>
                    Job Title <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="job_title"
                    placeholder="e.g. Junior Web Developer"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    Company Name <span class="required">*</span>
                </label>

                <input
                    type="text"
                    name="company_name"
                    placeholder="e.g. ABC Technologies"
                    required
                >

            </div>


            <div class="row">


                <div class="form-group">

                    <label>Job Type</label>

                    <select name="job_type">

                        <option value="Job">
                            Job
                        </option>

                        <option value="OJT">
                            OJT
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>Employment Type</label>

                    <select name="employment_type">

                        <option value="Full-time">
                            Full-time
                        </option>

                        <option value="Part-time">
                            Part-time
                        </option>

                        <option value="Hybrid">
                            Hybrid
                        </option>

                        <option value="Remote">
                            Remote
                        </option>

                        <option value="On-site">
                            On-site
                        </option>

                    </select>

                </div>


            </div>


            <div class="row">


                <div class="form-group">

                    <label>Location</label>

                    <input
                        type="text"
                        name="location"
                        placeholder="e.g. Muntinlupa City"
                    >

                </div>


                <div class="form-group">

                    <label>Salary / Allowance</label>

                    <input
                        type="text"
                        name="salary"
                        placeholder="e.g. ₱25,000/month"
                    >

                </div>


            </div>


            <div class="form-group">

                <label>
                    Description <span class="required">*</span>
                </label>

                <textarea
                    name="description"
                    rows="6"
                    placeholder="Describe the job or OJT opportunity..."
                    required
                ></textarea>

            </div>


            <div class="form-group">

                <label>Requirements</label>

                <textarea
                    name="requirements"
                    rows="5"
                    placeholder="List the qualifications and requirements..."
                ></textarea>

            </div>


            <div class="row">


                <div class="form-group">

                    <label>Required Course</label>

                    <input
                        type="text"
                        name="course_required"
                        placeholder="e.g. BSIT, BSCS"
                    >

                </div>


                <div class="form-group">

                    <label>Required Skills</label>

                    <input
                        type="text"
                        name="skills_required"
                        placeholder="e.g. PHP, MySQL, HTML"
                    >

                </div>


            </div>


            <div class="row">


                <div class="form-group">

                    <label>Vacancies</label>

                    <input
                        type="number"
                        name="vacancies"
                        value="1"
                        min="1"
                    >

                </div>


                <div class="form-group">

                    <label>Application Deadline</label>

                    <input
                        type="date"
                        name="deadline"
                    >

                </div>


            </div>


            <button
                type="submit"
                name="post_job"
                class="submit-btn"
            >
                Post Job / OJT
            </button>


        </form>

    </div>

</div>


</body>

</html>