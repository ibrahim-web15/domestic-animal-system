<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireAdmin();

$page_title = 'Manage Admins';
include 'includes/header.php';

$current_admin_id = $_SESSION['user_id'];

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $admin_id = (int)$_GET['id'];
    
    if ($admin_id == $current_admin_id) {
        $_SESSION['error'] = "You cannot modify your own account!";
    } else {
        if ($action === 'delete') {
            $stmt = $pdo->prepare("UPDATE admins SET is_active = FALSE WHERE admin_id = ?");
            if ($stmt->execute([$admin_id])) {
                logAdminAction($pdo, $current_admin_id, 'Deactivated admin', "Deactivated admin ID: $admin_id");
                $_SESSION['success'] = "Admin deactivated successfully!";
            }
        } elseif ($action === 'activate') {
            $stmt = $pdo->prepare("UPDATE admins SET is_active = TRUE WHERE admin_id = ?");
            if ($stmt->execute([$admin_id])) {
                logAdminAction($pdo, $current_admin_id, 'Activated admin', "Activated admin ID: $admin_id");
                $_SESSION['success'] = "Admin activated successfully!";
            }
        }
    }
    header('Location: manage_admins.php');
    exit();
}

// Get all admins
$stmt = $pdo->query("SELECT * FROM admins ORDER BY role, username");
$admins = $stmt->fetchAll();

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!-- Page Header -->
<div class="card">
    <div class="card-header">
        <h2>👑 Manage Administrators</h2>
        <div>
            <a href="dashboard.php" class="btn btn-secondary btn-sm">← Back</a>
            <a href="create_admin.php" class="btn btn-primary btn-sm">➕ Create Admin</a>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Search Box -->
    <div class="form-group">
        <input type="text" id="searchInput" placeholder="🔍 Search admins by name, username, or email..." class="form-control">
    </div>
    
    <!-- Admins Table -->
    <div class="table-responsive">
        <table id="adminsTable">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($admin['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($admin['email']); ?></td>
                    <td>
                        <span class="badge <?php 
                            echo $admin['role'] == 'super_admin' ? 'badge-danger' : 
                                ($admin['role'] == 'admin' ? 'badge-primary' : 'badge-info'); 
                        ?>">
                            <?php echo ucwords(str_replace('_', ' ', $admin['role'])); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?php echo $admin['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $admin['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </td>
                    <td><?php echo $admin['last_login'] ? date('M d, Y H:i', strtotime($admin['last_login'])) : 'Never'; ?></td>
                    <td>
                        <?php if ($admin['admin_id'] != $current_admin_id): ?>
                            <a href="edit_admin.php?id=<?php echo $admin['admin_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                            <?php if ($admin['is_active']): ?>
                                <a href="?action=delete&id=<?php echo $admin['admin_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this admin?')">Deactivate</a>
                            <?php else: ?>
                                <a href="?action=activate&id=<?php echo $admin['admin_id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Activate this admin?')">Activate</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-info">Current User</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    var filter = this.value.toUpperCase();
    var rows = document.querySelector('#adminsTable tbody').rows;
    
    for (var i = 0; i < rows.length; i++) {
        var cells = rows[i].cells;
        var match = false;
        
        for (var j = 0; j < 3; j++) { // Search in first 3 columns
            if (cells[j].textContent.toUpperCase().indexOf(filter) > -1) {
                match = true;
                break;
            }
        }
        rows[i].style.display = match ? '' : 'none';
    }
});
</script>

<?php include 'includes/footer.php'; ?>