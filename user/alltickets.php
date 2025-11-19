<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$fullName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$email    = $_SESSION['email'];
$user_id  = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT id, subject, status, priority, team, created_at 
    FROM tickets 
    WHERE requester_id = ? 
      AND deleted_at IS NULL 
    ORDER BY created_at ASC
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
        .content { margin-left: 240px; padding: 90px 30px 30px; }

        .status-btn {
            padding: 6px 16px; border-radius: 50px; font-size: 13px; font-weight: 600;
            pointer-events: none;
        }
        .status-pending    { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .status-inprogress { background: #d1ecf1; color: #0c5460; border: 1px solid #b8daff; }
        .status-completed  { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status-onhold     { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="alltickets.php">All Tickets</a>
    <a href="#">Unassigned</a>
    <a href="#">Pending</a>
    <a href="create.php" class="active">Create Ticket</a>
    <a href="#">Team Members</a>
</div>

<div class="topbar">
    <div><strong>My Tickets</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3"><?php echo htmlspecialchars($fullName); ?></span>
        <div class="dropdown">
            <button class="btn btn-link text-dark" data-bs-toggle="dropdown">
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>My Support Tickets</h3>
        <a href="create.php" class="btn btn-primary">New Ticket</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <?php if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Subject</th>
                            <th>Priority</th>
                            <th>Team</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $serial = 1;  // This is the only change
                        while ($row = $result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><strong>#<?php echo $serial++; ?></strong></td>   <!-- Only this line changed -->
                            <td>
                                <a href="tickets/view.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($row['subject']); ?>
                                </a>
                            </td>
                            <td>
                                <span class="text-<?php echo $row['priority']=='high'?'danger':($row['priority']=='medium'?'warning':'success'); ?> fw-bold">
                                    <?php echo ucfirst($row['priority']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($row['team']); ?></td>
                            <td>
                                <span class="status-btn status-<?php echo $row['status']; ?>">
                                    <?php echo $row['status']=='inprogress'?'In Progress':($row['status']=='onhold'?'On Hold':ucfirst($row['status'])); ?>
                                </span>
                            </td>
                            <td><?php echo date("d M Y", strtotime($row['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1"></i>
                <h5 class="mt-3">No tickets yet</h5>
                <p>Create your first support ticket!</p>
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