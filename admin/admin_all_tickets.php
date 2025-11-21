<?php
session_start();
require "../config.php";

$base_path = '/';
if (dirname($_SERVER['SCRIPT_NAME']) !== '/') {
    $base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '\\/') . '/';
}
define('BASE_PATH', $base_path);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];
$admin_id = $_SESSION['user_id']; // Admin is the requester

$success = $error = "";

if ($_POST && isset($_POST['add_ticket'])) {
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'];
    $team = !empty($_POST['team']) ? trim($_POST['team']) : NULL;

    if (empty($subject) || empty($description)) {
        $error = "Subject and description are required.";
    } elseif (!in_array($priority, ['low', 'medium', 'high'])) {
        $error = "Invalid priority.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tickets (subject, description, priority, team, requester_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssi", $subject, $description, $priority, $team, $admin_id);
        if ($stmt->execute()) {
            $success = "New ticket created successfully!";
        } else {
            $error = "Failed to create ticket.";
        }
        $stmt->close();
    }
}

// Handle Unassign Ticket
if (isset($_POST['unassign_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $check = $conn->prepare("SELECT assignee_id FROM tickets WHERE id = ? AND deleted_at IS NULL");
    $check->bind_param("i", $ticket_id);
    $check->execute();
    $result = $check->get_result()->fetch_assoc();

    if ($result && $result['assignee_id'] === null) {
        $error = "This ticket is already unassigned!";
    } else {
        $stmt = $conn->prepare("UPDATE tickets SET assignee_id = NULL, assigned_at = NULL WHERE id = ?");
        $stmt->bind_param("i", $ticket_id);
        if ($stmt->execute()) {
            $success = "Ticket successfully unassigned!";
        } else {
            $error = "Failed to unassign ticket.";
        }
        $stmt->close();
    }
    $check->close();
}

// Handle Delete Ticket
if (isset($_POST['delete_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $stmt = $conn->prepare("UPDATE tickets SET deleted_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $success = "Ticket deleted successfully!";
}

// Handle Edit Ticket
if (isset($_POST['edit_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'];
    $team = !empty($_POST['team']) ? trim($_POST['team']) : NULL;

    $stmt = $conn->prepare("UPDATE tickets SET subject = ?, description = ?, priority = ?, team = ?, assignee_id = NULL WHERE id = ?");
    $stmt->bind_param("ssssi", $subject, $description, $priority, $team, $ticket_id);
    $stmt->execute();
    $success = "Ticket updated successfully!";
}

// Fetch all tickets
$stmt = $conn->prepare("
    SELECT t.id, t.subject, t.description, t.priority, t.team, t.created_at, t.assignee_id,
           u1.first_name AS req_first, u1.last_name AS req_last,
           u2.first_name AS ass_first, u2.last_name AS ass_last
    FROM tickets t
    LEFT JOIN users u1 ON t.requester_id = u1.id
    LEFT JOIN users u2 ON t.assignee_id = u2.id
    WHERE t.deleted_at IS NULL
    ORDER BY t.created_at DESC
");
$stmt->execute();
$tickets = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Tickets - Admin Panel</title>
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
        .badge-unassigned { background: #6c757d; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>
    <a href="<?= BASE_PATH ?>admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
    <div class="section-title">Ticket Management</div>
    <a href="<?= BASE_PATH ?>admin_all_tickets.php" class="active"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="<?= BASE_PATH ?>assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>
    <div class="section-title">User Management</div>
    <a href="<?= BASE_PATH ?>manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="<?= BASE_PATH ?>manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>
    <a href="manage_admins.php"><i class="bi bi-shield-shaded me-2"></i> Manage Administrator</a>
    <div class="section-title">System</div>
    <a href="<?= BASE_PATH ?>settings.php"><i class="bi bi-gear me-2"></i> Settings</a>
    <a href="<?= BASE_PATH ?>activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="<?= BASE_PATH ?>../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Admin / All Tickets</strong></div>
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
                <li><a class="dropdown-item" href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_PATH ?>../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>All Tickets (<?= $tickets->num_rows ?>)</h2>
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addTicketModal">
            <i class="bi bi-plus-circle"></i> Create Ticket
        </button>
    </div>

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

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <?php if ($tickets->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>S.No</th>
                            <th>Subject</th>
                            <th>Requester</th>
                            <th>Assignee</th>
                            <th>Department</th>
                            <th>Priority</th>
                            <th>Created</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $serial = 1; while ($t = $tickets->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $serial++ ?></strong></td>
                            <td><?= htmlspecialchars($t['subject']) ?></td>
                            <td><?= htmlspecialchars($t['req_first'] . ' ' . $t['req_last']) ?></td>
                            <td>
                                <?php if ($t['ass_first']): ?>
                                    <?= htmlspecialchars($t['ass_first'] . ' ' . $t['ass_last']) ?>
                                <?php else: ?>
                                    <span class="text-muted">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-info"><?= $t['team'] ?: 'Not Set' ?></span></td>
                            <td>
                                <span class="text-<?= $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success') ?>">
                                    <?= ucfirst($t['priority']) ?>
                                </span>
                            </td>
                            <td><?= date("d M Y", strtotime($t['created_at'])) ?></td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-link text-dark" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editModal<?= $t['id'] ?>"><i class="bi bi-pencil me-2"></i>Edit Ticket</a></li>
                                        <?php if ($t['assignee_id']): ?>
                                        <li><a class="dropdown-item text-warning" href="#" data-bs-toggle="modal" data-bs-target="#unassignModal<?= $t['id'] ?>"><i class="bi bi-person-x me-2"></i>Unassign</a></li>
                                        <?php endif; ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $t['id'] ?>"><i class="bi bi-trash me-2"></i>Delete Ticket</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="editModal<?= $t['id'] ?>">
                            <div class="modal-dialog modal-lg">
                                <form method="POST">
                                    <div class="modal-content">
                                        <div class="modal-header bg-primary text-white">
                                            <h5><i class="bi bi-pencil"></i> Edit Ticket #<?= $t['id'] ?></h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                            <div class="mb-3">
                                                <label>Subject</label>
                                                <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($t['subject']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label>Description</label>
                                                <textarea name="description" class="form-control" rows="6" required><?= htmlspecialchars($t['description']) ?></textarea>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label>Priority</label>
                                                    <select name="priority" class="form-select">
                                                        <option value="low" <?= $t['priority']=='low'?'selected':'' ?>>Low</option>
                                                        <option value="medium" <?= $t['priority']=='medium'?'selected':'' ?>>Medium</option>
                                                        <option value="high" <?= $t['priority']=='high'?'selected':'' ?>>High</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label>Department</label>
                                                    <select name="team" class="form-select">
                                                        <option value="">-- No Department --</option>
                                                        <option value="Support" <?= $t['team']=='Support'?'selected':'' ?>>Support</option>
                                                        <option value="Technical" <?= $t['team']=='Technical'?'selected':'' ?>>Technical</option>
                                                        <option value="Billing" <?= $t['team']=='Billing'?'selected':'' ?>>Billing</option>
                                                        <option value="Sales" <?= $t['team']=='Sales'?'selected':'' ?>>Sales</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" name="edit_ticket" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <?php if ($t['assignee_id']): ?>
                        <div class="modal fade" id="unassignModal<?= $t['id'] ?>">
                            <div class="modal-dialog">
                                <form method="POST">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning text-dark">
                                            <h5><i class="bi bi-person-x"></i> Unassign Ticket</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                            <p>Unassign from <strong><?= htmlspecialchars($t['ass_first'] . ' ' . $t['ass_last']) ?></strong>?</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" name="unassign_ticket" class="btn btn-warning">Yes, Unassign</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="modal fade" id="deleteModal<?= $t['id'] ?>">
                            <div class="modal-dialog">
                                <form method="POST">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5><i class="bi bi-trash"></i> Delete Ticket</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                            <p>Delete <strong>#<?= $t['id'] ?> - <?= htmlspecialchars($t['subject']) ?></strong>?</p>
                                            <small class="text-danger">This cannot be undone.</small>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" name="delete_ticket" class="btn btn-danger">Yes, Delete</button>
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
                <i class="bi bi-inbox fs-1"></i>
                <h5>No tickets found</h5>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="addTicketModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Create New Ticket</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Created by:</strong> <?= htmlspecialchars($adminName) ?> (Admin)</p>
                    <div class="row g-3">
                        <div class="col-12">
                            <label>Subject</label>
                            <input type="text" name="subject" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="6" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label>Priority</label>
                            <select name="priority" class="form-select" required>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label>Department</label>
                            <select name="team" class="form-select">
                                <option value="">-- No Department --</option>
                                <option>Support</option>
                                <option>Technical</option>
                                <option>Billing</option>
                                <option>Sales</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_ticket" class="btn btn-success">Create Ticket</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $stmt->close(); $conn->close(); ?>