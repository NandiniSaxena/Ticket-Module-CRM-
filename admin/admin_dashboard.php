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


$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];


$total_users = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'User'")->fetch_row()[0];
$total_assignees = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'Assignee'")->fetch_row()[0];
$total_admins = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'Admin'")->fetch_row()[0];
$total_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE deleted_at IS NULL")->fetch_row()[0];
$open_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE status IN ('open','pending','inprogress') AND deleted_at IS NULL")->fetch_row()[0];


$unassigned_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id IS NULL AND deleted_at IS NULL")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Helpdesk</title>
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
        .stat-card {
            background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center; transition: 0.3s; height: 100%;
        }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 12px 30px rgba(0,0,0,0.15); }
        .stat-number { font-size: 2.8rem; font-weight: bold; }
        .stat-label { color: #555; font-size: 1rem; margin-top: 10px; }
        .icon-bg { font-size: 3rem; opacity: 0.15; position: absolute; right: 15px; top: 15px; }
    </style>
</head>
<body>
<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>

    <a href="admin_dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>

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

<div class="topbar">
    <div><strong>Admin / Control Panel</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-primary"><?php echo htmlspecialchars($adminName); ?> (Admin)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?php echo htmlspecialchars($adminName); ?></div>
                    <small class="text-muted"><?php echo htmlspecialchars($adminEmail); ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="admin_profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">Welcome back, <span class="text-primary"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span>!</h2>
    <p class="text-muted mb-5">Here’s what’s happening in your helpdesk system today.</p>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="stat-card position-relative border-start border-primary border-5">
                <i class="bi bi-people icon-bg"></i>
                <div class="stat-number text-primary"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card position-relative border-start border-success border-5">
                <i class="bi bi-person-badge icon-bg"></i>
                <div class="stat-number text-success"><?php echo $total_assignees; ?></div>
                <div class="stat-label">Assignees (Agents)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card position-relative border-start border-warning border-5">
                <i class="bi bi-ticket-perforated icon-bg"></i>
                <div class="stat-number text-warning"><?php echo $total_tickets; ?></div>
                <div class="stat-label">Total Tickets</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card position-relative border-start border-info border-5">
                <i class="bi bi-hourglass-split icon-bg"></i>
                <div class="stat-number text-info"><?php echo $open_tickets; ?></div>
                <div class="stat-label">Open / In Progress</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card position-relative border-start border-danger border-5">
                <i class="bi bi-exclamation-circle icon-bg"></i>
                <div class="stat-number text-danger"><?php echo $unassigned_tickets; ?></div>
                <div class="stat-label">Unassigned Tickets</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card position-relative border-start border-dark border-5">
                <i class="bi bi-shield-shaded icon-bg"></i>
                <div class="stat-number text-dark"><?php echo $total_admins; ?></div>
                <div class="stat-label">Admin Users</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <a href="manage_assignees.php" class="btn btn-outline-success w-100 py-3">
                                <i class="bi bi-person-plus fs-4"></i><br>Add Assignee
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="assign_tickets.php" class="btn btn-outline-primary w-100 py-3">
                                <i class="bi bi-person-check fs-4"></i><br>Assign Tickets
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="admin_all_tickets.php" class="btn btn-outline-info w-100 py-3">
                                <i class="bi bi-list-check fs-4"></i><br>View All Tickets
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="manage_users.php" class="btn btn-outline-secondary w-100 py-3">
                                <i class="bi bi-people fs-4"></i><br>Manage Users
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-bell"></i> System Status</h5>
                </div>
                <div class="card-body text-center py-5">
                    <i class="bi bi-check-circle-fill text-success fs-1"></i>
                    <h4 class="mt-3 text-success">All Systems Operational</h4>
                    <p class="text-muted">Helpdesk is running smoothly.</p>
                    <small class="text-muted">Last checked: <?php echo date("d M Y, h:i A"); ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>