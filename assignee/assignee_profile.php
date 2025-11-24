<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Assignee') {
    header("Location: ../login.php");
    exit();
}

$assignee_id = $_SESSION['user_id'];
$assigneeName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    /* ---------------------------
       EMAIL ALREADY EXIST CHECK
    ----------------------------*/
    $emailCheck = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $emailCheck->bind_param("si", $email, $assignee_id);
    $emailCheck->execute();
    $emailCheck->store_result();

    if ($emailCheck->num_rows > 0) {
        $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> This email is already registered!</div>';
    } 
    else {
        /* ---------------------------
           PASSWORD VALIDATION
        ----------------------------*/
        if ($password !== $confirm_password) {
            $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Passwords do not match!</div>';
        } elseif (!empty($password) && strlen($password) < 6) {
            $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Password must be at least 6 characters!</div>';
        } else {
            /* ---------------------------
               PROFILE UPDATE QUERY
            ----------------------------*/
            $update_query = "UPDATE users SET first_name = ?, last_name = ?, email = ?";
            $params = [$first_name, $last_name, $email];
            $types = "sss";

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_query .= ", password = ?";
                $params[] = $hashed_password;
                $types .= "s";
            }

            $update_query .= " WHERE id = ? AND role = 'Assignee'";
            $params[] = $assignee_id;
            $types .= "i";

            $stmt = $conn->prepare($update_query);

            // Correct bind_param for dynamic params
            $bind_names[] = $types;
            for ($i = 0; $i < count($params); $i++) {
                $bind_name = 'bind' . $i;
                $$bind_name = $params[$i];
                $bind_names[] = &$$bind_name;
            }
            call_user_func_array([$stmt, 'bind_param'], $bind_names);

            if ($stmt->execute()) {
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name'] = $last_name;
                $_SESSION['email'] = $email;
                $assigneeName = trim($first_name . " " . $last_name);

                $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Profile updated successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger"><i class="bi bi-x-circle"></i> Error updating profile.</div>';
            }

            $stmt->close();
        }
    }

    $emailCheck->close();
}

// Fetch current user data
$stmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ? AND role = 'Assignee'");
$stmt->bind_param("i", $assignee_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ticket counts
$total_my_tickets   = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND deleted_at IS NULL")->fetch_row()[0];
$inprogress_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'inprogress' AND deleted_at IS NULL")->fetch_row()[0];
$pending_tickets    = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'pending' AND deleted_at IS NULL")->fetch_row()[0];
$onhold_tickets     = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'onhold' AND deleted_at IS NULL")->fetch_row()[0];
$completed_tickets  = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'completed' AND deleted_at IS NULL")->fetch_row()[0];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Agent Panel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
        .sidebar { width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0; color: white; padding-top: 20px; z-index: 1000; overflow-y: auto; }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #28a745; }
        .sidebar a { padding: 14px 25px; display: block; color: #c9c9c9; font-size: 15px; text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #2d3238; color: white; border-left-color: #28a745; }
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
        .profile-name { font-size: 1.6rem; font-weight: 600; margin: 0; }
        .profile-role { font-size: 1rem; opacity: 0.9; margin-top: 6px; }

        .profile-body { padding: 35px 40px; }
        .form-label { font-weight: 600; color: #333; margin-bottom: 8px; font-size: 0.95rem; }
        .form-control { 
            border-radius: 10px; 
            padding: 12px 14px; 
            border: 1px solid #ddd; 
            font-size: 1rem; 
        }
        .form-control:focus { 
            border-color: #28a745; 
            box-shadow: 0 0 0 0.2rem rgba(40,167,69,0.15); 
        }
        .btn-save { 
            background: #28a745; 
            border: none; 
            padding: 12px 40px; 
            border-radius: 50px; 
            font-weight: 600; 
            font-size: 1rem; 
            transition: all 0.3s; 
        }
        .btn-save:hover { 
            background: #218838; 
            transform: translateY(-2px); 
            box-shadow: 0 6px 15px rgba(40,167,69,0.3); 
        }
        .alert { border-radius: 10px; padding: 14px; font-weight: 500; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-headset"></i> Agent Panel</h4>
    <a href="assignee_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <a href="assignee_my_tickets.php"><i class="bi bi-ticket-perforated me-2"></i> All My Tickets (<?= $total_my_tickets ?>)</a>
    <a href="assignee_inprogress.php"><i class="bi bi-hourglass-split me-2"></i> In Progress (<?= $inprogress_tickets ?>)</a>
    <a href="assignee_pending.php"><i class="bi bi-clock me-2"></i> Pending (<?= $pending_tickets ?>)</a>
    <a href="assignee_onhold.php"><i class="bi bi-pause-circle me-2"></i> On Hold (<?= $onhold_tickets ?>)</a>
    <a href="assignee_completed.php"><i class="bi bi-check2-circle me-2"></i> Completed (<?= $completed_tickets ?>)</a>
    <a href="../logout.php" class="text-warning"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
    </div>

<div class="topbar">
    <div><strong>Agent / My Profile</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-success"><?= htmlspecialchars($assigneeName) ?> (Agent)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown"><i class="bi bi-person-circle fs-3"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center fw-bold"><?= htmlspecialchars($assigneeName) ?></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item active" href="assignee_profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item text-warning" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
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
                <h3 class="profile-name"><?= htmlspecialchars($assigneeName) ?></h3>
                <p class="profile-role">Support Agent</p>
            </div>

            <div class="profile-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Password <small class="text-muted">(leave blank to keep current)</small></label>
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