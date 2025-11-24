<?php
session_start();
require "config.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit();
}

$first_name = trim($_POST['first_name']);
$last_name  = trim($_POST['last_name']);
$email      = trim($_POST['email']);
$password   = trim($_POST['password']);

// VALIDATION SECTION
if ($first_name === "" || $last_name === "" || $email === "" || $password === "") {
    echo "<script>alert('All fields are required!'); window.location='register.php';</script>";
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "<script>alert('Invalid email format!'); window.location='register.php';</script>";
    exit();
}

if (strlen($password) < 6) {
    echo "<script>alert('Password must be at least 6 characters!'); window.location='register.php';</script>";
    exit();
}

// CHECK IF EMAIL ALREADY EXISTS
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo "<script>alert('This email is already registered! Please use another.'); window.location='register.php';</script>";
    exit();
}
$stmt->close();

// REGISTER USER
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare("
    INSERT INTO users (first_name, last_name, email, password, created_at) 
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->bind_param("ssss", $first_name, $last_name, $email, $hashedPassword);

if ($stmt->execute()) {

    // CREATE SESSION FOR USER
    $_SESSION['user_id'] = $conn->insert_id;
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;
    $_SESSION['email'] = $email;

    echo "<script>alert('Registration Successful! Redirecting...'); window.location='user/dashboard.php';</script>";
    exit();

} else {
    echo "<script>alert('Registration failed! Try again.'); window.location='register.php';</script>";
    exit();
}

?>
