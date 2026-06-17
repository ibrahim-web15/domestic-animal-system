<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireOwner();

$page_title = 'Reports';
include 'includes/header.php';

$owner_id = $_SESSION['user_id'];
$report_type = $_GET['type'] ?? 'summary';
$date_from = $_GET['from'] ?? date('Y-m-01');
$date_to = $_GET['to'] ?? date('Y-m-d');

// Get animals for filter
$animals = $pdo->prepare("SELECT animal_id, name FROM animals WHERE owner_id=? ORDER BY name");
$animals->execute([$owner_id]);
$animals_list = $animals->fetchAll();

// Get summary statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM animals WHERE owner_id=?");
$stmt->execute([$owner_id]);
$total_animals = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM health_records h 
    JOIN animals a ON h.animal_id = a.animal_id 
    WHERE a.owner_id=?
");
$stmt->execute([$owner_id]);
$total_health = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM feeding_logs f 
    JOIN animals a ON f.animal_id = a.animal_id 
    WHERE a.owner_id=?
");
$stmt->execute([$owner_id]);
$total_feedings = $stmt->fetchColumn();

// Species breakdown
$species = $pdo->prepare("SELECT species, COUNT(*) as count FROM animals WHERE owner_id=? GROUP BY species");
$species->execute([$owner_id]);
$species_data = $species->fetchAll();

// Health status breakdown
$health_status = $pdo->prepare("SELECT health_status, COUNT(*) as count FROM animals WHERE owner_id=? GROUP BY health_status");
$health_status->execute([$owner_id]);
$health_data = $health_status->fetchAll();
?>

<!-- Report Navigation -->
<div class="card">
    <div class="card-header">
        <h2>📊 Reports</h2>
        <div style="display: flex; gap: 10px;">
            <a href="reports.php?type=summary" class="btn <?php echo $report_type == 'summary' ? 'btn-primary' : 'btn-warning'; ?>">Summary</a>
            <a href="reports.php?type=health" class="btn <?php echo $report_type == 'health' ? 'btn-primary' : 'btn-warning'; ?>">Health</a>
            <a href="reports.php?type=feeding" class="btn <?php echo $report_type == 'feeding' ? 'btn-primary' : 'btn-warning'; ?>">Feeding</a>
        </div>
    </div>
</div>

<!-- Date Filter -->
<div class="card">
    <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
        <input type="hidden" name="type" value="<?php echo $report_type; ?>">
        
        <div style="flex: 1;">
            <label>From Date</label>
            <input type="date" name="from" value="<?php echo $date_from; ?>" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
        </div>
        
        <div style="flex: 1;">
            <label>To Date</label>
            <input type="date" name="to" value="<?php echo $date_to; ?>" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
        </div>
        
        <?php if ($report_type != 'summary'): ?>
        <div style="flex: 1;">
            <label>Animal</label>
            <select name="animal" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                <option value="">All Animals</option>
                <?php foreach ($animals_list as $animal): ?>
                    <option value="<?php echo $animal['animal_id']; ?>" <?php echo (isset($_GET['animal']) && $_GET['animal'] == $animal['animal_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($animal['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        
        <div>
            <button type="submit" class="btn btn-primary">Generate</button>
        </div>
    </form>
</div>

<!-- Report Content -->
<div class="card">
    <div class="card-header">
        <h2>
            <?php
            echo match($report_type) {
                'summary' => '📊 Summary Report',
                'health' => '🏥 Health Records Report',
                'feeding' => '🍖 Feeding Report',
                default => 'Report'
            };
            ?>
        </h2>
        <span><?php echo date('M d, Y', strtotime($date_from)); ?> - <?php echo date('M d, Y', strtotime($date_to)); ?></span>
    </div>

    <?php if ($report_type == 'summary'): ?>
        <!-- Summary Report -->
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
                <div class="stat-number"><?php echo $total_feedings; ?></div>
                <div class="stat-label">Feedings Logged</div>
            </div>
        </div>

        <div class="row">
            <div>
                <h3>Animals by Species</h3>
                <table>
                    <?php foreach ($species_data as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['species'] ?: 'Unknown'); ?></td>
                        <td><strong><?php echo $s['count']; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <div>
                <h3>Health Status</h3>
                <table>
                    <?php foreach ($health_data as $h): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($h['health_status'] ?: 'Unknown'); ?></td>
                        <td><strong><?php echo $h['count']; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

    <?php elseif ($report_type == 'health'): ?>
        <?php
        $animal_filter = $_GET['animal'] ?? '';
        
        $query = "
            SELECT h.*, a.name as animal_name 
            FROM health_records h 
            JOIN animals a ON h.animal_id = a.animal_id 
            WHERE a.owner_id=? AND h.record_date BETWEEN ? AND ?
        ";
        $params = [$owner_id, $date_from, $date_to];
        
        if ($animal_filter) {
            $query .= " AND h.animal_id=?";
            $params[] = $animal_filter;
        }
        
        $query .= " ORDER BY h.record_date DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $records = $stmt->fetchAll();
        ?>
        
        <h3>Health Records</h3>
        <?php if (empty($records)): ?>
            <div class="empty-state">
                <p>No health records found for this period.</p>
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
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $r): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($r['record_date'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($r['animal_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($r['record_type']); ?></td>
                        <td><?php echo htmlspecialchars($r['description']); ?></td>
                        <td><?php echo htmlspecialchars($r['vet_name'] ?: '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    <?php elseif ($report_type == 'feeding'): ?>
        <?php
        $animal_filter = $_GET['animal'] ?? '';
        
        $query = "
            SELECT f.*, a.name as animal_name 
            FROM feeding_logs f 
            JOIN animals a ON f.animal_id = a.animal_id 
            WHERE a.owner_id=? AND f.feeding_date BETWEEN ? AND ?
        ";
        $params = [$owner_id, $date_from, $date_to];
        
        if ($animal_filter) {
            $query .= " AND f.animal_id=?";
            $params[] = $animal_filter;
        }
        
        $query .= " ORDER BY f.feeding_date DESC, f.feeding_time DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $feedings = $stmt->fetchAll();
        ?>
        
        <h3>Feeding Logs</h3>
        <?php if (empty($feedings)): ?>
            <div class="empty-state">
                <p>No feeding logs found for this period.</p>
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
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($feedings as $f): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($f['feeding_date'])); ?></td>
                        <td><?php echo date('h:i A', strtotime($f['feeding_time'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($f['animal_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($f['quantity'] . ' ' . $f['unit']); ?></td>
                        <td><?php echo htmlspecialchars($f['notes'] ?: '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top: 20px; text-align: right;">
                <strong>Total Feedings:</strong> <?php echo count($feedings); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>