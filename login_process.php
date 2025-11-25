<?php
session_start();
require "config.php"; // DB connection

//  Admin account (auto-create if missing)
$admin_email = "admin@gmail.com";
$admin_password = "admin123";
$admin_role = "Admin";

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND role = 'Admin'");
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {

    $hashed = password_hash($admin_password, PASSWORD_DEFAULT);
    $first = "Super";
    $last  = "Admin";

    $insert = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role) 
                              VALUES (?, ?, ?, ?, ?)");
    $insert->bind_param("sssss", $first, $last, $admin_email, $hashed, $admin_role);
    $insert->execute();
    $insert->close();
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Invalid email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid email format!'); window.history.back();</script>";
        exit;
    }

    // Check user exists
    $stmt = $conn->prepare("SELECT id, first_name, last_name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 0) {
        echo "<script>alert('Email not registered!'); window.history.back();</script>";
        exit;
    }

    $stmt->bind_result($id, $first, $last, $hashed_password, $role);
    $stmt->fetch();

    // Wrong Password
    if (!password_verify($password, $hashed_password)) {
        echo "<script>alert('Incorrect password!'); window.history.back();</script>";
        exit;
    }

    // Successful login, Store in session
    $_SESSION['user_id']     = $id;
    $_SESSION['first_name']  = $first;
    $_SESSION['last_name']   = $last;
    $_SESSION['email']       = $email;
    $_SESSION['role']        = $role;

    // Role redirects
    if ($role === "Admin") {
        header("Location: admin/admin_dashboard.php");
    } elseif ($role === "Assignee") {
        header("Location: assignee/assignee_dashboard.php");
    } else {
        header("Location: user/dashboard.php");
    }
    exit;

} else {
    header("Location: login.php");
    exit;
}
?>
