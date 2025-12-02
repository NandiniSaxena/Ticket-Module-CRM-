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

$fullName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$fullName = $fullName ?: "User";
$email    = $_SESSION['email'] ?? "user@example.com";
$user_id  = $_SESSION['user_id'];

$total_tickets   = $conn->query("SELECT COUNT(*) FROM tickets WHERE requester_id = $user_id AND deleted_at IS NULL")->fetch_row()[0];
$open_tickets    = $conn->query("SELECT COUNT(*) FROM tickets WHERE requester_id = $user_id AND status IN ('inprogress','pending','onhold') AND deleted_at IS NULL")->fetch_row()[0];
$closed_tickets  = $conn->query("SELECT COUNT(*) FROM tickets WHERE requester_id = $user_id AND status = 'completed' AND deleted_at IS NULL")->fetch_row()[0];
$pending_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE requester_id = $user_id AND status = 'pending' AND deleted_at IS NULL")->fetch_row()[0];

$stmt = $conn->prepare("
    SELECT t.id, t.subject, t.description, t.status, t.priority, t.team, t.created_at
    FROM tickets t 
    WHERE t.requester_id = ? AND t.deleted_at IS NULL
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_tickets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Helpdesk Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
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
.content { margin-left: 240px; padding: 90px 15px 30px; }
.stat-card {
    background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    text-align: center; transition: 0.3s;
}
.stat-card:hover { transform: translateY(-5px); }
.stat-number { font-size: 2.2rem; font-weight: bold; }
.stat-label { color: #666; font-size: 0.9rem; margin-top: 8px; }
.profile-btn { background: none; border: none; padding: 0; }

.modal-title {
    white-space: normal !important;
    overflow-wrap: break-word !important;
    word-break: break-word !important;
    max-width: 90%;
}

/* Mobile Responsiveness */
@media (max-width: 991px) {
    .sidebar { position: fixed; left: -250px; transition: 0.3s; width: 230px; }
    .sidebar.show { left: 0; }
    .topbar { margin-left: 0; width: 100%; }
    .content { margin-left: 0; padding: 90px 15px 15px; }
    .hamburger { font-size: 1.8rem; cursor: pointer; margin-right: 15px; }
    .stat-number { font-size: 1.8rem; }
}
</style>
</head>
<body>

<div class="sidebar" id="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="alltickets.php">All Tickets</a>
    <a href="unassigned.php">Unassigned</a>
    <a href="pending.php">Pending</a>
    <a href="create.php">Create Ticket</a>
    <a href="profile.php">My Profile</a>
</div>

<div class="topbar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center">
        <span class="hamburger d-lg-none" onclick="toggleSidebar()">&#9776;</span>
        <strong>Dashboard / Overview</strong>
    </div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3"><?php echo htmlspecialchars($fullName); ?></span>
        <div class="dropdown">
            <button class="profile-btn" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?php echo htmlspecialchars($fullName); ?></div>
                    <small><?php echo htmlspecialchars($email); ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <div class="row g-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card border-start border-primary border-5">
                <div class="stat-number text-primary"><?php echo $total_tickets; ?></div>
                <div class="stat-label">Total Tickets</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card border-start border-warning border-5">
                <div class="stat-number text-warning"><?php echo $open_tickets; ?></div>
                <div class="stat-label">Open / In Progress</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card border-start border-success border-5">
                <div class="stat-number text-success"><?php echo $closed_tickets; ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card border-start border-danger border-5">
                <div class="stat-number text-danger"><?php echo $pending_tickets; ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Recent Tickets</h5>
        </div>
        <div class="card-body p-0">
            <?php if ($recent_tickets->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>S.No</th>
                            <th>Subject</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Team</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        while ($t = $recent_tickets->fetch_assoc()): 
                            $status_display = $t['status'] == 'inprogress' ? 'In Progress' : 
                                            ($t['status'] == 'onhold' ? 'On Hold' : ucfirst($t['status']));
                            $status_badge = $t['status'] == 'completed' ? 'bg-success' : 
                                          ($t['status'] == 'onhold' ? 'bg-secondary' : 
                                          ($t['status'] == 'pending' ? 'bg-warning text-dark' : 'bg-primary'));
                        ?>
                        <tr>
                            <td><strong><?php echo $counter++; ?></strong></td>
                            <td class="wrap-text" style="max-width: 200px;"><?php echo htmlspecialchars($t['subject']); ?></a></td>
                            <td class="wrap-text" style="max-width: 300px;">
                                <?= nl2br(htmlspecialchars($t['description'])) ?>
                            </td>
                            <td><span class="badge rounded-pill <?= $status_badge ?>"><?= $status_display ?></span></td>
                            <td><span class="text-<?php echo $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success'); ?>"><?php echo ucfirst($t['priority']); ?></span></td>
                            <td><?php echo htmlspecialchars($t['team'] ?: 'Not Set'); ?></td>
                            <td><?php echo date("d M Y", strtotime($t['created_at'])); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#ticketModal<?php echo $t['id']; ?>">
                                    View
                                </button>
                            </td>
                        </tr>

                        <!-- Modal -->
                        <div class="modal fade" id="ticketModal<?php echo $t['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">
                                            <i class="bi bi-ticket-perforated "></i> Ticket #<?php echo $t['id']; ?> - <?php echo htmlspecialchars($t['subject']); ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6><strong>Full Description</strong></h6>
                                                <div class="bg-light p-4 rounded">
                                                    <?php echo nl2br(htmlspecialchars($t['description'] ?: 'No description provided.')); ?>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="bg-white p-3 border rounded shadow-sm">
                                                    <p class="mb-1"><strong>Status:</strong> 
                                                        <span class="badge <?= $status_badge ?>"><?= $status_display ?></span>
                                                    </p>
                                                    <p class="mb-1"><strong>Priority:</strong> 
                                                        <span class="text-<?php echo $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success'); ?>"><?php echo ucfirst($t['priority']); ?></span>
                                                    </p>
                                                    <p class="mb-1"><strong>Team:</strong> <?= htmlspecialchars($t['team'] ?: 'Not Set') ?></p>
                                                    <p class="mb-0"><strong>Created:</strong> <?= date("d M Y, h:i A", strtotime($t['created_at'])); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <a href="alltickets.php" class="btn btn-primary">Open All Tickets</a>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1"></i>
                <h5>No tickets yet</h5>
                <a href="create.php" class="btn btn-primary mt-3">Create Your First Ticket</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
}
</script>
</body>
</html>

<?php 
$stmt->close();
$conn->close();
?>
