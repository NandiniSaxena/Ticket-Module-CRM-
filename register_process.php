<?php
session_start();
require "../config.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

$first_name = trim($_POST['first_name']);
$last_name  = trim($_POST['last_name']);
$email      = trim($_POST['email']);
$password   = $_POST['password'];

if (empty($first_name) || empty($last_name) |S| empty($email) || empty($password)) {
    die("<script>alert('All fields required!'); window.location='register.php';</script>");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("<script>alert('Invalid email!'); window.location='register.php';</script>");
}
if (strlen($password) < 6) {
    die("<script>alert('Password must be 6+ chars!'); window.location='register.php';</script>");
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    die("<script>alert('Email already registered!'); window.location='register.php';</script>");
}
$stmt->close();

$hashed = password_hash($password, PASSWORD_BCRYPT);
$stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, created_at) VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param("ssss", $first_name, $last_name, $email, $hashed);

if ($stmt->execute()) {
  
    $_SESSION['user_id']     = $conn->insert_id;
    $_SESSION['first_name']  = $first_name;
    $_SESSION['last_name']   = $last_name;
    $_SESSION['email']       = $email;

    $stmt->close();
    $conn->close();

    header("Location: user/dashboard.php");
    exit();
} else {
    die("<script>alert('Registration failed!'); window.location='register.php';</script>");
}
?>