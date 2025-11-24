<?php
session_start();
require_once "config.php";

// Always refresh user data from database on every page load
if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    
    $stmt = $conn->prepare("SELECT role, first_name, last_name, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        // Update session with fresh data
        $_SESSION['role']       = $user['role'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name']  = $user['last_name'];
        $_SESSION['email']      = $user['email'];
    } else {
        // Invalid session — force logout
        session_destroy();
        header("Location: login.php");
        exit();
    }
    $stmt->close();
}
?>