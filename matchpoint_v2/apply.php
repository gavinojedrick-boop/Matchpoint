<?php
session_start();
include("config.php");

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['job_id'])) {
    die("Job not found.");
}

$job_id = intval($_GET['job_id']);

$stmt = $conn->prepare("SELECT * FROM jobs WHERE id = ? AND status = 'Open'");
$stmt->bind_param("i", $job_id);
$stmt->execute();

$result = $stmt->get_result();
$job = $result->fetch_assoc();

if (!$job) {
    die("Job not found or already closed.");
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Apply - <?php echo htmlspecialchars($job['job_title']); ?></title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f5f7f6;
    margin: 0;
    padding: 40px;
}

.container {
    max-width: 750px;
    margin: auto;
    background: white;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,.08);
}

h1 {
    margin-bottom: 5px;
}

.company {
    color: #0f766e;
    font-weight: bold;
}

.job-info {
    margin: 20px 0;
    padding: 20px;
    background: #f0fdfa;
    border-radius: 10px;
}

label {
    display: block;
    margin-top: 18px;
    margin-bottom: 7px;
    font-weight: bold;
}

input,
textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 8px;
}

textarea {
    min-height: 130px;
    resize: vertical;
}

button {
    margin-top: 25px;
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    background: #0f766e;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #115e59;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #0f766e;
    text-decoration: none;
}

</style>

</head>

<body>

<div class="container">

<a href="index.php" class="back">← Back to Jobs</a>

<h1>
<?php echo htmlspecialchars($job['job_title']); ?>
</h1>

<p class="company">
<?php echo htmlspecialchars($job['company_name']); ?>
</p>

<div class="job-info">

<p>
<strong>Location:</strong>
<?php echo htmlspecialchars($job['location']); ?>
</p>

<p>
<strong>Employment Type:</strong>
<?php echo htmlspecialchars($job['employment_type']); ?>
</p>

<p>
<strong>Salary:</strong>
<?php echo htmlspecialchars($job['salary']); ?>
</p>

<p>
<strong>Description:</strong><br>
<?php echo nl2br(htmlspecialchars($job['description'])); ?>
</p>

</div>

<form action="submit_application.php" method="POST" enctype="multipart/form-data">

<input type="hidden" name="job_id" value="<?php echo $job_id; ?>">

<label>Resume</label>

<input
    type="file"
    name="resume"
    accept=".pdf,.doc,.docx"
    required
>

<label>Cover Letter</label>

<textarea
    name="cover_letter"
    placeholder="Write your cover letter..."
    required
></textarea>

<button type="submit">
    Submit Application
</button>

</form>

</div>

</body>
</html>