<!--before creating branch-->
<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Assignee') {
    header("Location: login.php");
    exit();
}

$assignee_id = $_SESSION['user_id'];
$assigneeName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_id'], $_POST['new_status'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $new_status = $_POST['new_status'];

    if (in_array($new_status, ['pending', 'inprogress', 'completed', 'onhold'])) {
        $stmt = $conn->prepare("UPDATE tickets SET status = ? WHERE id = ? AND assignee_id = ?");
        $stmt->bind_param("sii", $new_status, $ticket_id, $assignee_id);
        $success = $stmt->execute();
        echo json_encode(['success' => $success]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}

$total_my_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND deleted_at IS NULL")->fetch_row()[0];
$inprogress_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'inprogress' AND deleted_at IS NULL")->fetch_row()[0];
$pending_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'pending' AND deleted_at IS NULL")->fetch_row()[0];
$onhold_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'onhold' AND deleted_at IS NULL")->fetch_row()[0];
$completed_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status = 'completed' AND deleted_at IS NULL")->fetch_row()[0];

$stmt = $conn->prepare("
    SELECT t.id, t.subject, t.status, t.priority, t.created_at, 
           u.first_name, u.last_name 
    FROM tickets t
    LEFT JOIN users u ON t.requester_id = u.id
    WHERE t.assignee_id = ? AND t.deleted_at IS NULL
    ORDER BY t.created_at DESC LIMIT 5
");
$stmt->bind_param("i", $assignee_id);
$stmt->execute();
$recent_tickets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Agent Dashboard</title>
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
        .stat-card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); text-align: center; transition: 0.3s; height: 100%; }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 12px 30px rgba(0,0,0,0.15); }
        .stat-number { font-size: 2.8rem; font-weight: bold; }
        .stat-label { color: #555; font-size: 1rem; margin-top: 10px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-headset"></i> Agent Panel</h4>
    <a href="assignee_dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <a href="assignee_my_tickets.php"><i class="bi bi-ticket-perforated me-2"></i> All My Tickets (<?= $total_my_tickets ?>)</a>
    <a href="assignee_inprogress.php"><i class="bi bi-hourglass-split me-2"></i> In Progress (<?= $inprogress_tickets ?>)</a>
    <a href="assignee_pending.php"><i class="bi bi-clock me-2"></i> Pending (<?= $pending_tickets ?>)</a>
    <a href="assignee_onhold.php"><i class="bi bi-pause-circle me-2"></i> On Hold (<?= $onhold_tickets ?>)</a>
    <a href="assignee_completed.php"><i class="bi bi-check2-circle me-2"></i> Completed (<?= $completed_tickets ?>)</a>
    <a href="logout.php" class="text-warning"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Agent / My Workspace</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-success"><?= htmlspecialchars($assigneeName) ?> (Agent)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown"><i class="bi bi-person-circle fs-3"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center fw-bold"><?= htmlspecialchars($assigneeName) ?></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="assignee_profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item text-warning" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">Welcome back, <span class="text-success"><?= htmlspecialchars($_SESSION['first_name']) ?>!</span></h2>
    <p class="text-muted mb-5">Quickly update your ticket statuses below.</p>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card border-start border-primary border-5">
                <div class="stat-number text-primary"><?= $total_my_tickets ?></div>
                <div class="stat-label">Total Assigned</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card border-start border-warning border-5">
                <div class="stat-number text-warning"><?= $inprogress_tickets ?></div>
                <div class="stat-label">In Progress</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card border-start border-secondary border-5">
                <div class="stat-number text-secondary"><?= $pending_tickets + $onhold_tickets ?></div>
                <div class="stat-label">Waiting</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card border-start border-success border-5">
                <div class="stat-number text-success"><?= $completed_tickets ?></div>
                <div class="stat-label">Completed</div>
            </div>
        </div>
    </div>

    <!-- Recent Tickets Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Latest Tickets (5)</h5>
            <a href="assignee_my_tickets.php" class="btn btn-success btn-sm">View All →</a>
        </div>
        <div class="card-body p-0">
            <?php if ($recent_tickets->num_rows > 0): ?>
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Ticket</th>
                        <th>Requester</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Quick Update</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($t = $recent_tickets->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?= sprintf("%03d", $i++) ?></strong></td>
                        <td><a href="tickets/view.php?id=<?= $t['id'] ?>" class="text-decoration-none"><?= htmlspecialchars($t['subject']) ?></a></td>
                        <td><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></td>
                        <td><span class="badge bg-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'secondary') ?>"><?= ucfirst($t['priority']) ?></span></td>
                        <td>
                            <span class="badge bg-<?= 
                                $t['status']=='completed' ? 'success' :
                                ($t['status']=='onhold' ? 'secondary' :
                                ($t['status']=='pending' ? 'warning' : 'primary'))
                            ?>">
                                <?= ucwords(str_replace('inprogress', 'In Progress', $t['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <select class="form-select form-select-sm status-changer" data-id="<?= $t['id'] ?>">
                                <option value="">Change...</option>
                                <option value="pending" <?= $t['status']=='pending'?'selected':'' ?>>Pending</option>
                                <option value="inprogress" <?= $t['status']=='inprogress'?'selected':'' ?>>In Progress</option>
                                <option value="onhold" <?= $t['status']=='onhold'?'selected':'' ?>>On Hold</option>
                                <option value="completed" <?= $t['status']=='completed'?'selected':'' ?>>Completed</option>
                            </select>
                        </td>
                        <td><a href="tickets/view.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success">Open</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1"></i>
                <p>No tickets assigned yet.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.status-changer').forEach(el => {
    el.addEventListener('change', function() {
        if (!this.value) return;
        fetch('', {
            method: 'POST',
            body: new URLSearchParams({
                ticket_id: this.dataset.id,
                new_status: this.value
            })
        })
        .then(r => r.json())
        .then(res => { if (res.success) location.reload(); });
    });
});
</script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>