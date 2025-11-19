<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$fullName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$fullName = $fullName ?: "User";
$email    = $_SESSION['email'] ?? "user@example.com";


$stmt = $conn->prepare("
    SELECT 
        t.id, t.subject, t.status, t.priority, t.team, t.created_at,
        CONCAT(r.first_name, ' ', r.last_name) as requester_name,
        a.assigned_to,
        CONCAT(ag.first_name, ' ', ag.last_name) as agent_name
    FROM tickets t
    LEFT JOIN users r ON t.requester_id = r.id
    LEFT JOIN users ag ON t.assigned_to = ag.id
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
    <title>Unassigned & Assigned Tickets - Helpdesk</title>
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
        .assigned-badge { background: #d4edda; color: #155724; }
        .unassigned-badge { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="alltickets.php">All Tickets</a>
    <a href="unassigned.php" class="active">Assignment Overview</a>
    <a href="#">Pending</a>
    <a href="create.php">Create Ticket</a>
    <a href="#">Team Members</a>
</div>

<div class="topbar">
    <div><strong>Assignment Overview</strong></div>
    <div class="d-flex align-items-center">
        <span class="fw-bold me-3"><?php echo htmlspecialchars($fullName); ?></span>
        <div class="profile-dropdown">
            <button class="profile-btn" data-bs-toggle="dropdown">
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
    <h3 class="mb-4">All Tickets - Assignment Status</h3>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <?php if ($tickets->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Subject</th>
                            <th>Requester</th>
                            <th>Priority</th>
                            <th>Team</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        while ($t = $tickets->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><strong>#<?php echo $counter++; ?></strong></td>
                            <td>
                                <a href="tickets/view.php?id=<?php echo $t['id']; ?>" class="text-decoration-none">
                                    <?php echo htmlspecialchars($t['subject']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($t['requester_name']); ?></td>
                            <td>
                                <span class="text-<?php echo $t['priority']=='high'?'danger':($t['priority']=='medium'?'warning':'success'); ?> fw-bold">
                                    <?php echo ucfirst($t['priority']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($t['team']); ?></td>
                            <td>
                                <span class="badge rounded-pill <?php 
                                    echo $t['status']=='completed' ? 'bg-success' : 
                                        ($t['status']=='pending' ? 'bg-warning' : 'bg-primary'); 
                                ?>">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($t['assigned_to'] && $t['agent_name']): ?>
                                    <span class="badge assigned-badge">
                                        <?php echo htmlspecialchars($t['agent_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge unassigned-badge">
                                        Unassigned
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date("d M Y", strtotime($t['created_at'])); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#modal<?php echo $t['id']; ?>">
                                    View
                                </button>
                            </td>
                        </tr>

                      
                        <div class="modal fade" id="modal<?php echo $t['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header <?php echo $t['assigned_to'] ? 'bg-success' : 'bg-warning'; ?> text-white">
                                        <h5 class="modal-title">
                                            Ticket #<?php echo $t['id']; ?> - <?php echo htmlspecialchars($t['subject']); ?>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong>Requester:</strong> <?php echo htmlspecialchars($t['requester_name']); ?></p>
                                        <p><strong>Assigned To:</strong> 
                                            <strong><?php echo $t['agent_name'] ? htmlspecialchars($t['agent_name']) : '<span class="text-danger">Unassigned</span>'; ?></strong>
                                        </p>
                                        <hr>
                                        <p><strong>Description:</strong></p>
                                        <div class="bg-light p-3 rounded">
                                            <?php echo nl2br(htmlspecialchars($t['description'] ?? 'No description.')); ?>
                                        </div>
                                        <div class="mt-3 small text-muted">
                                            Priority: <?php echo ucfirst($t['priority']); ?> | 
                                            Team: <?php echo htmlspecialchars($t['team']); ?> | 
                                            Created: <?php echo date("d M Y, h:i A", strtotime($t['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <a href="tickets/view.php?id=<?php echo $t['id']; ?>" class="btn btn-primary">
                                            <?php echo $t['assigned_to'] ? 'Open Ticket' : 'Take This Ticket'; ?>
                                        </a>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php 
$stmt->close();
$conn->close();
?>