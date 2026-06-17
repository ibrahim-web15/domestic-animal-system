<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireOwner();

$page_title = 'Health Records';
include 'includes/header.php';

$owner_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Add Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $animal_id = $_POST['animal_id'];
    $record_type = $_POST['record_type'];
    $record_date = $_POST['record_date'];
    $description = trim($_POST['description']);
    $vet_name = trim($_POST['vet_name']);
    $next_due_date = $_POST['next_due_date'] ?: null;
    
    $stmt = $pdo->prepare("INSERT INTO health_records (animal_id, record_type, record_date, description, vet_name, next_due_date) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$animal_id, $record_type, $record_date, $description, $vet_name, $next_due_date])) {
        $message = "Health record added successfully!";
    } else {
        $error = "Failed to add record.";
    }
}

// Handle Delete Record
if (isset($_GET['delete'])) {
    $record_id = $_GET['delete'];
    
    // Verify record belongs to owner's animal
    $stmt = $pdo->prepare("
        DELETE h FROM health_records h 
        JOIN animals a ON h.animal_id = a.animal_id 
        WHERE h.record_id=? AND a.owner_id=?
    ");
    if ($stmt->execute([$record_id, $owner_id])) {
        $message = "Record deleted successfully!";
    }
}

// Get all animals for dropdown
$animals = $pdo->prepare("SELECT animal_id, name FROM animals WHERE owner_id=? ORDER BY name");
$animals->execute([$owner_id]);
$animals_list = $animals->fetchAll();

// Get filter parameters
$filter_animal = $_GET['animal'] ?? '';
$filter_type = $_GET['type'] ?? '';

// Build query for records
$query = "
    SELECT h.*, a.name as animal_name 
    FROM health_records h 
    JOIN animals a ON h.animal_id = a.animal_id 
    WHERE a.owner_id = ?
";
$params = [$owner_id];

if ($filter_animal) {
    $query .= " AND h.animal_id = ?";
    $params[] = $filter_animal;
}

if ($filter_type) {
    $query .= " AND h.record_type = ?";
    $params[] = $filter_type;
}

$query .= " ORDER BY h.record_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Get upcoming tasks
$upcoming = $pdo->prepare("
    SELECT h.*, a.name as animal_name 
    FROM health_records h 
    JOIN animals a ON h.animal_id = a.animal_id 
    WHERE a.owner_id=? AND h.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY h.next_due_date ASC
");
$upcoming->execute([$owner_id]);
$upcoming_tasks = $upcoming->fetchAll();
?>

<!-- Display Messages -->
<?php if ($message): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Upcoming Tasks Alert -->
<?php if (!empty($upcoming_tasks)): ?>
    <div class="alert alert-warning" style="background: #fff3cd; color: #856404;">
        <strong>📅 Upcoming:</strong> You have <?php echo count($upcoming_tasks); ?> upcoming health tasks in the next 30 days.
    </div>
<?php endif; ?>

<!-- Quick Stats -->
<div class="stats-grid">
    <?php
    $total_records = count($records);
    $vaccinations = count(array_filter($records, fn($r) => $r['record_type'] == 'Vaccination'));
    $checkups = count(array_filter($records, fn($r) => $r['record_type'] == 'Checkup'));
    ?>
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_records; ?></div>
        <div class="stat-label">Total Records</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $vaccinations; ?></div>
        <div class="stat-label">Vaccinations</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $checkups; ?></div>
        <div class="stat-label">Checkups</div>
    </div>
</div>

<?php if (isset($_GET['action']) && $_GET['action'] == 'add'): ?>
    <!-- Add Health Record Form -->
    <div class="card">
        <div class="card-header">
            <h2>➕ Add Health Record</h2>
            <a href="health.php" class="btn btn-primary btn-sm">Cancel</a>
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
                    <label>Record Type *</label>
                    <select name="record_type" required>
                        <option value="">Select Type</option>
                        <option value="Vaccination">💉 Vaccination</option>
                        <option value="Checkup">🏥 Checkup</option>
                        <option value="Treatment">💊 Treatment</option>
                        <option value="Surgery">🔪 Surgery</option>
                        <option value="Dental">🦷 Dental</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Record Date *</label>
                    <input type="date" name="record_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" rows="3" placeholder="Describe the procedure, diagnosis, or treatment..." required></textarea>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Veterinarian/Clinic</label>
                    <input type="text" name="vet_name" placeholder="Dr. Smith / Animal Clinic">
                </div>
                
                <div class="form-group">
                    <label>Next Due Date</label>
                    <input type="date" name="next_due_date">
                    <small style="color: #888;">For follow-ups or next vaccination</small>
                </div>
            </div>
            
            <button type="submit" name="add" class="btn btn-primary">Save Record</button>
        </form>
    </div>

<?php else: ?>
    <!-- Filters -->
    <div class="card">
        <div class="card-header">
            <h2>🔍 Filter Health Records</h2>
            <a href="health.php?action=add" class="btn btn-primary">➕ Add Record</a>
        </div>
        
        <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap;">
            <div style="flex: 1;">
                <select name="animal" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                    <option value="">All Animals</option>
                    <?php foreach ($animals_list as $animal): ?>
                        <option value="<?php echo $animal['animal_id']; ?>" <?php echo $filter_animal == $animal['animal_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($animal['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="flex: 1;">
                <select name="type" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                    <option value="">All Types</option>
                    <option value="Vaccination" <?php echo $filter_type == 'Vaccination' ? 'selected' : ''; ?>>Vaccinations</option>
                    <option value="Checkup" <?php echo $filter_type == 'Checkup' ? 'selected' : ''; ?>>Checkups</option>
                    <option value="Treatment" <?php echo $filter_type == 'Treatment' ? 'selected' : ''; ?>>Treatments</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Apply Filters</button>
            <a href="health.php" class="btn btn-danger">Reset</a>
        </form>
    </div>

    <!-- Health Records Table -->
    <div class="card">
        <div class="card-header">
            <h2>📋 Health Records</h2>
        </div>
        
        <?php if (empty($records)): ?>
            <div class="empty-state">
                <p>No health records found.</p>
                <a href="health.php?action=add" class="btn btn-primary">Add Your First Record</a>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Animal</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Vet</th>
                        <th>Next Due</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($record['record_date'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($record['animal_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($record['record_type']); ?></td>
                        <td><?php echo htmlspecialchars(substr($record['description'], 0, 30)) . '...'; ?></td>
                        <td><?php echo htmlspecialchars($record['vet_name'] ?: '-'); ?></td>
                        <td>
                            <?php if ($record['next_due_date']): ?>
                                <?php
                                $days = floor((strtotime($record['next_due_date']) - time()) / (60 * 60 * 24));
                                if ($days < 0) {
                                    echo '<span class="badge badge-danger">Overdue</span>';
                                } elseif ($days <= 7) {
                                    echo '<span class="badge badge-warning">' . $days . ' days</span>';
                                } else {
                                    echo date('M d', strtotime($record['next_due_date']));
                                }
                                ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="health.php?delete=<?php echo $record['record_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this record?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Upcoming Tasks -->
    <?php if (!empty($upcoming_tasks)): ?>
    <div class="card">
        <div class="card-header">
            <h2>📅 Upcoming Tasks</h2>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Due Date</th>
                    <th>Animal</th>
                    <th>Task</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($upcoming_tasks as $task): ?>
                <tr>
                    <td><strong><?php echo date('M d, Y', strtotime($task['next_due_date'])); ?></strong></td>
                    <td><?php echo htmlspecialchars($task['animal_name']); ?></td>
                    <td><?php echo htmlspecialchars($task['record_type']); ?></td>
                    <td><?php echo htmlspecialchars($task['description']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>