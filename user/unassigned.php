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
    $_SESSION['role'] = $role;
} else {
    session_unset();
    session_destroy();
    echo "<script>alert('Your account no longer exists. Contact admin.'); 
          window.location='../login.php';</script>";
    exit();
}
$stmtRole->close();

// If Admin, redirect
if ($_SESSION['role'] === 'Admin') {
    header("Location: ../admin/admin_dashboard.php");
    exit();
}

$fullName = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? '')) ?: 'User';
$email    = $_SESSION['email'] ?? 'user@example.com';
$user_id  = $_SESSION['user_id'];

// Fetch unassigned tickets
$stmt = $conn->prepare("
    SELECT t.id, t.subject, t.description, t.status, t.priority, t.team, t.created_at
    FROM tickets t 
    WHERE t.requester_id = ? AND t.assignee_id IS NULL AND t.deleted_at IS NULL
    ORDER BY t.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$tickets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Unassigned Tickets</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }

/* Sidebar */
.sidebar {
    width: 230px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0;
    color: white; padding-top: 20px; z-index: 1000; transition: 0.3s;
}
.sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; }
.sidebar a {
    padding: 14px 20px; display: block; color: #c9c9c9; font-size: 15px;
    text-decoration: none; border-left: 3px solid transparent;
}
.sidebar a:hover, .sidebar a.active {
    background: #2d3238; color: white; border-left-color: #0d6efd;
}

/* Topbar */
.topbar {
    height: 60px; background: #fff; margin-left: 230px; display: flex;
    align-items: center; justify-content: space-between; padding: 0 25px;
    border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 230px); z-index: 999;
}

/* Content */
.content { margin-left: 240px; padding: 90px 30px 30px; }
.profile-btn { background: none; border: none; padding: 0; }

/* Table responsive hover */
.table-responsive { overflow-x: auto; }

/* Subject and Description column wrap */
.subject-col {
    max-width: 200px;
    white-space: normal;
    word-wrap: break-word;
}

.desc-col {
    max-width: 300px;
    white-space: normal;
    word-wrap: break-word;
}
/* Fix long description overflow inside modal */
.modal-description-box {
    max-width: 100%;
    max-height: 300px;
    overflow-y: auto;
    white-space: normal;
    word-wrap: break-word;
    overflow-wrap: break-word;
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
}

/* Wrap long subject in VIEW MODAL */
.modal-title-wrap {
    white-space: normal !important;
    word-wrap: break-word !important;
    overflow-wrap: break-word !important;
    max-width: 90%;
    display: inline-block;
}

/* Mobile responsiveness */
@media (max-width: 991px) {
    .sidebar { left: -250px; position: fixed; width: 230px; }
    .sidebar.show { left: 0; }
    .topbar { margin-left: 0; width: 100%; padding: 0 15px; }
    .content { margin-left: 0; padding: 90px 15px 15px; }
    .hamburger { font-size: 1.8rem; cursor: pointer; margin-right: 15px; }
}
</style>
</head>
<body>

<div class="sidebar" id="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="alltickets.php">All Tickets</a>
    <a href="unassigned.php" class="active">Unassigned</a>
    <a href="pending.php">Pending</a>
    <a href="create.php">Create Ticket</a>
    <a href="profile.php">My Profile</a>
</div>

<div class="topbar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center">
        <span class="hamburger d-lg-none" onclick="toggleSidebar()">&#9776;</span>
        <strong>Unassigned Tickets</strong>
    </div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3"><?= htmlspecialchars($fullName) ?></span>
        <div class="dropdown">
            <button class="profile-btn" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?= htmlspecialchars($fullName) ?></div>
                    <small><?= htmlspecialchars($email) ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">My Unassigned Tickets (<?= $tickets->num_rows ?>)</h2>

    <?php if ($tickets->num_rows > 0): ?>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>S.No</th>
                            <th>Subject</th>
                            <th>Description</th>
                            <th>Priority</th>
                            <th>Team</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $counter=1; while($t = $tickets->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $counter++ ?></strong></td>
                            <td class="subject-col"><?= htmlspecialchars($t['subject']) ?></td>

                            <td class="desc-col">
                                <?= htmlspecialchars(strlen($t['description']) > 200 
                                    ? substr($t['description'], 0, 200) . "..." 
                                    : $t['description']) ?>
                            </td>

                            <td>
                                <span class="text-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success') ?>">

                            <td><?= htmlspecialchars($t['team']) ?></td>
                            <td><?= date("d M Y", strtotime($t['created_at'])) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ticketModal<?= $t['id'] ?>">View</button>
                            </td>
                        </tr>

                        <!-- Modal -->
                        <div class="modal fade" id="ticketModal<?= $t['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title modal-title-wrap">
    <i class="bi bi-ticket-perforated"></i>
    Ticket #<?= $t['id'] ?> - <?= htmlspecialchars($t['subject']) ?>
</h5>

                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6><strong>Full Description</strong></h6>
                                                <div class="modal-description-box">
                                                   <?= nl2br(htmlspecialchars($t['description'] ?: 'No description provided.')) ?>
                                                </div>

                                            </div>
                                            <div class="col-md-4">
                                                <div class="bg-white p-3 border rounded shadow-sm">
                                                    <p class="mb-1"><strong>Status:</strong> <span class="badge bg-secondary">Unassigned</span></p>
                                                    <p class="mb-1"><strong>Priority:</strong> <span class="text-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success') ?>"><?= ucfirst($t['priority']) ?></span></p>
                                                    <p class="mb-1"><strong>Team:</strong> <?= htmlspecialchars($t['team']) ?></p>
                                                    <p class="mb-0"><strong>Created:</strong> <?= date("d M Y, h:i A", strtotime($t['created_at'])) ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <a href="alltickets.php" class="btn btn-primary">View All Tickets</a>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center py-5">
        <i class="bi bi-check2-all text-success fs-1"></i>
        <h4 class="mt-3 text-success">All your tickets are assigned!</h4>
        <p class="text-muted">Great job staying on top of things!</p>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
}
</script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>
