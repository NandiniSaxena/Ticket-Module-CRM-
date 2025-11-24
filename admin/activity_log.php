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

$activities = [];

$stmt = $conn->prepare("
    SELECT 
        t.id AS ticket_id,
        t.subject,
        t.status,
        t.priority,
        t.created_at,
        t.assigned_at,
        t.assignee_id,
        creator.first_name AS creator_fname,
        creator.last_name AS creator_lname,
        assignee.first_name AS assignee_fname,
        assignee.last_name AS assignee_lname
    FROM tickets t
    LEFT JOIN users creator ON t.requester_id = creator.id
    LEFT JOIN users assignee ON t.assignee_id = assignee.id
    WHERE t.deleted_at IS NULL
    ORDER BY t.created_at DESC
    LIMIT 50
");
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $creator = trim(($row['creator_fname'] ?? '') . ' ' . ($row['creator_lname'] ?? ''));
    $creator = $creator ?: 'Unknown User';

    $assignee = $row['assignee_id'] ? trim(($row['assignee_fname'] ?? '') . ' ' . ($row['assignee_lname'] ?? '')) : null;

    // Ticket Created
    $activities[] = [
        'icon' => 'bi-plus-circle-fill',
        'color' => 'bg-success',
        'text' => '<strong>' . htmlspecialchars($creator) . '</strong> created ticket <strong>#' . $row['ticket_id'] . '</strong>: ' . htmlspecialchars($row['subject']),
        'time' => $row['created_at']
    ];

    // Ticket Assigned
    if ($row['assignee_id'] && $assignee) {
        $activities[] = [
            'icon' => 'bi-person-check-fill',
            'color' => 'bg-primary',
            'text' => 'Ticket <strong>#' . $row['ticket_id'] . '</strong> assigned to <strong>' . htmlspecialchars($assignee) . '</strong>',
            'time' => $row['assigned_at'] ?: $row['created_at']
        ];
    }

    // Status Changed
    if ($row['status'] && $row['status'] !== 'open') {
        $activities[] = [
            'icon' => 'bi-tag-fill',
            'color' => 'bg-info',
            'text' => 'Ticket <strong>#' . $row['ticket_id'] . '</strong> marked as <strong>' . ucfirst($row['status']) . '</strong>',
            'time' => $row['assigned_at'] ?: $row['created_at']
        ];
    }
}

usort($activities, function($a, $b) {
    return strtotime($b['time']) <=> strtotime($a['time']);
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Activity Log - Admin Panel</title>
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
        .activity-item {
            padding: 18px 0; border-bottom: 1px solid #eee; display: flex; align-items: flex-start;
        }
        .activity-icon {
            width: 42px; height: 42px; border-radius: 50%; display: flex;
            align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>

    <a href="admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>

    <div class="section-title">Ticket Management</div>
    <a href="admin_all_tickets.php"><i class="bi bi-ticket-detailed me-2"></i> All Tickets</a>
    <a href="assign_tickets.php"><i class="bi bi-person-check me-2"></i> Assign Tickets</a>

    <div class="section-title">User Management</div>
    <a href="manage_users.php"><i class="bi bi-people me-2"></i> All Users</a>
    <a href="manage_assignees.php"><i class="bi bi-person-badge me-2"></i> All Assignees</a>
    <a href="manage_admins.php"><i class="bi bi-shield-shaded me-2"></i> Manage Administrator</a>

    <div class="section-title">System</div>
    <!--<a href="settings.php"><i class="bi bi-gear me-2"></i> Settings</a>-->
    <a href="activity_log.php" class="active"><i class="bi bi-clock-history me-2"></i> Activity Log</a>
    <a href="admin_profile.php"><i class="bi bi-person me-2"></i> My Profile</a>
    <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
    <div><strong>Admin / Activity Log</strong></div>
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
    <h2 class="mb-4">Activity Log</h2>
    <p class="text-muted mb-5">Recent ticket creations, assignments, and status updates.</p>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (empty($activities)): ?>
                <p class="text-center text-muted py-5">No activity recorded yet.</p>
            <?php else: ?>
                <?php foreach ($activities as $act): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?php echo $act['color']; ?> text-white me-3">
                            <i class="bi <?php echo $act['icon']; ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div><?php echo $act['text']; ?></div>
                            <small class="text-muted"><?php echo date("d M Y, h:i A", strtotime($act['time'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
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