<?php
session_start();
include("../config.php");

if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'employer') {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

$application_id = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
$status = $_POST['status'] ?? '';

if ($application_id <= 0 || !in_array($status, ['Accepted', 'Rejected'], true)) {
    header("Location: dashboard.php");
    exit();
}

$employer_id = (int)$_SESSION['id'];

/* Make sure this application belongs to a job posted by this employer. */
$stmt = $conn->prepare("
    UPDATE applications a
    INNER JOIN jobs j ON a.job_id = j.id
    SET a.status = ?
    WHERE a.id = ? AND j.employer_id = ?
");

$stmt->bind_param("sii", $status, $application_id, $employer_id);
$stmt->execute();

$stmt->close();

header("Location: dashboard.php");
exit();
?>