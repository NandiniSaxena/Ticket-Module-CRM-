<?php
session_start();
require "../config.php";
if ($_SESSION['role'] !== 'Admin') exit();

if ($_POST) {
    $id = (int)$_POST['user_id'];
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=? WHERE id=? AND role='User'");
    $stmt->bind_param("sssi", $first, $last, $email, $id);
    $stmt->execute();

    $_SESSION['success'] = "User updated successfully!";
    header("Location: ../manage_users.php");
}
?>