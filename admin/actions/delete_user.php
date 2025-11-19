<?php
session_start();
require "../config.php";
if ($_SESSION['role'] !== 'Admin') exit();

if ($_POST) {
    $id = (int)$_POST['user_id'];

    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='User'");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $conn->query("UPDATE tickets SET requester_id = NULL WHERE requester_id = $id");

    $_SESSION['success'] = "User deleted successfully!";
    header("Location: ../manage_users.php");
}
?>