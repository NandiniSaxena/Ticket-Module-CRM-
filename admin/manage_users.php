<?php
session_start();
require "../config.php";

// BASE PATH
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

// Handle Add New User
$add_success = $add_error = "";
if ($_POST && isset($_POST['add_user'])) {
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'] ?: bin2hex(random_bytes(6)); // auto generate if empty

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $add_error = "Invalid email address.";
    } elseif (strlen($pass) < 6) {
        $add_error = "Password must be at least 6 characters.";
    } else {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role, created_at) VALUES (?, ?, ?, ?, 'User', NOW())");
        $stmt->bind_param("ssss", $first, $last, $email, $hashed);
        if ($stmt->execute()) {
            $add_success = "User <strong>$first $last</strong> added successfully!<br>Email: <strong>$email</strong><br>Password: <strong>$pass</strong> (save it!)";
        } else {
            $add_error = "Email already exists or error occurred.";
        }
        $stmt->close();
    }
}

// Fetch all normal users
$stmt = $conn->prepare("
    SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
           COUNT(t.id) as total_tickets
    FROM users u
    LEFT JOIN tickets t ON u.id = t.requester_id AND t.deleted_at IS NULL
    WHERE u.role = 'User'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->get_result();

$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - Admin Panel</title>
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
        .dropdown-toggle::after { display: none; }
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
    <a href="<?= BASE_PATH ?>manage_users.php" class="active"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="<?= BASE_PATH ?>manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>

    <div class="section-title">System</div>
    <a href="<?= BASE_PATH ?>settings.php"><i class="bi bi-gear me-2"></i> Settings</a>
    <a href="<?= BASE_PATH ?>activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="<?= BASE_PATH ?>../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Admin / Manage Users</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-primary"><?= htmlspecialchars($adminName) ?> (Admin)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark p-0 border-0" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?= htmlspecialchars($adminName) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($adminEmail) ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_PATH ?>../logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>All Users (<?= $users->num_rows ?>)</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus"></i> Add New User
        </button>
    </div>

    <?php if ($add_success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $add_success ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($add_error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $add_error ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <?php if ($users->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Joined</th>
                            <th>Tickets</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><strong><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></strong></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= date("d M Y", strtotime($user['created_at'])) ?></td>
                            <td><span class="badge bg-primary"><?= $user['total_tickets'] ?></span></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-link text-dark" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical fs-5"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editModal<?= $user['id'] ?>"><i class="bi bi-pencil me-2"></i>Edit</a></li>
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#passModal<?= $user['id'] ?>"><i class="bi bi-key me-2"></i>Password</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $user['id'] ?>"><i class="bi bi-trash me-2"></i>Delete</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-people fs-1"></i>
                <h5>No users yet</h5>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus"></i> Add New User</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label>Password <small class="text-muted">(leave blank to auto-generate)</small></label>
                            <input type="text" name="password" class="form-control" placeholder="Leave empty for random password">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_user" class="btn btn-primary px-4">
                        <i class="bi bi-check2"></i> Create User
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>