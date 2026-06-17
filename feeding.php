<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireOwner();

$page_title = 'Feeding';
include 'includes/header.php';

$owner_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Add Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_schedule'])) {
    $animal_id = $_POST['animal_id'];
    $feed_type = trim($_POST['feed_type']);
    $quantity = $_POST['quantity'];
    $unit = $_POST['unit'];
    $feeding_time = $_POST['feeding_time'];
    $notes = trim($_POST['notes']);
    
    $stmt = $pdo->prepare("INSERT INTO feeding_schedules (animal_id, feed_type, quantity, unit, feeding_time, notes) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$animal_id, $feed_type, $quantity, $unit, $feeding_time, $notes])) {
        $message = "Feeding schedule added!";
    }
}

// Handle Log Feeding
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_feeding'])) {
    $animal_id = $_POST['animal_id'];
    $feeding_date = $_POST['feeding_date'];
    $feeding_time = $_POST['feeding_time'];
    $quantity = $_POST['quantity'];
    $unit = $_POST['unit'];
    $notes = trim($_POST['notes']);
    
    $stmt = $pdo->prepare("INSERT INTO feeding_logs (animal_id, feeding_date, feeding_time, quantity, unit, notes) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$animal_id, $feeding_date, $feeding_time, $quantity, $unit, $notes])) {
        $message = "Feeding logged!";
    }
}

// Handle Delete
if (isset($_GET['delete_schedule'])) {
    $stmt = $pdo->prepare("DELETE FROM feeding_schedules WHERE schedule_id=?");
    $stmt->execute([$_GET['delete_schedule']]);
    $message = "Schedule deleted!";
}

if (isset($_GET['delete_log'])) {
    $stmt = $pdo->prepare("DELETE FROM feeding_logs WHERE log_id=?");
    $stmt->execute([$_GET['delete_log']]);
    $message = "Log deleted!";
}

// Get animals for dropdown
$animals = $pdo->prepare("SELECT animal_id, name FROM animals WHERE owner_id=? ORDER BY name");
$animals->execute([$owner_id]);
$animals_list = $animals->fetchAll();

// Get schedules
$schedules = $pdo->prepare("
    SELECT s.*, a.name as animal_name 
    FROM feeding_schedules s 
    JOIN animals a ON s.animal_id = a.animal_id 
    WHERE a.owner_id=? 
    ORDER BY s.feeding_time
");
$schedules->execute([$owner_id]);
$schedule_list = $schedules->fetchAll();

// Get logs
$logs = $pdo->prepare("
    SELECT l.*, a.name as animal_name 
    FROM feeding_logs l 
    JOIN animals a ON l.animal_id = a.animal_id 
    WHERE a.owner_id=? 
    ORDER BY l.feeding_date DESC, l.feeding_time DESC 
    LIMIT 20
");
$logs->execute([$owner_id]);
$log_list = $logs->fetchAll();

// Get today's feedings
$today = date('Y-m-d');
$today_feedings = array_filter($log_list, fn($log) => $log['feeding_date'] == $today);
?>

<!-- Display Messages -->
<?php if ($message): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Quick Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo count($schedule_list); ?></div>
        <div class="stat-label">Schedules</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo count($log_list); ?></div>
        <div class="stat-label">Total Feedings</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo count($today_feedings); ?></div>
        <div class="stat-label">Fed Today</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display: flex; gap: 15px; margin-bottom: 30px;">
    <a href="feeding.php?action=schedule" class="btn btn-primary">➕ Add Schedule</a>
    <a href="feeding.php?action=log" class="btn btn-primary">🍖 Log Feeding</a>
</div>

<?php if (isset($_GET['action']) && $_GET['action'] == 'schedule'): ?>
    <!-- Add Schedule Form -->
    <div class="card">
        <div class="card-header">
            <h2>➕ Add Feeding Schedule</h2>
            <a href="feeding.php" class="btn btn-primary btn-sm">Cancel</a>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Animal *</label>
                <select name="animal_id" required>
                    <option value="">Select Animal</option>
                    <?php foreach ($animals_list as $animal): ?>
                        <option value="<?php echo $animal['animal_id']; ?>"><?php echo htmlspecialchars($animal['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Feed Type *</label>
                <input type="text" name="feed_type" placeholder="e.g., Dry Food, Wet Food, Hay" required>
            </div>
            <div class="row">
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="number" step="0.01" name="quantity" placeholder="Amount" required>
                </div>
                <div class="form-group">
                    <label>Unit *</label>
                    <select name="unit" required>
                        <option value="cups">Cups</option>
                        <option value="grams">Grams</option>
                        <option value="ounces">Ounces</option>
                        <option value="cans">Cans</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Feeding Time *</label>
                <input type="time" name="feeding_time" required>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <input type="text" name="notes" placeholder="e.g., Mix with water, Before walk">
            </div>
            <button type="submit" name="add_schedule" class="btn btn-primary">Save Schedule</button>
        </form>
    </div>

<?php elseif (isset($_GET['action']) && $_GET['action'] == 'log'): ?>
    <!-- Log Feeding Form -->
    <div class="card">
        <div class="card-header">
            <h2>🍖 Log Feeding</h2>
            <a href="feeding.php" class="btn btn-primary btn-sm">Cancel</a>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Animal *</label>
                <select name="animal_id" required>
                    <option value="">Select Animal</option>
                    <?php foreach ($animals_list as $animal): ?>
                        <option value="<?php echo $animal['animal_id']; ?>" <?php echo (isset($_GET['animal_id']) && $_GET['animal_id'] == $animal['animal_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($animal['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row">
                <div class="form-group">
                    <label>Feeding Date *</label>
                    <input type="date" name="feeding_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Feeding Time *</label>
                    <input type="time" name="feeding_time" value="<?php echo date('H:i'); ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="number" step="0.01" name="quantity" placeholder="Amount" required>
                </div>
                <div class="form-group">
                    <label>Unit *</label>
                    <select name="unit" required>
                        <option value="cups">Cups</option>
                        <option value="grams">Grams</option>
                        <option value="ounces">Ounces</option>
                        <option value="cans">Cans</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="2" placeholder="Any observations about the feeding"></textarea>
            </div>
            <button type="submit" name="log_feeding" class="btn btn-primary">Log Feeding</button>
        </form>
    </div>

<?php else: ?>
    <!-- Two Column Layout -->
    <div class="row">
        <!-- Feeding Schedules -->
        <div class="card">
            <div class="card-header">
                <h3>⏰ Feeding Schedules</h3>
                <a href="feeding.php?action=schedule" class="btn btn-primary btn-sm">➕ Add</a>
            </div>
            
            <?php if (empty($schedule_list)): ?>
                <div class="empty-state">
                    <p>No feeding schedules set.</p>
                    <a href="feeding.php?action=schedule" class="btn btn-primary btn-sm">Create Schedule</a>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Animal</th>
                            <th>Feed</th>
                            <th>Quantity</th>
                            <th>Time</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedule_list as $s): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($s['animal_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($s['feed_type']); ?></td>
                            <td><?php echo htmlspecialchars($s['quantity'] . ' ' . $s['unit']); ?></td>
                            <td><?php echo date('h:i A', strtotime($s['feeding_time'])); ?></td>
                            <td>
                                <a href="feeding.php?delete_schedule=<?php echo $s['schedule_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete schedule?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Today's Feedings -->
        <div class="card">
            <div class="card-header">
                <h3>📅 Today's Feedings</h3>
                <a href="feeding.php?action=log" class="btn btn-primary btn-sm">➕ Log</a>
            </div>
            
            <?php if (empty($today_feedings)): ?>
                <div class="empty-state">
                    <p>No feedings logged today.</p>
                    <a href="feeding.php?action=log" class="btn btn-primary btn-sm">Log Feeding</a>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Animal</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($today_feedings as $feeding): ?>
                        <tr>
                            <td><?php echo date('h:i A', strtotime($feeding['feeding_time'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($feeding['animal_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($feeding['quantity'] . ' ' . $feeding['unit']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Feeding History -->
    <div class="card">
        <div class="card-header">
            <h3>📋 Recent Feeding History</h3>
        </div>
        
        <?php if (empty($log_list)): ?>
            <div class="empty-state">
                <p>No feeding history yet.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Animal</th>
                        <th>Quantity</th>
                        <th>Notes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($log_list as $log): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($log['feeding_date'])); ?></td>
                        <td><?php echo date('h:i A', strtotime($log['feeding_time'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($log['animal_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($log['quantity'] . ' ' . $log['unit']); ?></td>
                        <td><?php echo htmlspecialchars($log['notes'] ?: '-'); ?></td>
                        <td>
                            <a href="feeding.php?delete_log=<?php echo $log['log_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this log?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>