<?php
session_start();
require "../config.php";
if ($_SESSION['role'] !== 'Admin') exit();

if ($_POST && !empty($_POST['new_password'])) {
    $id = (int)$_POST['user_id'];
    $new = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=? AND role='User'");
    $stmt->bind_param("si", $new, $id);
    $stmt->execute();

    $_SESSION['success'] = "Password changed successfully!";
    header("Location: ../manage_users.php");
}
?>