<?php
session_start();
require "../config.php";

$base_path = '/';
if (dirname($_SERVER['SCRIPT_NAME']) !== '/') {
    $base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '\\/') . '/';
}
define('BASE_PATH', $base_path);

// Security
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: " . BASE_PATH . "../login.php");
    exit();
}

// Ensure department column exists
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'department'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN department VARCHAR(50) NULL DEFAULT NULL");
}
$conn->query("UPDATE users SET department = NULL WHERE role != 'Assignee'");

$success = $error = "";

if ($_POST) {

    /* -----------------------------------------
        MAKE USER AN ASSIGNEE (WITH TICKET DELETE)
    ------------------------------------------- */
    if (isset($_POST['make_assignee'])) {

        $user_id = (int)$_POST['user_id'];
        $department = trim($_POST['department']);

        if (in_array($department, ['Support', 'Technical', 'Billing', 'Sales'])) {

            // ------------- HARD DELETE ALL THEIR OLD TICKETS --------------
            $conn->query("DELETE FROM tickets WHERE requester_id = $user_id");
            // ----------------------------------------------------------------

            // Now convert to assignee
            $stmt = $conn->prepare("UPDATE users SET role = 'Assignee', department = ? WHERE id = ? AND role = 'User'");
            $stmt->bind_param("si", $department, $user_id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success = "New Assignee added successfully in <strong>$department</strong> department! All previous tickets were deleted.";
            } else {
                $error = "User already an assignee or not found.";
            }

            $stmt->close();

        } else {
            $error = "Invalid department.";
        }
    }

    /* -------------------------
       REMOVE ASSIGNEE
    --------------------------- */
    if (isset($_POST['remove_assignee'])) {
        $user_id = (int)$_POST['user_id'];

        $stmt = $conn->prepare("UPDATE users SET role = 'User', department = NULL WHERE id = ? AND role = 'Assignee'");
        $stmt->bind_param("i", $user_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $success = "Assignee removed successfully. User is now a regular User.";
        } else {
            $error = "Failed to remove assignee.";
        }

        $stmt->close();
    }
}

// Fetch all assignees
$stmt = $conn->prepare("
    SELECT u.id, u.first_name, u.last_name, u.email, u.department, u.created_at,
           COUNT(t.id) as assigned_tickets
    FROM users u
    LEFT JOIN tickets t ON u.id = t.assignee_id AND t.deleted_at IS NULL
    WHERE u.role = 'Assignee'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$stmt->execute();
$assignees = $stmt->get_result();

// Fetch normal users
$stmt2 = $conn->prepare("SELECT id, first_name, last_name, email FROM users WHERE role = 'User' ORDER BY created_at DESC");
$stmt2->execute();
$normal_users = $stmt2->get_result();

$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Assignees - Admin Panel</title>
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
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>
    <a href="<?= BASE_PATH ?>admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>

    <div class="section-title">Ticket Management</div>
    <a href="<?= BASE_PATH ?>admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="<?= BASE_PATH ?>assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>

    <div class="section-title">User Management</div>
    <a href="<?= BASE_PATH ?>manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="<?= BASE_PATH ?>manage_assignees.php" class="active"><i class="bi bi-person-badge me-2"></i> All Assignees</a>
    <a href="manage_admins.php"><i class="bi bi-shield-shaded me-2"></i> Manage Administrator</a>

    <div class="section-title">System</div>
    <!--<a href="<?= BASE_PATH ?>settings.php"><i class="bi bi-gear me-2"></i> Settings</a>-->
    <a href="<?= BASE_PATH ?>activity_log.php"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="<?= BASE_PATH ?>../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Admin / Manage Assignees</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3 text-primary"><?= htmlspecialchars($adminName) ?> (Admin)</span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-3"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-center fw-bold"><?= htmlspecialchars($adminName) ?></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= BASE_PATH ?>admin_profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item text-danger" href="<?= BASE_PATH ?>../logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>All Assignees (<?= $assignees->num_rows ?>)</h2>
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addAssigneeModal">
            <i class="bi bi-person-plus"></i> Add New Assignee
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
            <?php if ($assignees->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>S.No</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Joined</th>
                            <th>Active Tickets</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while ($a = $assignees->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><strong><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></strong></td>
                            <td><?= htmlspecialchars($a['email']) ?></td>
                            <td><span class="badge bg-primary"><?= $a['department'] ?></span></td>
                            <td><?= date("d M Y", strtotime($a['created_at'])) ?></td>
                            <td><span class="badge bg-info"><?= $a['assigned_tickets'] ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-outline-danger remove-assignee-btn"
                                    data-id="<?= $a['id'] ?>"
                                    data-name="<?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?>">
                                    <i class="bi bi-person-dash"></i> Remove
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-person-badge fs-1"></i>
                <h5>No assignees yet</h5>
                <p>Click the button above to add one!</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ADD ASSIGNEE MODAL -->
<div class="modal fade" id="addAssigneeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Add New Assignee</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Select a user and assign a department:</h6>

                <?php if ($normal_users->num_rows > 0): ?>
                <div class="table-responsive mt-3">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $normal_users->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <select class="form-select form-select-sm dept-select" data-user-id="<?= $u['id'] ?>">
                                        <option value="">Choose...</option>
                                        <option>Support</option>
                                        <option>Technical</option>
                                        <option>Billing</option>
                                        <option>Sales</option>
                                    </select>
                                </td>
                                <td>
                                    <button class="btn btn-success btn-sm assign-btn" data-user-id="<?= $u['id'] ?>" disabled>
                                        Add as Assignee
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted">No regular users available.</p>
                <?php endif; ?>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- REMOVE ASSIGNEE MODAL -->
<div class="modal fade" id="removeAssigneeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Remove Assignee</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to remove <strong><span id="removeName"></span></strong> as an assignee?</p>
                <p class="text-muted">They will become a normal user.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST">
                    <input type="hidden" name="user_id" id="removeUserId">
                    <button type="submit" name="remove_assignee" class="btn btn-danger">Yes, Remove</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.dept-select').forEach(select => {
    select.addEventListener('change', function() {
        const btn = this.closest('tr').querySelector('.assign-btn');
        btn.disabled = this.value === '';
        btn.dataset.department = this.value;
    });
});

document.querySelectorAll('.assign-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.userId;
        const department = this.dataset.department;

        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'make_assignee=1&user_id=' + userId + '&department=' + encodeURIComponent(department)
        }).then(() => location.reload());
    });
});

document.querySelectorAll('.remove-assignee-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.id;
        const name = this.dataset.name;

        document.getElementById('removeName').textContent = name;
        document.getElementById('removeUserId').value = userId;

        new bootstrap.Modal('#removeAssigneeModal').show();
    });
});
</script>

</body>
</html>

<?php
$stmt->close();
$stmt2->close();
$conn->close();
?>
