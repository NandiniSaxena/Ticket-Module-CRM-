<?php
session_start();
require "../config.php";  

$base_path = '/';
if (dirname($_SERVER['SCRIPT_NAME']) !== '/') {
    $base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '\\/') . '/';
}
define('BASE_PATH', $base_path);

// Security
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: " . BASE_PATH . "login.php");
    exit();
}

// Get current admin info
$admin_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

// Handle password change
$success = $error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_pass = trim($_POST['new_password']);
    $confirm_pass = trim($_POST['confirm_password']);

    if ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match!";
    } elseif (strlen($new_pass) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param("si", $hashed, $admin_id);
        $update->execute();
        $success = "Password changed successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
        .sidebar {
            width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0;
            color: white; padding-top: 20px; z-index: 1000; overflow-y: auto;
        }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #0d6efd; }
        .sidebar a {
            padding: 14px 25px; display: block; color: #c9c9c9; font-size: 15px;
            text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #2d3238; color: white; border-left-color: #0d6efd;
        }
        .sidebar .section-title {
            color: #888; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;
            padding: 15px 25px 5px; font-weight: bold;
        }
        .topbar {
            height: 60px; background: #fff; margin-left: 250px; display: flex;
            align-items: center; justify-content: space-between; padding: 0 30px;
            border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 250px); z-index: 999;
        }
        .content { margin-left: 260px; padding: 90px 30px 30px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>

    <a href="<?= BASE_PATH ?>admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>

    <div class="section-title">Ticket Management</div>
    <a href="<?= BASE_PATH ?>admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="<?= BASE_PATH ?>assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>

    <div class="section-title">User Management</div>
    <a href="<?= BASE_PATH ?>manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="<?= BASE_PATH ?>manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>


    <div class="section-title">System</div>
    <a href="<?= BASE_PATH ?>settings.php"><i class="bi bi-gear me-2"></i> Settings</a>
    <a href="<?= BASE_PATH ?>activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="<?= BASE_PATH ?>admin_profile.php" class="active"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="<?= BASE_PATH ?>../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Admin / My Profile</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-primary"><?= htmlspecialchars($_SESSION['first_name'] . " " . $_SESSION['last_name']) ?> (Admin)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark p-0 border-0" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_PATH ?>../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">My Profile</h2>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $success ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $error ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm text-center py-5">
                <i class="bi bi-person-circle fs-1 text-primary mb-3"></i>
                <h4><?= htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']) ?></h4>
                <p class="text-muted"><?= htmlspecialchars($admin['email']) ?></p>
                <span class="badge bg-primary fs-6">Administrator</span>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="bi bi-key"></i> Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Minimum 6 characters">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required minlength="6">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">
                            <i class="bi bi-check2"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$stmt->close();
if (isset($update)) $update->close();
$conn->close();
?>