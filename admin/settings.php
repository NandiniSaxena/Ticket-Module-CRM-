<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

$adminName = trim($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$adminEmail = $_SESSION['email'];

$success = $error = "";

// Default settings
$default_settings = [
    'system_name' => 'Company Helpdesk',
    'support_email' => 'support@company.com',
    'tickets_per_page' => 20,
    'allow_user_registration' => 1
];

// Load current settings from DB
$settings = $default_settings;
$result = $conn->query("SELECT `key`, `value` FROM settings");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $settings[$row['key']] = $row['value'];
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Save Settings
    if (isset($_POST['save_settings'])) {
        $system_name = trim($_POST['system_name'] ?? $default_settings['system_name']);
        $support_email = trim($_POST['support_email'] ?? $default_settings['support_email']);
        $tickets_per_page = (int)($_POST['tickets_per_page'] ?? $default_settings['tickets_per_page']);
        $allow_user_registration = isset($_POST['allow_user_registration']) ? 1 : 0;

        $stmt = $conn->prepare("
            INSERT INTO settings (`key`, `value`) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)
        ");
        $new_settings = [
            'system_name' => $system_name,
            'support_email' => $support_email,
            'tickets_per_page' => $tickets_per_page,
            'allow_user_registration' => $allow_user_registration
        ];
        foreach ($new_settings as $key => $val) {
            $stmt->bind_param("ss", $key, $val);
            $stmt->execute();
            $settings[$key] = $val; // update current settings for display
        }
        $stmt->close();
        $success = "Settings saved successfully!";
    }

    // Clear Cache
    if (isset($_POST['clear_cache'])) {
        $cacheDir = __DIR__ . '/cache/';
        $filesDeleted = 0;
        if (is_dir($cacheDir)) {
            foreach (glob($cacheDir . '*') as $file) {
                if (is_file($file)) {
                    unlink($file);
                    $filesDeleted++;
                }
            }
        }
        $success = "System cache cleared ($filesDeleted files removed).";
    }

    // Reset All Settings
    if (isset($_POST['reset_settings'])) {
        $stmt = $conn->prepare("DELETE FROM settings");
        if ($stmt->execute()) {
            $settings = $default_settings;
            $success = "All settings have been reset to default values.";
        } else {
            $error = "Error resetting settings: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Settings - Admin Panel</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
body { background: #f0f2f5; font-family: 'Segoe UI', Arial, sans-serif; }
.sidebar { width: 250px; height: 100vh; background: #1a1e21; position: fixed; top: 0; left: 0; color: white; padding-top: 20px; z-index: 1000; overflow-y: auto; }
.sidebar h4 { text-align: center; margin-bottom: 30px; font-weight: bold; color: #0d6efd; }
.sidebar a { padding: 14px 25px; display: block; color: #c9c9c9; text-decoration: none; border-left: 4px solid transparent; transition: all 0.3s; }
.sidebar a:hover, .sidebar a.active { background: #2d3238; color: white; border-left-color: #0d6efd; }
.topbar { height: 60px; background: #fff; margin-left: 250px; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; border-bottom: 1px solid #dcdcdc; position: fixed; width: calc(100% - 250px); z-index: 999; }
.content { margin-left: 260px; padding: 90px 30px 30px; }
</style>
</head>
<body>

<div class="sidebar">
<h4><i class="bi bi-shield-lock"></i> Admin Panel</h4>
<a href="admin_dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
<div class="section-title">System</div>
<a href="settings.php" class="active"><i class="bi bi-gear me-2"></i> Settings</a>
<a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
</div>

<div class="topbar">
<div><strong>Admin / Settings</strong></div>
<div class="d-flex align-items-center">
<span class="fw-bold me-3 text-primary"><?= htmlspecialchars($adminName) ?> (Admin)</span>
</div>
</div>

<div class="content">
<h2 class="mb-4">System Settings</h2>

<?php if ($success): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="POST">
<div class="row g-4">
<div class="col-md-6">
<label class="form-label fw-bold">System Name</label>
<input type="text" name="system_name" class="form-control form-control-lg" value="<?= htmlspecialchars($settings['system_name']) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label fw-bold">Support Email</label>
<input type="email" name="support_email" class="form-control form-control-lg" value="<?= htmlspecialchars($settings['support_email']) ?>" required>
</div>
<div class="col-md-6">
<label class="form-label fw-bold">Tickets Per Page</label>
<select name="tickets_per_page" class="form-select form-select-lg">
<?php foreach ([10,20,50,100] as $n): ?>
<option value="<?= $n ?>" <?= ($settings['tickets_per_page'] == $n ? 'selected':'') ?>><?= $n ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6">
<label class="form-label fw-bold">Allow Public Registration</label>
<div class="form-check form-switch mt-2">
<input class="form-check-input" type="checkbox" name="allow_user_registration" id="regSwitch" <?= ($settings['allow_user_registration'] ? 'checked':'') ?>>
<label class="form-check-label" for="regSwitch">Users can register without admin approval</label>
</div>
</div>
</div>

<hr class="my-5">
<h5 class="mb-4">Danger Zone</h5>
<button type="submit" name="clear_cache" class="btn btn-outline-danger me-3"><i class="bi bi-trash"></i> Clear System Cache</button>
<button type="submit" name="reset_settings" class="btn btn-danger"><i class="bi bi-arrow-repeat"></i> Reset All Settings</button>

<div class="mt-5 text-end">
<button type="submit" name="save_settings" class="btn btn-primary btn-lg px-5"><i class="bi bi-check2"></i> Save Changes</button>
</div>
</form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
