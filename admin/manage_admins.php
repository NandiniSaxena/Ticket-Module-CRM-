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
            $success = "New Administrator created!<br>Name: <strong>$first_name $last_name</strong><br>Email: <strong>$email</strong><br>Password: <strong>$password</strong>";
        } else {
            $error = "Email already exists.";
        }
        $stmt->close();
    }
}
// Handle Promote to Admin
if ($_POST && isset($_POST['promote_admin'])) {
    $user_id = (int)$_POST['user_id'];
    if ($user_id == $current_admin_id) {
        $error = "You cannot change your own role!";
    } else {
        // Promote user to Admin
        $stmt = $conn->prepare("UPDATE users SET role = 'Admin', department = NULL WHERE id = ? AND role != 'Admin'");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            
            // DELETE all tickets created by this user
            $del_stmt = $conn->prepare("DELETE FROM tickets WHERE requester_id = ?");
            $del_stmt->bind_param("i", $user_id);
            $del_stmt->execute();
            $del_stmt->close();

            // Update session if the promoted user is currently logged in
            if ($_SESSION['user_id'] == $user_id) {
                $_SESSION['role'] = 'Admin';
            }

            $success = "User promoted to Administrator and their tickets deleted!";
        } else {
            $error = "User not found or already admin.";
        }
        $stmt->close();
    }
}

// Handle Remove Admin Rights
if ($_POST && isset($_POST['remove_admin'])) {
    $user_id = (int)$_POST['user_id'];
    if ($user_id == $current_admin_id) {
        $error = "You cannot remove your own admin rights!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET role = 'User' WHERE id = ? AND role = 'Admin'");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "Admin rights removed successfully.";
        } else {
            $error = "Failed to remove admin rights.";
        }
        $stmt->close();
    }
}

// Handle Edit Admin
if ($_POST && isset($_POST['edit_admin'])) {
    $user_id = (int)$_POST['user_id'];
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ? AND role = 'Admin'");
    $stmt->bind_param("sssi", $first_name, $last_name, $email, $user_id);
    if ($stmt->execute()) {
        if ($user_id == $current_admin_id) {
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['email'] = $email;
            $adminName = trim($first_name . " " . $last_name);
        }
        $success = "Admin profile updated!";
    } else {
        $error = "Failed to update.";
    }
    $stmt->close();
}

// Handle Change Admin Password
if ($_POST && isset($_POST['change_admin_password'])) {
    $user_id = (int)$_POST['user_id'];
    $new_password = $_POST['new_password'];
    if (strlen($new_password) < 6) {
        $error = "Password too short.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'Admin'");
        $stmt->bind_param("si", $hashed, $user_id);
        if ($stmt->execute()) {
            $success = "Password changed successfully!";
        } else {
            $error = "Failed to change password.";
        }
        $stmt->close();
    }
}

// Handle Delete Admin
if ($_POST && isset($_POST['delete_admin'])) {
    $user_id = (int)$_POST['user_id'];
    if ($user_id == $current_admin_id) {
        $error = "You cannot delete yourself!";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'Admin'");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "Administrator deleted permanently.";
        } else {
            $error = "Failed to delete admin.";
        }
        $stmt->close();
    }
}

// Fetch Current Admins
$stmt = $conn->prepare("SELECT id, first_name, last_name, email, created_at FROM users WHERE role = 'Admin' ORDER BY created_at DESC");
$stmt->execute();
$admins = $stmt->get_result();

// Fetch Non-Admins for Promotion
$stmt2 = $conn->prepare("SELECT id, first_name, last_name, email, role, department FROM users WHERE role IN ('User', 'Assignee') ORDER BY first_name");
$stmt2->execute();
$non_admins = $stmt2->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Administrators - Admin Panel</title>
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
        .btn-admin { background: #dc3545; border: none; font-size: 0.9rem; }
        .btn-admin:hover { background: #c82333; }
        .btn-create { background: linear-gradient(135deg, #dc3545, #c82333); border: none; padding: 12px 40px; border-radius: 50px; font-weight: bold; font-size: 1rem; }
        .btn-create:hover { background: linear-gradient(135deg, #c82333, #b21f2d); transform: translateY(-2px); }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>
    <a href="admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <div class="section-title">Ticket Management</div>
    <a href="admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>
    <div class="section-title">User Management</div>
    <a href="manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>
    <a href="manage_admins.php"><i class="bi bi-shield-shaded me-2"></i> Manage Administrator</a>
    <div class="section-title">System</div>
    <!--<a href="settings.php"><i class="bi bi-gear me-2"></i> Settings</a>-->
    <a href="activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<!-- Topbar -->
<div class="topbar">
    <div><strong>Admin / Manage Administrators</strong></div>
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
    <h2 class="mb-4">Manage Administrators (<?= $admins->num_rows ?>)</h2>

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
        <!-- Create New Admin -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header text-white text-center py-3">
                    <h5 class="mb-0"><i class="bi bi-person-plus"></i> Create New Administrator</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-12">
                                <input type="text" name="first_name" class="form-control form-control-sm" placeholder="First Name" required>
                            </div>
                            <div class="col-12">
                                <input type="text" name="last_name" class="form-control form-control-sm" placeholder="Last Name" required>
                            </div>
                            <div class="col-12">
                                <input type="email" name="email" class="form-control form-control-sm" placeholder="Email Address" required>
                            </div>
                            <div class="col-12">
                                <input type="text" name="password" class="form-control form-control-sm" placeholder="Password (auto-generated if blank)">
                            </div>
                        </div>
                        <div class="text-center mt-4">
                            <button type="submit" name="create_admin" class="btn btn-danger btn-sm px-4">
                                <i class="bi bi-shield-lock"></i> Create Admin
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Promote Existing User -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header text-white text-center py-3" style="background: linear-gradient(135deg, #fd7e14, #e85d04);">
                    <h5 class="mb-0"><i class="bi bi-arrow-up-circle"></i> Promote to Admin</h5>
                </div>
                <div class="card-body p-3">
                    <?php if ($non_admins->num_rows > 0): ?>
                    <div class="table-responsive" style="max-height: 380px;">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($u = $non_admins->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-600"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                                    <td><small><?= htmlspecialchars($u['email']) ?></small></td>
                                    <td><span class="badge bg-secondary fs-7"><?= ucfirst($u['role']) ?></span></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" name="promote_admin" class="btn btn-sm btn-outline-danger border-0">
                                                <i class="bi bi-shield-lock"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-muted my-5">No users available to promote.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Admins List -->
    <div class="mt-5">
        <h3 class="mb-3">Current Administrators (<?= $admins->num_rows ?>)</h3>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <?php if ($admins->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>S.No</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Joined</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; while ($a = $admins->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td class="fw-600"><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
                                <td><small><?= htmlspecialchars($a['email']) ?></small></td>
                                <td><small><?= date("d M Y", strtotime($a['created_at'])) ?></small></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $a['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#passModal<?= $a['id'] ?>" title="Password">
                                            <i class="bi bi-key"></i>
                                        </button>
                                        <?php if ($a['id'] != $current_admin_id): ?>
                                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#removeModal<?= $a['id'] ?>" title="Remove Admin">
                                            <i class="bi bi-shield-slash"></i>
                                        </button>
                                        <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $a['id'] ?>" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?= $a['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Admin</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                                                <div class="mb-3">
                                                    <label>First Name</label>
                                                    <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($a['first_name']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Last Name</label>
                                                    <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($a['last_name']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Email</label>
                                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($a['email']) ?>" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" name="edit_admin" class="btn btn-primary">Save Changes</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Change Password Modal -->
                            <div class="modal fade" id="passModal<?= $a['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning text-dark">
                                                <h5 class="modal-title"><i class="bi bi-key"></i> Change Admin Password</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                                                <div class="mb-3">
                                                    <label>New Password</label>
                                                    <input type="password" name="new_password" class="form-control" required minlength="6">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" name="change_admin_password" class="btn btn-warning">Update Password</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Remove Admin Rights Modal -->
                            <div class="modal fade" id="removeModal<?= $a['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning text-dark">
                                                <h5 class="modal-title"><i class="bi bi-shield-slash"></i> Remove Admin Rights</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                                                <p>Remove admin rights from <strong><?= htmlspecialchars($a['first_name'].' '.$a['last_name']) ?></strong>?</p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" name="remove_admin" class="btn btn-warning">Yes, Remove</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Delete Admin Modal -->
                            <div class="modal fade" id="deleteModal<?= $a['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST">
                                        <div class="modal-content">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title"><i class="bi bi-trash"></i> Delete Administrator</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                                                <p>Permanently delete <strong><?= htmlspecialchars($a['first_name'].' '.$a['last_name']) ?></strong>?</p>
                                                <p class="text-muted">This cannot be undone.</p>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" name="delete_admin" class="btn btn-danger">Yes, Delete</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-shield-lock fs-1"></i>
                    <h5>No administrators</h5>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php 
$stmt->close(); 
$stmt2->close(); 
$conn->close(); 
?>