<?php

session_start();
include("config.php");

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['id'];
$job_id = intval($_POST['job_id'] ?? 0);
$cover_letter = trim($_POST['cover_letter'] ?? '');

if ($job_id <= 0) {
    die("Invalid job.");
}

if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    die("Please upload your resume.");
}


/* Check if the job exists */

$stmt = $conn->prepare(
    "SELECT id FROM jobs WHERE id = ? AND status = 'Open'"
);

$stmt->bind_param("i", $job_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Job not found or already closed.");
}


/* Prevent duplicate application */

$stmt = $conn->prepare(
    "SELECT id FROM applications
     WHERE job_id = ? AND student_id = ?"
);

$stmt->bind_param("ii", $job_id, $student_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    die("You have already applied for this job.");
}


/* Resume validation */

$file = $_FILES['resume'];

$allowed_extensions = ['pdf', 'doc', 'docx'];

$extension = strtolower(
    pathinfo($file['name'], PATHINFO_EXTENSION)
);

if (!in_array($extension, $allowed_extensions, true)) {
    die("Only PDF, DOC, and DOCX files are allowed.");
}


/* Limit file size to 5 MB */

if ($file['size'] > 5 * 1024 * 1024) {
    die("Resume must not exceed 5 MB.");
}


/* Create uploads folder if it does not exist */

$upload_dir = __DIR__ . "/uploads/resumes/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}


/* Generate unique filename */

$new_filename =
    "resume_" .
    $student_id . "_" .
    $job_id . "_" .
    time() . "." .
    $extension;

$file_path = $upload_dir . $new_filename;


/* Move uploaded resume */

if (!move_uploaded_file($file['tmp_name'], $file_path)) {
    die("Failed to upload resume.");
}


/* Save application */

$relative_path = "uploads/resumes/" . $new_filename;

$stmt = $conn->prepare(
    "INSERT INTO applications
    (job_id, student_id, resume, cover_letter, status)
    VALUES (?, ?, ?, ?, 'Pending')"
);

$stmt->bind_param(
    "iiss",
    $job_id,
    $student_id,
    $relative_path,
    $cover_letter
);

if ($stmt->execute()) {

    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <title>Application Submitted</title>

        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f5f7f6;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
            }

            .success-box {
                background: white;
                padding: 40px;
                border-radius: 15px;
                text-align: center;
                box-shadow: 0 8px 25px rgba(0,0,0,.08);
                max-width: 500px;
            }

            h1 {
                color: #0f766e;
            }

            a {
                display: inline-block;
                margin-top: 20px;
                padding: 11px 20px;
                background: #0f766e;
                color: white;
                text-decoration: none;
                border-radius: 8px;
            }
        </style>
    </head>

    <body>

        <div class='success-box'>

            <h1>Application Submitted!</h1>

            <p>
                Your application has been successfully sent
                to the employer.
            </p>

            <p>
                Status: <strong>Pending</strong>
            </p>

            <a href='index.php'>
                Back to Jobs
            </a>

        </div>

    </body>
    </html>
    ";

} else {

    /* Delete uploaded resume if database insert failed */

    if (file_exists($file_path)) {
        unlink($file_path);
    }

    die("Failed to save application.");
}

?>