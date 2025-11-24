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

// Handle assignment with department check
if ($_POST && isset($_POST['ticket_id']) && isset($_POST['assignee_id'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $assignee_id = (int)$_POST['assignee_id'];

    // First get ticket team and assignee department
    $check = $conn->prepare("
        SELECT t.team, u.department 
        FROM tickets t 
        LEFT JOIN users u ON u.id = ?
        WHERE t.id = ? AND t.assignee_id IS NULL AND t.deleted_at IS NULL
    ");
    $check->bind_param("ii", $assignee_id, $ticket_id);
    $check->execute();
    $result = $check->get_result()->fetch_assoc();

    if ($result && ($result['team'] === $result['department'] || empty($result['team']) || empty($result['department']))) {
        $stmt = $conn->prepare("UPDATE tickets SET assignee_id = ?, assigned_at = NOW() WHERE id = ? AND assignee_id IS NULL");
        $stmt->bind_param("ii", $assignee_id, $ticket_id);
        $success = $stmt->execute() && $stmt->affected_rows > 0;
        echo json_encode(['success' => $success]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Department mismatch']);
    }
    exit();
}

// Team filter
$team_filter = $_GET['team'] ?? '';

// Build condition for assignees
$team_condition = $team_filter ? "AND u.department = ?" : "";

// Fetch Assignees by team with current workload
$sql = "
    SELECT u.id, u.first_name, u.last_name, COALESCE(u.department, 'No Team') as team,
           COUNT(t.id) as current_load
    FROM users u
    LEFT JOIN tickets t ON u.id = t.assignee_id 
       AND t.status NOT IN ('completed','closed') 
       AND t.deleted_at IS NULL
    WHERE u.role = 'Assignee' $team_condition
    GROUP BY u.id
    ORDER BY team, current_load ASC, u.first_name
";
$stmt = $conn->prepare($sql);
if ($team_filter) $stmt->bind_param("s", $team_filter);
$stmt->execute();
$assignees = $stmt->get_result();

$team_ticket_filter = $team_filter ? "AND t.team = ?" : "";
$sql2 = "
    SELECT t.id, t.subject, t.priority, COALESCE(t.team, 'Not Set') as team, t.created_at,
           COALESCE(u1.first_name, 'Unknown') AS req_first, 
           COALESCE(u1.last_name, 'User') AS req_last
    FROM tickets t
    LEFT JOIN users u1 ON t.requester_id = u1.id
    WHERE t.assignee_id IS NULL AND t.deleted_at IS NULL $team_ticket_filter
    ORDER BY 
        CASE t.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END,
        t.created_at DESC
";
$stmt2 = $conn->prepare($sql2);
if ($team_filter) $stmt2->bind_param("s", $team_filter);
$stmt2->execute();
$unassigned_tickets = $stmt2->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Tickets - Admin Panel</title>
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
        .ticket-card { background: white; border-radius: 12px; padding: 15px; margin-bottom: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); cursor: grab; transition: all 0.2s; position: relative; }
        .ticket-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
        .ticket-card.dragging { opacity: 0.6; }
        .ticket-number { position: absolute; top: 8px; left: 8px; background: rgba(0,0,0,0.7); color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.9rem; z-index: 1; }
        .assignee-box { background: white; border: 2px dashed #ccc; border-radius: 15px; padding: 20px; text-align: center; min-height: 150px; transition: all 0.3s; }
        .assignee-box:hover, .assignee-box.drag-over { border-color: #0d6efd; background: #f0f8ff; }
        .priority-high { border-left: 5px solid #dc3545; }
        .priority-medium { border-left: 5px solid #ffc107; }
        .priority-low { border-left: 5px solid #28a745; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>
    <a href="admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <div class="section-title">Ticket Management</div>
    <a href="admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="assign_tickets.php" class="active"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>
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
    <div><strong>Admin / Assign Tickets</strong></div>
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
    <h2 class="mb-4">Assign Tickets to Assignees</h2>
    <p class="text-muted mb-4">Drag a ticket to an assignee or click to assign instantly. <strong>Only same department allowed!</strong></p>

    <div class="row mb-4">
        <div class="col-md-4">
            <label class="form-label fw-bold">Filter by Team</label>
            <select class="form-select form-select-lg" onchange="location = 'assign_tickets.php?team=' + this.value">
                <option value="">All Teams</option>
                <option value="Support" <?= $team_filter=='Support'?'selected':'' ?>>Support</option>
                <option value="Technical" <?= $team_filter=='Technical'?'selected':'' ?>>Technical</option>
                <option value="Billing" <?= $team_filter=='Billing'?'selected':'' ?>>Billing</option>
                <option value="Sales" <?= $team_filter=='Sales'?'selected':'' ?>>Sales</option>
            </select>
        </div>
    </div>

    <div class="row">
        <!-- Unassigned Tickets -->
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5>Unassigned Tickets (<?= $unassigned_tickets->num_rows ?>)</h5>
                </div>
                <div class="card-body p-3">
                    <?php if ($unassigned_tickets->num_rows > 0): ?>
                        <?php $counter = 1; while ($t = $unassigned_tickets->fetch_assoc()): ?>
                        <div class="ticket-card <?= $t['priority']=='high'?'priority-high':($t['priority']=='medium'?'priority-medium':'priority-low') ?>"
                             draggable="true" data-ticket-id="<?= $t['id'] ?>" data-ticket-team="<?= htmlspecialchars($t['team']) ?>">
                            <div class="ticket-number"><?= $counter++ ?></div>
                            <div style="padding-left: 40px;">
                                <strong><?= htmlspecialchars($t['subject']) ?></strong><br>
                                <small class="text-muted">
                                    By <?= htmlspecialchars($t['req_first'].' '.$t['req_last']) ?> 
                                    · Team: <strong><?= htmlspecialchars($t['team']) ?></strong>
                                </small>
                                <span class="badge bg-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success') ?> float-end">
                                    <?= ucfirst($t['priority']) ?>
                                </span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-5 text-success">
                            <i class="bi bi-check2-all fs-1"></i>
                            <h5>All tickets assigned!</h5>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Assignees -->
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5>Available Assignees (<?= $assignees->num_rows ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <?php while ($a = $assignees->fetch_assoc()): ?>
                        <div class="col-md-6">
                            <div class="assignee-box text-center" 
                                 data-assignee-id="<?= $a['id'] ?>" 
                                 data-assignee-dept="<?= htmlspecialchars($a['team']) ?>">
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($a['first_name'].' '.$a['last_name']) ?></h6>
                                <span class="badge bg-primary mb-3"><?= htmlspecialchars($a['team']) ?></span><br>
                                <small class="text-muted"><?= $a['current_load'] ?> active tickets</small>
                                <div class="mt-3">
                                    <i class="bi bi-arrow-down-circle fs-3 text-primary"></i>
                                    <p class="mt-2 text-primary fw-bold">Drop Here</p>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

let draggedTicket = null;

document.querySelectorAll('.ticket-card').forEach(card => {
    card.addEventListener('dragstart', e => {
        draggedTicket = card;
        setTimeout(() => card.classList.add('dragging'), 0);
    });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
});

document.querySelectorAll('.assignee-box').forEach(box => {
    box.addEventListener('dragover', e => e.preventDefault());
    box.addEventListener('dragenter', e => {
        e.preventDefault();
        const ticketTeam = draggedTicket?.dataset.ticketTeam || '';
        const assigneeDept = box.dataset.assigneeDept || '';
        if (ticketTeam === assigneeDept || !ticketTeam || !assigneeDept) {
            box.classList.add('drag-over');
        }
    });
    box.addEventListener('dragleave', () => box.classList.remove('drag-over'));
    box.addEventListener('drop', e => {
        e.preventDefault();
        box.classList.remove('drag-over');
        if (draggedTicket) {
            assignTicket(draggedTicket.dataset.ticketId, box.dataset.assigneeId, box);
        }
    });
    
    box.addEventListener('click', () => {
        if (draggedTicket) {
            assignTicket(draggedTicket.dataset.ticketId, box.dataset.assigneeId, box);
        }
    });
});

function assignTicket(ticketId, assigneeId, boxElement) {
    const ticketCard = document.querySelector(`[data-ticket-id="${ticketId}"]`);
    const ticketTeam = ticketCard.dataset.ticketTeam || '';
    const assigneeDept = boxElement.dataset.assigneeDept || '';

    if (ticketTeam && assigneeDept && ticketTeam !== assigneeDept) {
        alert(`Cannot assign: Ticket team (${ticketTeam}) ≠ Assignee department (${assigneeDept})`);
        return;
    }

    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'ticket_id=' + ticketId + '&assignee_id=' + assigneeId
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            ticketCard.style.opacity = '0.3';
            setTimeout(() => ticketCard.remove(), 500);
            alert('Ticket assigned successfully!');
        } else if (data.error) {
            alert('Assignment failed: ' + data.error);
        }
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
$stmt->close();
$stmt2->close();
$conn->close();
?>