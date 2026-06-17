<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireAdmin();

$page_title = 'Manage Animals';
include 'includes/header.php';

$current_admin_id = $_SESSION['user_id'];

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $animal_id = (int)$_GET['id'];
    
    if ($action === 'delete') {
        // Check if animal has health records
        $check = $pdo->prepare("SELECT COUNT(*) FROM health_records WHERE animal_id = ?");
        $check->execute([$animal_id]);
        $has_records = $check->fetchColumn();
        
        if ($has_records > 0) {
            $_SESSION['error'] = "Cannot delete animal with existing health records.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM animals WHERE animal_id = ?");
            if ($stmt->execute([$animal_id])) {
                logAdminAction($pdo, $current_admin_id, 'Deleted animal', "Deleted animal ID: $animal_id");
                $_SESSION['success'] = "Animal deleted successfully!";
            }
        }
    }
    header('Location: manage_animals.php');
    exit();
}

// Get filter parameters
$species_filter = $_GET['species'] ?? '';
$status_filter = $_GET['status'] ?? '';
$owner_filter = $_GET['owner'] ?? '';

// Build query
$query = "
    SELECT a.*, o.full_name as owner_name, o.username as owner_username,
           (SELECT COUNT(*) FROM health_records WHERE animal_id = a.animal_id) as health_records_count
    FROM animals a
    JOIN pet_owners o ON a.owner_id = o.owner_id
    WHERE 1=1
";
$params = [];

if ($species_filter) {
    $query .= " AND a.species = ?";
    $params[] = $species_filter;
}

if ($status_filter) {
    $query .= " AND a.health_status = ?";
    $params[] = $status_filter;
}

if ($owner_filter) {
    $query .= " AND (o.full_name LIKE ? OR o.username LIKE ?)";
    $params[] = "%$owner_filter%";
    $params[] = "%$owner_filter%";
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$animals = $stmt->fetchAll();

// Get unique species for filter
$species_list = $pdo->query("SELECT DISTINCT species FROM animals WHERE species IS NOT NULL ORDER BY species")->fetchAll(PDO::FETCH_COLUMN);

// Get unique health statuses for filter
$status_list = $pdo->query("SELECT DISTINCT health_status FROM animals WHERE health_status IS NOT NULL ORDER BY health_status")->fetchAll(PDO::FETCH_COLUMN);

// Calculate statistics
$total_animals = count($animals);
$healthy_count = count(array_filter($animals, fn($a) => $a['health_status'] === 'Healthy'));
$treatment_count = count(array_filter($animals, fn($a) => $a['health_status'] === 'In Treatment' || $a['health_status'] === 'Critical'));
$species_count = count(array_unique(array_column($animals, 'species')));

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!-- Page Header -->
<div class="card">
    <div class="card-header">
        <h2>🐕 Manage Animals</h2>
        <div>
            <a href="dashboard.php" class="btn btn-secondary btn-sm">← Back</a>
            <a href="export_report.php?type=animals&from=<?php echo date('Y-01-01'); ?>&to=<?php echo date('Y-m-d'); ?>" class="btn btn-success btn-sm">📥 Export</a>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: 20px;">
        <div class="stat-card primary" style="padding: 15px;">
            <div class="stat-number"><?php echo $total_animals; ?></div>
            <div class="stat-label">Total Animals</div>
        </div>
        <div class="stat-card success" style="padding: 15px;">
            <div class="stat-number"><?php echo $healthy_count; ?></div>
            <div class="stat-label">Healthy</div>
        </div>
        <div class="stat-card warning" style="padding: 15px;">
            <div class="stat-number"><?php echo $treatment_count; ?></div>
            <div class="stat-label">In Treatment</div>
        </div>
        <div class="stat-card info" style="padding: 15px;">
            <div class="stat-number"><?php echo $species_count; ?></div>
            <div class="stat-label">Species</div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card" style="padding: 15px; margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap;">
            <div style="flex: 1;">
                <select name="species" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                    <option value="">All Species</option>
                    <?php foreach ($species_list as $species): ?>
                        <option value="<?php echo htmlspecialchars($species); ?>" <?php echo $species_filter == $species ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($species); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="flex: 1;">
                <select name="status" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                    <option value="">All Status</option>
                    <?php foreach ($status_list as $status): ?>
                        <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $status_filter == $status ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="flex: 2;">
                <input type="text" name="owner" placeholder="Search by owner name..." value="<?php echo htmlspecialchars($owner_filter); ?>" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
            </div>
            
            <div>
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="manage_animals.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
    
    <!-- Animals Table -->
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Species</th>
                    <th>Breed</th>
                    <th>Owner</th>
                    <th>Health Status</th>
                    <th>Records</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($animals)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 40px;">
                            No animals found matching your criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($animals as $animal): ?>
                    <tr>
                        <td>#<?php echo $animal['animal_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($animal['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($animal['species']); ?></td>
                        <td><?php echo htmlspecialchars($animal['breed'] ?: '-'); ?></td>
                        <td>
                            <a href="view_owner.php?id=<?php echo $animal['owner_id']; ?>" style="color: #667eea;">
                                <?php echo htmlspecialchars($animal['owner_name']); ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge <?php 
                                echo $animal['health_status'] == 'Healthy' ? 'badge-success' : 
                                    ($animal['health_status'] == 'In Treatment' ? 'badge-warning' : 'badge-danger'); 
                            ?>">
                                <?php echo htmlspecialchars($animal['health_status']); ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge badge-info"><?php echo $animal['health_records_count']; ?></span>
                        </td>
                        <td>
                            <a href="view_owner.php?id=<?php echo $animal['owner_id']; ?>" class="btn btn-info btn-sm">View Owner</a>
                            <a href="?action=delete&id=<?php echo $animal['animal_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this animal?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>