<?php
session_start();
require "../config.php";


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Assignee') {
    header("Location: login.php");
    exit();
}

$assignee_id = $_SESSION['user_id'];
$assigneeName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$assigneeEmail = $_SESSION['email'];

$total_my_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND deleted_at IS NULL")->fetch_row()[0];
$open_my_tickets  = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status IN ('open','pending','inprogress') AND deleted_at IS NULL")->fetch_row()[0];
$pending_my_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'pending' AND deleted_at IS NULL")->fetch_row()[0];
$completed_my_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'completed' AND deleted_at IS NULL")->fetch_row()[0];

$stmt = $conn->prepare("
    SELECT t.id, t.subject, t.status, t.priority, t.team, t.created_at, u.first_name, u.last_name 
    FROM tickets t
    LEFT JOIN users u ON t.requester_id = u.id
    WHERE t.assignee_id = ? AND t.deleted_at IS NULL
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $assignee_id);
$stmt->execute();
$recent_tickets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assignee Dashboard - Helpdesk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
        .sidebar {
            width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0;
            color: white; padding-top: 20px; z-index: 1000;
        }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #28a745; }
        .sidebar a {
            padding: 14px 25px; display: block; color: #c9c9c9; font-size: 15px;
            text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #2d3238; color: white; border-left-color: #28a745;
        }
        .topbar {
            height: 60px; background: #fff; margin-left: 250px; display: flex;
            align-items: center; justify-content: space-between; padding: 0 30px;
            border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 250px); z-index: 999;
        }
        .content { margin-left: 260px; padding: 90px 30px 30px; }
        .stat-card {
            background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center; transition: 0.3s;
        }
        .stat-card:hover { transform: translateY(-8px); }
        .stat-number { font-size: 2.8rem; font-weight: bold; }
        .stat-label { color: #555; font-size: 1rem; margin-top: 10px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-headset"></i> Agent Panel</h4>
    <a href="assignee_dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i> My Dashboard</a>
    <a href="assignee_my_tickets.php"><i class="bi bi-ticket-perforated me-2"></i> My Tickets (<?= $total_my_tickets ?>)</a>
    <a href="assignee_open_tickets.php"><i class="bi bi-hourglass-split me-2"></i> Open / In Progress</a>
    <a href="assignee_pending.php"><i class="bi bi-clock me-2"></i> Pending Tickets</a>
    <a href="assignee_completed.php"><i class="bi bi-check2-circle me-2"></i> Completed</a>
    <a href="logout.php" class="text-warning"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Agent / My Workspace</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-success"><?= htmlspecialchars($assigneeName) ?> (Agent)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?= htmlspecialchars($assigneeName) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($assigneeEmail) ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="assignee_profile.php"><i class="bi bi-person"></i> My Profile</a></li>
                <li><a class="dropdown-item text-warning" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">Hello, <span class="text-success"><?= htmlspecialchars($_SESSION['first_name']) ?>!</span></h2>
    <p class="text-muted mb-5">Here are the tickets assigned to you.</p>

    
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card border-start border-primary border-5">
                <div class="stat-number text-primary"><?= $total_my_tickets ?></div>
                <div class="stat-label">My Total Tickets</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card border-start border-warning border-5">
                <div class="stat-number text-warning"><?= $open_my_tickets ?></div>
                <div class="stat-label">Open / In Progress</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card border-start border-danger border-5">
                <div class="stat-number text-danger"><?= $pending_my_tickets ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card border-start border-success border-5">
                <div class="stat-number text-success"><?= $completed_my_tickets ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Recently Assigned Tickets</h5>
            <a href="assignee_my_tickets.php" class="btn btn-sm btn-outline-primary">View All →</a>
        </div>
        <div class="card-body p-0">
            <?php if ($recent_tickets->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Requester</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $counter = 1; while ($t = $recent_tickets->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?= $counter++ ?></strong></td>
                            <td>
                                <a href="tickets/view.php?id=<?= $t['id'] ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($t['subject']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></td>
                            <td>
                                <span class="badge rounded-pill <?= $t['status']=='completed' ? 'bg-success' : ($t['status']=='pending' ? 'bg-warning' : 'bg-primary') ?>">
                                    <?= ucfirst($t['status']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="text-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success') ?>">
                                    <?= ucfirst($t['priority']) ?>
                                </span>
                            </td>
                            <td><?= date("d M Y", strtotime($t['created_at'])) ?></td>
                            <td>
                                <a href="tickets/view.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-box-arrow-in-right"></i> Open
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1"></i>
                <h5>No tickets assigned yet</h5>
                <p>Relax and enjoy your coffee ☕</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php 
$stmt->close();
$conn->close();
?>