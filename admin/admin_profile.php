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
    header("Location: " . BASE_PATH . "../login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);

$message = '';

/* --------------------------
   FORM SUBMISSION HANDLING
--------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    /* --------------------------
       VALIDATION
    --------------------------- */

    // Name validation
    if (!preg_match("/^[a-zA-Z ]+$/", $first_name)) {
        $message = '<div class="alert alert-danger">First name must contain only letters.</div>';
    } elseif (!preg_match("/^[a-zA-Z ]+$/", $last_name)) {
        $message = '<div class="alert alert-danger">Last name must contain only letters.</div>';
    }
    // Email validation
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-danger">Invalid email format.</div>';
    }
    // Check if email already exists in DB (except for own account)
    else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stmt->bind_param("si", $email, $admin_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = '<div class="alert alert-danger">Email already exists. Choose another one.</div>';
        }
        $stmt->close();
    }

    // Password validation
    if (empty($message)) {
        if (!empty($password)) {
            if (strlen($password) < 6) {
                $message = '<div class="alert alert-danger">Password must be at least 6 characters long.</div>';
            } elseif ($password !== $confirm_password) {
                $message = '<div class="alert alert-danger">Passwords do not match!</div>';
            }
        }
    }

    /* --------------------------
       UPDATE IF VALID
    --------------------------- */
    if (empty($message)) {

        $update_query = "UPDATE users SET first_name = ?, last_name = ?, email = ?";
        $params = [$first_name, $last_name, $email];
        $types = "sss";

        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $update_query .= ", password = ?";
            $params[] = $hashed_password;
            $types .= "s";
        }

        $update_query .= " WHERE id = ? AND role = 'Admin'";
        $params[] = $admin_id;
        $types .= "i";

        $stmt = $conn->prepare($update_query);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['email'] = $email;

            $adminName = trim($first_name . " " . $last_name);

            $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Profile updated successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> Error updating profile.</div>';
        }

        $stmt->close();
    }
}

/* --------------------------
   FETCH ADMIN DATA
--------------------------- */

$stmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ? AND role = 'Admin'");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Admin Panel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
        .sidebar { width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0; color: white; padding-top: 20px; z-index: 1000; overflow-y: auto; }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #0d6efd; }
        .sidebar a { padding: 14px 25px; display: block; color: #c9c9c9; font-size: 15px; text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #2d3238; color: white; border-left-color: #0d6efd; }
        .sidebar .section-title { color: #888; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; padding: 15px 25px 5px; font-weight: bold; }
        
        .topbar { height: 60px; background: #fff; margin-left: 250px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 250px); z-index: 999; }

        .content { margin-left: 260px; padding: 90px 30px 30px; }

        .profile-card {
            max-width: 650px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .profile-header {
            background: #1a1e21;
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .profile-avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.8rem;
            border: 4px solid rgba(255,255,255,0.2);
        }
        .profile-body { padding: 35px 40px; }

        .form-label { font-weight: 600; }

        .btn-save {
            background: #0d6efd;
            border: none;
            padding: 12px 40px;
            border-radius: 50px;
            color: white;
            font-weight: 600;
        }
        .btn-save:hover { background: #0b5ed7; }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>

    <a href="<?= BASE_PATH ?>admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>

    <div class="section-title">Ticket Management</div>
    <a href="<?= BASE_PATH ?>admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="<?= BASE_PATH ?>assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>

    <div class="section-title">User Management</div>
    <a href="<?= BASE_PATH ?>manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="<?= BASE_PATH ?>manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>
    <a href="manage_admins.php"><i class="bi bi-shield-shaded me-2"></i> Manage Administrator</a>

    <div class="section-title">System</div>
    <!--<a href="<?= BASE_PATH ?>settings.php"><i class="bi bi-gear me-2"></i> Settings</a>-->
    <a href="<?= BASE_PATH ?>activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="<?= BASE_PATH ?>admin_profile.php" class="active"><i class="bi bi-person-circle me-2"></i> My Profile</a>
    <a href="<?= BASE_PATH ?>../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<!-- TOPBAR -->
<div class="topbar">
    <div><strong>Admin / My Profile</strong></div>

    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-primary"><?= htmlspecialchars($adminName) ?> (Admin)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown"><i class="bi bi-person-circle fs-3"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center fw-bold"><?= htmlspecialchars($adminName) ?></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item active" href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_PATH ?>../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- CONTENT -->
<div class="content">
    <h2 class="mb-4 text-center">My Profile</h2>

    <?= $message ?>

    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar"><i class="bi bi-person"></i></div>
            <h3><?= htmlspecialchars($adminName) ?></h3>
            <p>System Administrator</p>
        </div>

        <div class="profile-body">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($admin['first_name']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($admin['last_name']) ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" placeholder="New Password">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm password">
                    </div>
                </div>

                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-save"><i class="bi bi-check2-circle me-2"></i> Save Changes</button>
                </div>
            </form>
        </div>

    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php $conn->close(); ?>
