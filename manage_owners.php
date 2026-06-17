<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireAdmin();

$page_title = 'Manage Pet Owners';
include 'includes/header.php';

$current_admin_id = $_SESSION['user_id'];

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $owner_id = (int)$_GET['id'];
    
    if ($action === 'delete') {
        $stmt = $pdo->prepare("UPDATE pet_owners SET is_active = FALSE WHERE owner_id = ?");
        if ($stmt->execute([$owner_id])) {
            logAdminAction($pdo, $current_admin_id, 'Deactivated owner', "Deactivated owner ID: $owner_id");
            $_SESSION['success'] = "Pet owner deactivated successfully!";
        }
    } elseif ($action === 'activate') {
        $stmt = $pdo->prepare("UPDATE pet_owners SET is_active = TRUE WHERE owner_id = ?");
        if ($stmt->execute([$owner_id])) {
            logAdminAction($pdo, $current_admin_id, 'Activated owner', "Activated owner ID: $owner_id");
            $_SESSION['success'] = "Pet owner activated successfully!";
        }
    }
    header('Location: manage_owners.php');
    exit();
}

// Get all pet owners with animal counts
$stmt = $pdo->query("
    SELECT o.*, COUNT(a.animal_id) as animal_count
    FROM pet_owners o
    LEFT JOIN animals a ON o.owner_id = a.owner_id
    GROUP BY o.owner_id
    ORDER BY o.created_at DESC
");
$owners = $stmt->fetchAll();

// Calculate stats
$total_owners = count($owners);
$active_owners = count(array_filter($owners, fn($o) => $o['is_active']));
$total_animals = array_sum(array_column($owners, 'animal_count'));

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!-- Page Header -->
<div class="card">
    <div class="card-header">
        <h2>👥 Manage Pet Owners</h2>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Statistics -->
    <div class="stats-grid" style="margin-bottom: 20px;">
        <div class="stat-card primary" style="padding: 15px;">
            <div class="stat-number"><?php echo $total_owners; ?></div>
            <div class="stat-label">Total Owners</div>
        </div>
        <div class="stat-card success" style="padding: 15px;">
            <div class="stat-number"><?php echo $active_owners; ?></div>
            <div class="stat-label">Active Owners</div>
        </div>
        <div class="stat-card info" style="padding: 15px;">
            <div class="stat-number"><?php echo $total_animals; ?></div>
            <div class="stat-label">Total Animals</div>
        </div>
        <div class="stat-card warning" style="padding: 15px;">
            <div class="stat-number"><?php echo $total_owners > 0 ? round($total_animals / $total_owners, 1) : 0; ?></div>
            <div class="stat-label">Avg Animals</div>
        </div>
    </div>
    
    <!-- Search Box -->
    <div class="form-group">
        <input type="text" id="searchInput" placeholder="🔍 Search owners by name, username, or email..." class="form-control">
    </div>
    
    <!-- Owners Table -->
    <div class="table-responsive">
        <table id="ownersTable">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Animals</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($owners as $owner): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($owner['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($owner['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($owner['email']); ?></td>
                    <td><?php echo htmlspecialchars($owner['phone'] ?: '-'); ?></td>
                    <td style="text-align: center;"><span class="badge badge-primary"><?php echo $owner['animal_count']; ?></span></td>
                    <td>
                        <span class="badge <?php echo $owner['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $owner['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($owner['created_at'])); ?></td>
                    <td>
                        <a href="view_owner.php?id=<?php echo $owner['owner_id']; ?>" class="btn btn-info btn-sm">View</a>
                        <?php if ($owner['is_active']): ?>
                            <a href="?action=delete&id=<?php echo $owner['owner_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this owner?')">Deactivate</a>
                        <?php else: ?>
                            <a href="?action=activate&id=<?php echo $owner['owner_id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Activate this owner?')">Activate</a>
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
    var rows = document.querySelector('#ownersTable tbody').rows;
    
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