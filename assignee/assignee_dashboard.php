<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Assignee') {
    header("Location: ../login.php");
    exit();
}

$assignee_id = $_SESSION['user_id'];
$assigneeName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'update_status') {
        $ticket_id = (int)$_POST['ticket_id'];
        $new_status = $_POST['new_status'];

        if (in_array($new_status, ['pending', 'inprogress', 'completed', 'onhold'])) {
            $stmt = $conn->prepare("UPDATE tickets SET status = ? WHERE id = ? AND assignee_id = ?");
            $stmt->bind_param("sii", $new_status, $ticket_id, $assignee_id);
            $success = $stmt->execute();

            $counts = [
                'total'      => $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND deleted_at IS NULL")->fetch_row()[0],
                'inprogress' => $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='inprogress' AND deleted_at IS NULL")->fetch_row()[0],
                'pending'    => $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='pending' AND deleted_at IS NULL")->fetch_row()[0],
                'onhold'     => $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='onhold' AND deleted_at IS NULL")->fetch_row()[0],
                'completed'  => $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='completed' AND deleted_at IS NULL")->fetch_row()[0],
            ];
            $counts['waiting'] = $counts['pending'] + $counts['onhold'];

            echo json_encode(['success' => $success, 'counts' => $counts]);
        }
        exit();
    }

    if ($_POST['action'] === 'get_ticket') {
        $ticket_id = (int)$_POST['ticket_id'];
        $stmt = $conn->prepare("
            SELECT t.id, t.subject, t.description, t.priority, t.status, t.created_at,
                   u.first_name, u.last_name
            FROM tickets t
            LEFT JOIN users u ON t.requester_id = u.id
            WHERE t.id = ? AND t.assignee_id = ?
        ");
        $stmt->bind_param("ii", $ticket_id, $assignee_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        echo json_encode($result ?: ['error' => 'Not found']);
        exit();
    }
}

// Fetch counts
$total_my_tickets   = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND deleted_at IS NULL")->fetch_row()[0];
$inprogress_tickets = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='inprogress' AND deleted_at IS NULL")->fetch_row()[0];
$pending_tickets    = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='pending' AND deleted_at IS NULL")->fetch_row()[0];
$onhold_tickets     = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='onhold' AND deleted_at IS NULL")->fetch_row()[0];
$completed_tickets  = $conn->query("SELECT COUNT(*) FROM tickets WHERE assignee_id = $assignee_id AND status='completed' AND deleted_at IS NULL")->fetch_row()[0];

// Fetch latest tickets
$stmt = $conn->prepare("
    SELECT t.id, t.subject, t.description,t.status, t.priority, t.created_at, u.first_name, u.last_name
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
        .sidebar { width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0; color: white; padding-top: 20px; overflow-y: auto; }
        .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #28a745; }
        .sidebar a { padding: 14px 25px; display: block; color: #c9c9c9; font-size: 15px; text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #2d3238; color: white; border-left-color: #28a745; }
        .topbar { height: 60px; background: #fff; margin-left: 250px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 250px); z-index: 999; }
        .content { margin-left: 260px; padding: 90px 30px 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); text-align: center; transition: all 0.4s; height: 100%; }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 12px 30px rgba(0,0,0,0.15); }
        .stat-number { font-size: 2.8rem; font-weight: bold; }
        .btn-open { background: linear-gradient(135deg, #667eea, #764ba2); border: none; color: white; }
        .btn-open:hover { background: linear-gradient(135deg, #764ba2, #667eea); color: white; }
        .modal-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .wrap-100 {
    max-width: 100px;
    white-space: normal !important;
    word-wrap: break-word;
}

.wrap-200 {
    max-width: 200px;
    white-space: normal !important;
    word-wrap: break-word;
}
.modal-title {
     white-space: normal !important;
    overflow-wrap: break-word !important;
    word-break: break-word !important;
    max-width: 90%;
}

.modal-wrap-200 {
    max-width: 800px;
    white-space: normal !important;
    word-wrap: break-word;
}


    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-headset"></i> Agent Panel</h4>
    <a href="assignee_dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <a href="assignee_my_tickets.php"><i class="bi bi-ticket-perforated me-2"></i> All My Tickets (<span id="count-total"><?= $total_my_tickets ?></span>)</a>
    <a href="assignee_inprogress.php"><i class="bi bi-hourglass-split me-2"></i> In Progress (<span id="count-inprogress"><?= $inprogress_tickets ?></span>)</a>
    <a href="assignee_pending.php"><i class="bi bi-clock me-2"></i> Pending (<span id="count-pending"><?= $pending_tickets ?></span>)</a>
    <a href="assignee_onhold.php"><i class="bi bi-pause-circle me-2"></i> On Hold (<span id="count-onhold"><?= $onhold_tickets ?></span>)</a>
    <a href="assignee_completed.php"><i class="bi bi-check2-circle me-2"></i> Completed (<span id="count-completed"><?= $completed_tickets ?></span>)</a>
    <a href="../logout.php" class="text-warning"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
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
                <li><a class="dropdown-item text-warning" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <h2 class="mb-4">Welcome back, <span class="text-success"><?= htmlspecialchars($_SESSION['first_name']) ?>!</span></h2>

    <div class="row g-4 mb-5">
        <div class="col-md-3"><div class="stat-card border-start border-primary border-5"><div class="stat-number text-primary" id="stat-total"><?= $total_my_tickets ?></div><div class="stat-label">Total Assigned</div></div></div>
        <div class="col-md-3"><div class="stat-card border-start border-warning border-5"><div class="stat-number text-warning" id="stat-inprogress"><?= $inprogress_tickets ?></div><div class="stat-label">In Progress</div></div></div>
        <div class="col-md-3"><div class="stat-card border-start border-secondary border-5"><div class="stat-number text-secondary" id="stat-waiting"><?= $pending_tickets + $onhold_tickets ?></div><div class="stat-label">Waiting</div></div></div>
        <div class="col-md-3"><div class="stat-card border-start border-success border-5"><div class="stat-number text-success" id="stat-completed"><?= $completed_tickets ?></div><div class="stat-label">Completed</div></div></div>
    </div>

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
                        <th>S.No</th>
                        <th>Ticket</th>
                        <th>Description</th>
                        <th>Requester</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Quick Update</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($t = $recent_tickets->fetch_assoc()): 
                        $status_text = ucwords(str_replace('inprogress', 'In Progress', $t['status']));
                        $status_color = match($t['status']) {
                            'completed' => 'bg-success',
                            'onhold'    => 'bg-secondary',
                            'pending'   => 'bg-warning text-dark',
                            default     => 'bg-primary'
                        };
                    ?>
                    <tr>
                        <td><strong><?= sprintf("%03d", $i++) ?></strong></td>
                       <td class="wrap-100"><?= htmlspecialchars($t['subject']) ?></td>

<td class="wrap-200">
    <?= htmlspecialchars(substr($t['description'], 0, 200)) ?>
</td>

                        <td><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></td>
                        <td><span class="badge bg-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'secondary') ?>"><?= ucfirst($t['priority']) ?></span></td>
                        <td>
                            <span class="badge <?= $status_color ?> status-badge" data-ticket-id="<?= $t['id'] ?>">
                                <?= $status_text ?>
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
                        <td>
                            <button class="btn btn-sm btn-open view-ticket" data-id="<?= $t['id'] ?>">Open</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="text-center py-5 text-muted"><p>No tickets assigned yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="ticketModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white">
                <h5 class="modal-title"><strong>Ticket #<span id="modalTicketId"></span></strong> - <span id="modalSubject" class="modal-wrap-100"></span>

                <!-- <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button> -->
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p class="mb-2"><strong><i class="bi bi-person"></i> Requester:</strong> <span id="modalRequester"></span></p>
                        <p class="mb-2"><strong><i class="bi bi-calendar"></i> Created:</strong> <span id="modalCreated"></span></p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-2"><strong>Priority:</strong> <span id="modalPriority" class="badge"></span></p>
                        <p class="mb-2"><strong>Status:</strong> <span id="modalStatus" class="badge"></span></p>
                    </div>
                </div>
                <hr>
                <h6><i class="bi bi-file-text"></i> Description</h6>
               <div id="modalDescription" class="bg-light p-4 rounded border modal-wrap-200" 
     style="min-height: 120px; line-height: 1.7;"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const modal = new bootstrap.Modal('#ticketModal');

document.querySelectorAll('.status-changer').forEach(sel => {
    sel.addEventListener('change', function() {
        const ticketId = this.dataset.id;
        const newStatus = this.value;
        if (!newStatus) return;

        const badge = document.querySelector(`.status-badge[data-ticket-id="${ticketId}"]`);
        if (!badge) return;

        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_status&ticket_id=${ticketId}&new_status=${newStatus}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const textMap = { pending: 'Pending', inprogress: 'In Progress', onhold: 'On Hold', completed: 'Completed' };
                const colorMap = {
                    pending: 'bg-warning text-dark',
                    inprogress: 'bg-primary',
                    onhold: 'bg-secondary',
                    completed: 'bg-success'
                };

                badge.className = 'badge';
                badge.classList.add(...colorMap[newStatus].split(' '));
                badge.textContent = textMap[newStatus];

                document.getElementById('count-total').textContent = data.counts.total;
                document.getElementById('count-inprogress').textContent = data.counts.inprogress;
                document.getElementById('count-pending').textContent = data.counts.pending;
                document.getElementById('count-onhold').textContent = data.counts.onhold;
                document.getElementById('count-completed').textContent = data.counts.completed;
                document.getElementById('stat-total').textContent = data.counts.total;
                document.getElementById('stat-inprogress').textContent = data.counts.inprogress;
                document.getElementById('stat-waiting').textContent = data.counts.waiting;
                document.getElementById('stat-completed').textContent = data.counts.completed;

                this.value = newStatus; // Keep select synced
                this.closest('tr').style.backgroundColor = '#d4edda';
                setTimeout(() => this.closest('tr').style.backgroundColor = '', 800);
            }
        });
    });
});

document.querySelectorAll('.view-ticket').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id;
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=get_ticket&ticket_id=${id}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.subject) {
                document.getElementById('modalTicketId').textContent = data.id;
                document.getElementById('modalSubject').textContent = data.subject;
                document.getElementById('modalRequester').textContent = data.first_name + ' ' + data.last_name;
                document.getElementById('modalCreated').textContent = new Date(data.created_at).toLocaleDateString('en-GB');

                const prioBadge = document.getElementById('modalPriority');
                prioBadge.textContent = data.priority.toUpperCase();
                prioBadge.className = 'badge bg-' + (data.priority === 'high' ? 'danger' : (data.priority === 'medium' ? 'warning' : 'success'));

                const statusBadge = document.getElementById('modalStatus');
                const st = data.status;
                const statusText = st === 'inprogress' ? 'In Progress' : st.charAt(0).toUpperCase() + st.slice(1);
                const statusColor = st === 'completed' ? 'bg-success' : 
                                  (st === 'onhold' ? 'bg-secondary' : 
                                  (st === 'pending' ? 'bg-warning text-dark' : 'bg-primary'));
                statusBadge.textContent = statusText;
                statusBadge.className = 'badge ' + statusColor;

                document.getElementById('modalDescription').innerHTML = data.description ? 
                    data.description.replace(/\n/g, '<br>') : '<em class="text-muted">No description provided.</em>';

                modal.show();
            }
        });
    });
});
</script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>
