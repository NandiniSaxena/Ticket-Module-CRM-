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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject     = trim($_POST['subject']);
    $description = trim($_POST['description']);
    $priority    = $_POST['priority'];
    $team        = $_POST['team'];

    if (empty($subject) || empty($description)) {
        $error = "Subject and description are required!";
    } else {
        $check = $conn->prepare("
            SELECT id FROM tickets 
            WHERE requester_id = ? 
            AND (subject = ? OR description = ?)
        ");
        $check->bind_param("iss", $_SESSION['user_id'], $subject, $description);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "You have already submitted a ticket with this Subject or Description. Please use a different one.";
        } else {
            $stmt = $conn->prepare("INSERT INTO tickets (subject, description, priority, team, requester_id, status, created_at) 
                                    VALUES (?, ?, ?, ?, ?, 'open', NOW())");
            $stmt->bind_param("ssssi", $subject, $description, $priority, $team, $_SESSION['user_id']);

            if ($stmt->execute()) {
                $ticket_id = $conn->insert_id;
                $success = "Ticket created successfully! ID: #$ticket_id";
            } else {
                $error = "Failed to create ticket. Try again.";
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create New Ticket - Helpdesk</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; margin:0; }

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

/* Card and Form */
.card { border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
.form-label { font-weight: 600; color: #333; }

/* Mobile styles */
@media (max-width: 991px) {
    .sidebar { left: -250px; width: 230px; }
    .sidebar.show { left: 0; }
    .topbar { margin-left: 0; width: 100%; padding: 0 15px; }
    .content { margin-left: 0; padding: 90px 15px 15px; }
    .hamburger { font-size: 1.8rem; cursor: pointer; margin-right: 15px; }
    .row > [class*="col-"] { margin-bottom: 20px; }
}
</style>
</head>
<body>

<div class="sidebar" id="sidebar">
    <h4>Helpdesk</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="alltickets.php">All Tickets</a>
    <a href="unassigned.php">Unassigned</a>
    <a href="pending.php">Pending</a>
    <a href="create.php" class="active">Create Ticket</a>
    <a href="profile.php">My Profile</a>
</div>

<div class="topbar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center">
        <span class="hamburger d-lg-none" onclick="toggleSidebar()">&#9776;</span>
        <strong>Create New Ticket</strong>
    </div>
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
    <div class="card">
        <div class="card-header bg-white">
            <h4 class="mb-0">Submit a New Support Request</h4>
        </div>
        <div class="card-body p-4">

            <?php if (isset($success)): ?>
                <div class="alert alert-success text-center fs-5">
                    <?php echo $success; ?><br>
                    <a href="alltickets.php" class="btn btn-success mt-3">View Ticket</a>
                    <a href="dashboard.php" class="btn btn-outline-primary mt-3">Back to Dashboard</a>
                </div>
            <?php elseif (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (!isset($success)): ?>
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label class="form-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control form-control-lg" required value="<?php echo $_POST['subject'] ?? ''; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="6" required><?php echo $_POST['description'] ?? ''; ?></textarea>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="bg-light p-3 rounded">
                            <h6 class="fw-bold mb-3">Ticket Details</h6>
                            <div class="mb-3">
                                <label class="form-label">Priority</label>
                                <select name="priority" class="form-select">
                                    <option value="low" <?php echo ($_POST['priority']??'')=='low'?'selected':''; ?>>Low</option>
                                    <option value="medium" <?php echo ($_POST['priority']??'')=='medium'?'selected':''; ?>>Medium</option>
                                    <option value="high" <?php echo ($_POST['priority']??'')=='high'?'selected':''; ?>>High (Urgent)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Team / Department</label>
                                <select name="team" class="form-select">
                                    <option value="Support" <?php echo ($_POST['team']??'')=='Support'?'selected':''; ?>>Support</option>
                                    <option value="Technical">Technical</option>
                                    <option value="Billing">Billing</option>
                                    <option value="Sales">Sales</option>
                                </select>
                            </div>
                            <hr>
                            <p class="text-muted small">
                                <strong>Requester:</strong> <?php echo htmlspecialchars($fullName); ?><br>
                                <strong>Email:</strong> <?php echo htmlspecialchars($email); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-lg px-4">Submit Ticket</button>
                    <a href="dashboard.php" class="btn btn-secondary btn-lg ms-2">Cancel</a>
                </div>
            </form>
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
