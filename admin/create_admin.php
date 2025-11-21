<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];

$success = $error = "";

// Handle Make Existing User Admin
if ($_POST && isset($_POST['make_admin'])) {
    $user_id = (int)$_POST['user_id'];
    if ($user_id == $_SESSION['user_id']) {
        $error = "You cannot change your own role!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET role = 'Admin', department = NULL WHERE id = ? AND role != 'Admin'");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "User successfully promoted to <strong>Administrator</strong>!";
        } else {
            $error = "User not found or already an admin.";
        }
        $stmt->close();
    }
}

// Handle Create New Admin
if ($_POST && isset($_POST['create_admin'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'] ?: bin2hex(random_bytes(8));

    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role, created_at) VALUES (?, ?, ?, ?, 'Admin', NOW())");
        $stmt->bind_param("ssss", $first_name, $last_name, $email, $hashed);
        if ($stmt->execute()) {
            $success = "New <strong>Administrator</strong> created successfully!<br>
                        Name: <strong>$first_name $last_name</strong><br>
                        Email: <strong>$email</strong><br>
                        Password: <strong>$password</strong> (save it!)";
        } else {
            $error = "Email already exists or error occurred.";
        }
        $stmt->close();
    }
}

// Fetch non-admin users (Users + Assignees)
$stmt = $conn->prepare("
    SELECT id, first_name, last_name, email, role, department 
    FROM users 
    WHERE role IN ('User', 'Assignee') 
    ORDER BY role DESC, first_name
");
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
        .sidebar .section-title { color: #888; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; padding: 15px 25px 5px; font-weight: bold; }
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

<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>
    <a href="admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <div class="section-title">Ticket Management</div>
    <a href="admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>
    <div class="section-title">User Management</div>
    <a href="manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>
    <a href="create_admin.php" class="active"><i class="bi bi-shield-shaded me-2"></i> Create Admin</a>
    <div class="section-title">System</div>
    <a href="settings.php"><i class="bi bi-gear me-2"></i> Settings</a>
    <a href="activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Admin / Create Administrator</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-primary"><?= htmlspecialchars($adminName) ?> (Admin)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?= htmlspecialchars($adminName) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($adminEmail) ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="admin_profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">Create New Administrator</h2>
    <p class="text-muted mb-5">Promote an existing user or create a brand new admin account</p>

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

    <div class="row">
        <!-- Option 1: Promote Existing User -->
        <div class="col-lg-6 mb-5">
            <div class="card shadow-lg border-0">
                <div class="card-header text-white text-center py-4">
                    <h4><i class="bi bi-arrow-up-circle fs-3"></i> Promote Existing User to Admin</h4>
                </div>
                <div class="card-body p-4">
                    <?php if ($non_admins->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Current Role</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($u = $non_admins->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $u['role']=='Assignee'?'success':'secondary' ?>">
                                            <?= $u['role']=='Assignee'?'Support Agent':'Regular User' ?>
                                            <?= $u['department'] ? " ($u[department])" : '' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" name="make_admin" class="btn btn-sm btn-promote text-white">
                                                <i class="bi bi-shield-lock"></i> Make Admin
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-muted py-4">No users available to promote.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Option 2: Create New Admin -->
        <div class="col-lg-6">
            <div class="card shadow-lg border-0">
                <div class="card-header text-white text-center py-4">
                    <h4><i class="bi bi-person-plus fs-3"></i> Create Brand New Admin</h4>
                </div>
                <div class="card-body p-5">
                    <form method="POST">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">First Name</label>
                                <input type="text" name="first_name" class="form-control form-control-lg" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Last Name</label>
                                <input type="text" name="last_name" class="form-control form-control-lg" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Email Address</label>
                                <input type="email" name="email" class="form-control form-control-lg" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Password <small class="text-muted">(leave blank = auto-generated)</small></label>
                                <input type="text" name="password" class="form-control form-control-lg" placeholder="Will generate secure password">
                            </div>
                        </div>
                        <div class="text-center mt-5">
                            <button type="submit" name="create_admin" class="btn btn-create-admin text-white btn-lg px-5">
                                <i class="bi bi-shield-shaded fs-4"></i> Create Administrator
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>