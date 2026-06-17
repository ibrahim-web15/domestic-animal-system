<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireOwner();

$page_title = 'Dashboard';
include 'includes/header.php';

$owner_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

// Get statistics
try {
    // Total animals
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM animals WHERE owner_id = ?");
    $stmt->execute([$owner_id]);
    $total_animals = $stmt->fetchColumn();

    // Total health records
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM health_records h 
        JOIN animals a ON h.animal_id = a.animal_id 
        WHERE a.owner_id = ?
    ");
    $stmt->execute([$owner_id]);
    $total_health = $stmt->fetchColumn();

    // Today's feedings
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM feeding_logs f 
        JOIN animals a ON f.animal_id = a.animal_id 
        WHERE a.owner_id = ? AND f.feeding_date = CURDATE()
    ");
    $stmt->execute([$owner_id]);
    $today_feedings = $stmt->fetchColumn();

    // Upcoming tasks
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM health_records h 
        JOIN animals a ON h.animal_id = a.animal_id 
        WHERE a.owner_id = ? AND h.next_due_date >= CURDATE()
    ");
    $stmt->execute([$owner_id]);
    $upcoming_count = $stmt->fetchColumn();

    // Get recent animals
    $stmt = $pdo->prepare("
        SELECT * FROM animals 
        WHERE owner_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$owner_id]);
    $recent_animals = $stmt->fetchAll();

    // Get upcoming tasks list
    $stmt = $pdo->prepare("
        SELECT h.*, a.name as animal_name 
        FROM health_records h 
        JOIN animals a ON h.animal_id = a.animal_id 
        WHERE a.owner_id = ? AND h.next_due_date >= CURDATE() 
        ORDER BY h.next_due_date ASC 
        LIMIT 5
    ");
    $stmt->execute([$owner_id]);
    $upcoming_tasks = $stmt->fetchAll();

} catch (PDOException $e) {
    $total_animals = 0;
    $total_health = 0;
    $today_feedings = 0;
    $upcoming_count = 0;
    $recent_animals = [];
    $upcoming_tasks = [];
}
?>

<!-- Welcome Section -->
<div class="welcome-section">
    <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $full_name)[0]); ?>! 👋</h1>
    <p>Here's what's happening with your animals today.</p>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_animals; ?></div>
        <div class="stat-label">Total Animals</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_health; ?></div>
        <div class="stat-label">Health Records</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $today_feedings; ?></div>
        <div class="stat-label">Feedings Today</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $upcoming_count; ?></div>
        <div class="stat-label">Upcoming Tasks</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="animals.php?action=add" class="action-card">
        <div class="action-icon">➕</div>
        <div class="action-title">Add Animal</div>
    </a>
    <a href="health.php?action=add" class="action-card">
        <div class="action-icon">💉</div>
        <div class="action-title">Add Health Record</div>
    </a>
    <a href="feeding.php?action=log" class="action-card">
        <div class="action-icon">🍖</div>
        <div class="action-title">Log Feeding</div>
    </a>
    <a href="reports.php" class="action-card">
        <div class="action-icon">📊</div>
        <div class="action-title">View Reports</div>
    </a>
</div>

<!-- Two Column Layout -->
<div class="row">
    <!-- Recent Animals -->
    <div class="card">
        <div class="card-header">
            <h3>Recent Animals</h3>
            <a href="animals.php" class="btn btn-primary btn-sm">View All</a>
        </div>
        
        <?php if (empty($recent_animals)): ?>
            <div class="empty-state">
                <p>You haven't added any animals yet.</p>
                <a href="animals.php?action=add" class="btn btn-primary">Add Your First Animal</a>
            </div>
        <?php else: ?>
            <table>
                <?php foreach ($recent_animals as $animal): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($animal['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($animal['species']); ?></td>
                    <td>
                        <span class="badge <?php echo $animal['health_status'] == 'Healthy' ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo htmlspecialchars($animal['health_status']); ?>
                        </span>
                    </td>
                    <td><a href="animals.php?view=<?php echo $animal['animal_id']; ?>">View</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <!-- Upcoming Tasks -->
    <div class="card">
        <div class="card-header">
            <h3>Upcoming Tasks</h3>
            <a href="health.php" class="btn btn-primary btn-sm">View All</a>
        </div>
        
        <?php if (empty($upcoming_tasks)): ?>
            <div class="empty-state">
                <p>No upcoming tasks.</p>
                <p style="font-size: 13px;">All caught up!</p>
            </div>
        <?php else: ?>
            <table>
                <?php foreach ($upcoming_tasks as $task): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($task['animal_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($task['record_type']); ?></td>
                    <td>
                        <?php
                        $days = floor((strtotime($task['next_due_date']) - time()) / (60 * 60 * 24));
                        if ($days <= 7) {
                            echo '<span class="badge badge-danger">Due in ' . $days . ' days</span>';
                        } else {
                            echo '<span class="badge badge-warning">' . date('M d', strtotime($task['next_due_date'])) . '</span>';
                        }
                        ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Tips Section -->
<div class="card" style="background: #e8f4ff; border-left: 4px solid #28a745;">
    <div style="display: flex; align-items: center; gap: 15px;">
        <span style="font-size: 24px;">💡</span>
        <div>
            <strong>Quick Tips:</strong>
            <ul style="margin-top: 5px; margin-left: 20px; color: #555;">
                <li>Add all your animals to keep track of their health records</li>
                <li>Record vaccinations and medical checkups regularly</li>
                <li>Use the feeding log to track your pet's eating habits</li>
                <li>Check upcoming tasks to never miss a vaccination</li>
            </ul>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>