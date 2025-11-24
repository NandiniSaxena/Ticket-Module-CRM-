<?php
session_start();
require "../config.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch latest role from DB
$stmtRole = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmtRole->bind_param("i", $_SESSION['user_id']);
$stmtRole->execute();
$stmtRole->bind_result($role);
if ($stmtRole->fetch()) {
    $_SESSION['role'] = $role; // update session with latest role
} else {
    session_unset();
    session_destroy();
    echo "<script>alert('Your account no longer exists. Contact admin.'); 
          window.location='../login.php';</script>";
    exit();
}
$stmtRole->close();

// If role is Admin, redirect to admin dashboard
if ($_SESSION['role'] === 'Admin') {
    header("Location: ../admin/admin_dashboard.php");
    exit();
}



// Only allow regular Users (not Admin or Assignee)
if ($_SESSION['role'] !== 'User') {
    header("Location: dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$userName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // VALIDATION
    if ($password !== $confirm_password) {
        $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Passwords do not match!</div>';
    } elseif (!empty($password) && strlen($password) < 6) {
        $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Password must be at least 6 characters!</div>';
    } else {

        // 🔍 CHECK IF EMAIL ALREADY EXISTS (EXCLUDING CURRENT USER)
        $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkEmail->bind_param("si", $email, $user_id);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            // ❌ EMAIL ALREADY USED BY ANOTHER USER
            $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> 
                        This email is already registered by another user!
                        </div>';
            $checkEmail->close();

        } else {
            $checkEmail->close();

            // ✔ Proceed with update
            $update_query = "UPDATE users SET first_name = ?, last_name = ?, email = ?";
            $params = [$first_name, $last_name, $email];
            $types = "sss";

            // If password is being changed
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_query .= ", password = ?";
                $params[] = $hashed_password;
                $types .= "s";
            }

            $update_query .= " WHERE id = ? AND role = 'User'";
            $params[] = $user_id;
            $types .= "i";

            $stmt = $conn->prepare($update_query);
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                // Update session values
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name'] = $last_name;
                $_SESSION['email'] = $email;
                $userName = trim($first_name . " " . $last_name);

                $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Profile updated successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> Error updating profile.</div>';
            }
            $stmt->close();
        }
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ? AND role = 'User'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Helpdesk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
        .sidebar {
            width: 230px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0;
            color: white; padding-top: 20px; z-index: 1000;
        }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; }
        .sidebar a {
            padding: 14px 20px; display: block; color: #c9c9c9; font-size: 15px;
            text-decoration: none; border-left: 3px solid transparent;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #2d3238; color: white; border-left-color: #0d6efd;
        }

        .topbar {
            height: 60px; background: #fff; margin-left: 230px; display: flex;
            align-items: center; justify-content: space-between; padding: 0 25px;
            border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 230px); z-index: 999;
        }

        .content { margin-left: 240px; padding: 90px 30px 30px; }

        .profile-card {
            max-width: 650px; margin: 0 auto; background: white; border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08); overflow: hidden;
        }

        .profile-header {
            background: #1a1e21; color: white; padding: 30px 20px; text-align: center;
        }

        .profile-avatar {
            width: 90px; height: 90px; border-radius: 50%;
            background: rgba(255,255,255,0.15); display: flex; align-items: center;
            justify-content: center; margin: 0 auto 15px; font-size: 2.8rem;
            border: 4px solid rgba(255,255,255,0.2);
        }

        .profile-name { font-size: 1.6rem; font-weight: 600; margin: 0; }
        .profile-role { font-size: 1rem; opacity: 0.9; margin-top: 6px; }
        .profile-body { padding: 35px 40px; }

        .form-label { font-weight: 600; color: #333; margin-bottom: 8px; font-size: 0.95rem; }
        .form-control {
            border-radius: 10px; padding: 12px 14px;
            border: 1px solid #ddd; font-size: 1rem;
        }
        .form-control:focus {
            border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.15);
        }

        .btn-save {
            background: #0d6efd; border: none; padding: 12px 40px;
            border-radius: 50px; font-weight: 600; font-size: 1rem;
            transition: all 0.3s;
        }

        .btn-save:hover {
            background: #0b5ed7; transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(13,110,253,0.3);
        }

        .alert { border-radius: 10px; padding: 14px; font-weight: 500; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="alltickets.php">All Tickets</a>
    <a href="unassigned.php">Unassigned</a>
    <a href="pending.php">Pending</a>
    <a href="create.php">Create Ticket</a>
    <a href="profile.php" class="active">My Profile</a>
</div>

<div class="topbar">
    <div><strong>My Profile</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3"><?= htmlspecialchars($userName) ?></span>

        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?= htmlspecialchars($userName) ?></div>
                    <small><?= htmlspecialchars($user['email']) ?></small>
                </li>

                <li><hr class="dropdown-divider"></li>

                <li><a class="dropdown-item active" href="profile.php">My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <h2 class="mb-4 text-center">My Profile</h2>

        <?= $message ?>

        <div class="profile-card mx-auto">

            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="bi bi-person"></i>
                </div>
                <h3 class="profile-name"><?= htmlspecialchars($userName) ?></h3>
                <p class="profile-role">Helpdesk User</p>
            </div>

            <div class="profile-body">
                <form method="POST">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control"
                                   value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control"
                                   value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">
                                New Password <small class="text-muted">(leave blank to keep current)</small>
                            </label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" minlength="6">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="••••••••">
                        </div>

                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-save text-white">
                            <i class="bi bi-check2-circle me-2"></i> Save Changes
                        </button>
                    </div>

                </form>
            </div>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
