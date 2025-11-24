<?php
session_start();
require "../config.php";

// Disable caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch latest user info from DB
$stmt = $conn->prepare("SELECT first_name, last_name, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    // User deleted
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

$stmt->bind_result($first_name, $last_name, $email, $role);
$stmt->fetch();

// Redirect based on current role
if ($role !== 'Admin') {
    // If role changed from Admin -> User
    header("Location: ../user/dashboard.php");
    exit();
}

// Update session values to latest DB info
$_SESSION['first_name'] = $first_name;
$_SESSION['last_name'] = $last_name;
$_SESSION['email'] = $email;
$_SESSION['role'] = $role;

$stmt->close();


$current_admin_id = $_SESSION['user_id'];
$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];

$success = $error = "";

/* PROMOTE USER TO ADMIN - TICKETS DELETED 100% */
if ($_POST && isset($_POST['make_admin'])) {
    $user_id = (int)$_POST['user_id'];

    if ($user_id == $current_admin_id) {
        $error = "You cannot change your own role!";
    } else {
        $check = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $check->bind_param("i", $user_id);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows == 0) {
            $error = "User not found.";
        } else {
            $old_role = $res->fetch_assoc()['role'];

            // Promote to Admin
            $stmt = $conn->prepare("UPDATE users SET role = 'Admin', department = NULL WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();

            $deleted = 0;
            $unassigned = 0;

            if ($old_role == 'user') {
                $del = $conn->prepare("DELETE FROM tickets WHERE requester_id = ?");
                $del->bind_param("i", $user_id);
                $del->execute();
                $deleted = $del->affected_rows;
                $del->close();
            }

            if ($old_role == 'assignee') {
                $un = $conn->prepare("UPDATE tickets SET assignee_id = NULL, assigned_at = NULL WHERE assignee_id = ?");
                $un->bind_param("i", $user_id);
                $un->execute();
                $unassigned = $un->affected_rows;
                $un->close();
            }

            $success = "User promoted to <strong>Administrator</strong>!<br>";
            if ($deleted) $success .= "Deleted <strong>$deleted</strong> ticket(s). ";
            if ($unassigned) $success .= "Unassigned <strong>$unassigned</strong> ticket(s).";

            header("Location: create_admin.php");
            exit();
        }
        $check->close();
    }
}

if ($_POST && isset($_POST['create_admin'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'] ?: bin2hex(random_bytes(8));

    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email.";
    } elseif (strlen($password) < 6) {
        $error = "Password too short.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role, created_at) VALUES (?, ?, ?, ?, 'Admin', NOW())");
        $stmt->bind_param("ssss", $first_name, $last_name, $email, $hashed);

        if ($stmt->execute()) {
            $success = "New Admin created!<br>Name: <strong>$first_name $last_name</strong><br>Email: <strong>$email</strong><br>Password: <strong>$password</strong>";
        } else {
            $error = "Email already exists.";
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT id, first_name, last_name, email, role, department FROM users WHERE role IN ('User', 'Assignee') ORDER BY first_name");
$stmt->execute();
$non_admins = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Administrator - Admin Panel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
        .sidebar { width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0; color: white; padding-top: 20px; z-index: 1000; overflow-y: auto; }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #0d6efd; }
        .sidebar a { padding: 14px 25px; display: block; color: #c9c9c9; font-size: 15px; text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #2d3238; color: white; border-left-color: #0d6efd; }
        .topbar { height: 60px; background: #fff; margin-left: 250px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 250px); z-index: 999; }
        .content { margin-left: 260px; padding: 90px 30px 30px; }
        .card-header { background: linear-gradient(135deg, #dc3545, #c82333); color: white; }
        .btn-promote { background: #dc3545; border: none; }
        .btn-promote:hover { background: #c82333; }
        .btn-create-admin { background: linear-gradient(135deg, #dc3545, #c82333); border: none; padding: 14px 50px; border-radius: 50px; font-weight: bold; }
        .btn-create-admin:hover { background: linear-gradient(135deg, #c82333, #b21f2d); transform: translateY(-2px); }
    </style>
</head>
<body>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>