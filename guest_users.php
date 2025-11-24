<?php
require "config.php";

$sql = "SELECT first_name, email, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($sql);
$total = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Users Directory - Helpdesk</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
    body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }

    /* Sidebar */
    .sidebar {
        width: 230px; height: 100vh; background: #1a1e21;
        color: white; padding-top: 20px; position: fixed; top: 0; left: 0; z-index: 1000;
        transition: all 0.3s;
    }
    .sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; }
    .sidebar a {
        padding: 14px 20px; display: block; color: #c9c9c9; font-size: 15px;
        text-decoration: none; border-left: 3px solid transparent;
    }
    .sidebar a:hover, .sidebar a.active {
        background: #2d3238; color: white; border-left-color: #0d6efd;
    }

    /* Topbar */
    .topbar {
        height: 60px; background: #fff; margin-left: 230px;
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 25px; border-bottom: 1px solid #dcdcdc;
        position: fixed; width: calc(100% - 230px); z-index: 999;
        transition: all 0.3s;
    }

    .content { margin-left: 240px; padding: 90px 30px 30px; }

    .guest-note {
        background: #fff3cd; color: #856404;
        padding: 10px 15px; border-radius: 5px; font-size: 14px; margin-bottom: 20px;
        border-left: 4px solid #ffc107;
    }

    /* Responsive adjustments */
    @media (max-width: 992px) {
        .sidebar { width: 0; height: 100%; position: fixed; left: -250px; overflow-x: hidden; }
        .sidebar.active { left: 0; width: 230px; }
        .topbar { margin-left: 0; width: 100%; }
        .content { margin-left: 0; padding: 90px 15px 30px; }

        /* Hamburger */
        .hamburger {
            display: block; cursor: pointer;
        }
        .hamburger div {
            width: 28px; height: 3px; background-color: black;
            margin: 4px 0; transition: 0.4s;
        }
    }

    @media (max-width: 576px) {
        .table-responsive { overflow-x: auto; }
    }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <h4>Users</h4>
    <a href="index.php">Home</a>
    <a href="guest_users.php" class="active">Users</a>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
</div>

<!-- Topbar -->
<div class="topbar">
    <div class="d-flex align-items-center">
        <div class="hamburger me-3" onclick="toggleSidebar()">
            <div></div><div></div><div></div>
        </div>
        <strong>Directory</strong>
    </div>
    <div>
        <span class="fw-bold me-3">Guest</span>
    </div>
</div>

<!-- Content -->
<div class="content">
    <div class="guest-note">
        You are viewing as <strong>Guest</strong> — Public directory (Read-only)
    </div>

    <div class="card">
        <div class="card-body">

            <div class="d-flex flex-column flex-md-row justify-content-between mb-2 gap-2">
                <label>Show
                    <select class="form-select d-inline-block" style="width: 70px;">
                        <option>10</option>
                        <option>25</option>
                        <option>50</option>
                    </select> entries
                </label>
                <input type="text" class="form-control w-md-25" placeholder="Search users...">
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-light">
                        <tr>
                            <th width="80">SNo.</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Member Since</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['first_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo date("d-m-Y H:i", strtotime($row['created_at'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No users registered yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}
</script>

</body>
</html>

<?php $conn->close(); ?>
