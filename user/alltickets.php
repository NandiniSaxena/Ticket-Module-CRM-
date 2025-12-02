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

if ($_SESSION['role'] === 'Admin') {
    header("Location: ../admin/admin_dashboard.php");
    exit();
}

$fullName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$email    = $_SESSION['email'];
$user_id  = $_SESSION['user_id'];

$success = $error = "";

if ($_POST && isset($_POST['edit_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $subject = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $priority = $_POST['priority'];

    if (empty($subject) || empty($description)) {
        $error = "Subject and description are required.";
    } elseif (!in_array($priority, ['low', 'medium', 'high'])) {
        $error = "Invalid priority.";
    } else {
        $check = $conn->prepare("
            SELECT id FROM tickets 
            WHERE requester_id = ? 
              AND id != ? 
              AND (subject = ? OR description = ?)
              AND deleted_at IS NULL
        ");
        $check->bind_param("iiss", $user_id, $ticket_id, $subject, $description);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "You already have another ticket with this Subject or Description.";
        } else {
            $stmt = $conn->prepare("UPDATE tickets 
                SET subject = ?, description = ?, priority = ? 
                WHERE id = ? AND requester_id = ?");
            $stmt->bind_param("sssii", $subject, $description, $priority, $ticket_id, $user_id);

            if ($stmt->execute()) {
                $success = "Ticket updated successfully!";
            } else {
                $error = "Failed to update ticket.";
            }

            $stmt->close();
        }

        $check->close();
    }
}

if ($_POST && isset($_POST['delete_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $stmt = $conn->prepare("UPDATE tickets SET deleted_at = NOW() WHERE id = ? AND requester_id = ?");
    $stmt->bind_param("ii", $ticket_id, $user_id);

    if ($stmt->execute()) {
        $success = "Ticket deleted successfully.";
    } else {
        $error = "Failed to delete ticket.";
    }
    $stmt->close();
}

$stmt = $conn->prepare("
    SELECT id, subject, description, status, priority, team, created_at 
    FROM tickets 
    WHERE requester_id = ? AND deleted_at IS NULL 
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Tickets - Helpdesk</title>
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
.sidebar a:hover, .sidebar a.active { background: #2d3238; color: white; border-left-color: #0d6efd; }

/* Topbar */
.topbar {
    height: 60px; background: #fff; margin-left: 230px; display: flex;
    align-items: center; justify-content: space-between; padding: 0 25px;
    border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 230px); z-index: 999;
}

/* Content */
.content { margin-left: 240px; padding: 90px 30px 30px; }

/* Status badges */
.status-btn {
    padding: 6px 16px; border-radius: 50px; font-size: 13px; font-weight: 600; pointer-events: none;
}
.status-pending    { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
.status-inprogress { background: #d1ecf1; color: #0c5460; border: 1px solid #b8daff; }
.status-completed  { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.status-onhold     { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

/* Limit column width and wrap text */
.table td.subject-col,
.table td.desc-col {
    max-width: 200px;       /* subject column width */
    white-space: normal;    /* allow wrapping */
    word-wrap: break-word;
}

.table td.desc-col {
    max-width: 300px;       /* description column width */
}

/* Mobile */
@media (max-width: 991px) {
    .sidebar { left: -250px; width: 230px; }
    .sidebar.show { left: 0; }
    .topbar { margin-left: 0; width: 100%; padding: 0 15px; }
    .content { margin-left: 0; padding: 90px 15px 15px; }
    .hamburger { font-size: 1.8rem; cursor: pointer; margin-right: 15px; }
    table { font-size: 0.9rem; }
}
</style>
</head>
<body>

<div class="sidebar" id="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="alltickets.php" class="active">All Tickets</a>
    <a href="unassigned.php">Unassigned</a>
    <a href="pending.php">Pending</a>
    <a href="create.php">Create Ticket</a>
    <a href="profile.php">My Profile</a>
</div>

<div class="topbar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center">
        <span class="hamburger d-lg-none" onclick="toggleSidebar()">&#9776;</span>
        <strong>My Tickets</strong>
    </div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3"><?= htmlspecialchars($fullName); ?></span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center">
                    <div class="fw-bold"><?= htmlspecialchars($fullName); ?></div>
                    <small><?= htmlspecialchars($email); ?></small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                <li><a class="dropdown-item text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
        <h3>My Support Tickets</h3>
        <a href="create.php" class="btn btn-primary mt-2 mt-md-0">New Ticket</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>S.No</th>
                            <th>Subject</th>
                            <th>Description</th>
                            <th>Priority</th>
                            <th>Team</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $serial = 1;
                    while ($row = $result->fetch_assoc()):
                    ?>
                        <tr>
                            <td><strong><?= $serial++ ?></strong></td>
                            <td class="subject-col">
                                <a href="#" class="text-decoration-none text-dark" data-bs-toggle="modal" data-bs-target="#viewModal<?= $row['id'] ?>">
                                    <?= htmlspecialchars($row['subject']) ?>
                                </a>
                            </td>
                            <td class="desc-col"><?= htmlspecialchars($row['description']) ?></td>
                            <td><span class="text-<?= $row['priority']=='high'?'danger':($row['priority']=='medium'?'warning':'success') ?> fw-bold"><?= ucfirst($row['priority']) ?></span></td>
                            <td><?= htmlspecialchars($row['team']) ?></td>
                            <td><span class="status-btn status-<?= $row['status'] ?>"><?= $row['status']=='inprogress'?'In Progress':($row['status']=='onhold'?'On Hold':ucfirst($row['status'])) ?></span></td>
                            <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary mb-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-outline-danger mb-1" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $row['id'] ?>"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>

                        <!-- View Modal -->
                        <div class="modal fade" id="viewModal<?= $row['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title">Ticket #<?= $row['id'] ?> - <?= htmlspecialchars($row['subject']) ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong>Description:</strong></p>
                                        <div class="bg-light p-3 rounded mb-3"><?= nl2br(htmlspecialchars($row['description'])) ?></div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Priority:</strong> <span class="text-<?= $row['priority']=='high'?'danger':($row['priority']=='medium'?'warning':'success') ?>"><?= ucfirst($row['priority']) ?></span></p>
                                                <p><strong>Team:</strong> <?= htmlspecialchars($row['team']) ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>Status:</strong> <span class="status-btn status-<?= $row['status'] ?>"><?= $row['status']=='inprogress'?'In Progress':($row['status']=='onhold'?'On Hold':ucfirst($row['status'])) ?></span></p>
                                                <p><strong>Created:</strong> <?= date("d M Y, h:i A", strtotime($row['created_at'])) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <form method="POST">
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning text-dark">
                                            <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Ticket #<?= $row['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="ticket_id" value="<?= $row['id'] ?>">
                                            <div class="mb-3"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($row['subject']) ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="6" required><?= htmlspecialchars($row['description']) ?></textarea></div>
                                            <div class="mb-3"><label class="form-label">Priority</label>
                                                <select name="priority" class="form-select">
                                                    <option value="low" <?= $row['priority']=='low'?'selected':'' ?>>Low</option>
                                                    <option value="medium" <?= $row['priority']=='medium'?'selected':'' ?>>Medium</option>
                                                    <option value="high" <?= $row['priority']=='high'?'selected':'' ?>>High</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="submit" name="edit_ticket" class="btn btn-warning">Save Changes</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Delete Modal -->
                        <div class="modal fade" id="deleteModal<?= $row['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title"><i class="bi bi-trash"></i> Delete Ticket</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <input type="hidden" name="ticket_id" value="<?= $row['id'] ?>">
                                            <p>Are you sure you want to delete this ticket?</p>
                                            <p class="text-danger"><strong><?= htmlspecialchars($row['subject']) ?></strong></p>
                                            <p class="text-muted small">This action cannot be undone.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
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
                <h5 class="mt-3">No tickets yet</h5>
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
