<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireAdmin();

$page_title = 'Activity Logs';
include 'includes/header.php';

$current_admin_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Get total count
$count_stmt = $pdo->query("SELECT COUNT(*) FROM admin_logs");
$total_logs = $count_stmt->fetchColumn();
$total_pages = ceil($total_logs / $limit);

// Get logs with admin details
$stmt = $pdo->prepare("
    SELECT l.*, a.username, a.full_name 
    FROM admin_logs l
    JOIN admins a ON l.admin_id = a.admin_id
    ORDER BY l.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

// Get admin list for filter
$admin_list = $pdo->query("SELECT admin_id, username FROM admins ORDER BY username")->fetchAll();

// Get statistics
$today = date('Y-m-d');
$stmt_today = $pdo->prepare("SELECT COUNT(*) FROM admin_logs WHERE DATE(created_at) = ?");
$stmt_today->execute([$today]);
$today_logs = $stmt_today->fetchColumn();

$unique_admins = $pdo->query("SELECT COUNT(DISTINCT admin_id) FROM admin_logs")->fetchColumn();
?>

<!-- Page Header -->
<div class="card">
    <div class="card-header">
        <h2>📋 Activity Logs</h2>
        <div>
            <a href="dashboard.php" class="btn btn-secondary btn-sm">← Back</a>
            <a href="export_report.php?type=activity&from=<?php echo date('Y-m-01'); ?>&to=<?php echo date('Y-m-d'); ?>" class="btn btn-success btn-sm">📥 Export</a>
        </div>
    </div>
    
    <!-- Statistics -->
    <div class="stats-grid" style="margin-bottom: 20px;">
        <div class="stat-card primary" style="padding: 15px;">
            <div class="stat-number"><?php echo $total_logs; ?></div>
            <div class="stat-label">Total Activities</div>
        </div>
        <div class="stat-card success" style="padding: 15px;">
            <div class="stat-number"><?php echo $today_logs; ?></div>
            <div class="stat-label">Today's Activities</div>
        </div>
        <div class="stat-card info" style="padding: 15px;">
            <div class="stat-number"><?php echo $unique_admins; ?></div>
            <div class="stat-label">Active Admins</div>
        </div>
        <div class="stat-card warning" style="padding: 15px;">
            <div class="stat-number"><?php echo $total_logs > 0 ? round($total_logs / 30, 1) : 0; ?></div>
            <div class="stat-label">Avg Daily</div>
        </div>
    </div>
    
    <!-- Filter Bar -->
    <div style="display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap;">
        <div style="flex: 1;">
            <select id="adminFilter" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                <option value="">All Admins</option>
                <?php foreach ($admin_list as $admin): ?>
                    <option value="<?php echo $admin['admin_id']; ?>"><?php echo htmlspecialchars($admin['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div style="flex: 1;">
            <select id="actionFilter" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
                <option value="">All Actions</option>
                <option value="login">Login</option>
                <option value="logout">Logout</option>
                <option value="create">Create</option>
                <option value="update">Update</option>
                <option value="delete">Delete</option>
            </select>
        </div>
        
        <div style="flex: 1;">
            <input type="date" id="dateFilter" style="width: 100%; padding: 10px; border: 2px solid #e1e1e1; border-radius: 5px;">
        </div>
        
        <div>
            <button onclick="applyFilters()" class="btn btn-primary">Apply Filters</button>
            <button onclick="resetFilters()" class="btn btn-secondary">Reset</button>
        </div>
    </div>
    
    <!-- Logs Table -->
    <div class="table-responsive">
        <table id="logsTable">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px;">
                            No activity logs found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                    <tr data-admin="<?php echo $log['admin_id']; ?>" 
                        data-action="<?php echo strtolower($log['action']); ?>"
                        data-date="<?php echo date('Y-m-d', strtotime($log['created_at'])); ?>">
                        <td>
                            <div><?php echo date('M d, Y', strtotime($log['created_at'])); ?></div>
                            <small style="color: #888;"><?php echo date('h:i:s A', strtotime($log['created_at'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($log['username']); ?></strong>
                            <div><small><?php echo htmlspecialchars($log['full_name']); ?></small></div>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo htmlspecialchars($log['action']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($log['details'] ?: '-'); ?></td>
                        <td><small><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div style="display: flex; justify-content: center; gap: 10px; margin-top: 20px;">
        <?php if ($page > 1): ?>
            <a href="?page=1" class="btn btn-secondary btn-sm">First</a>
            <a href="?page=<?php echo $page-1; ?>" class="btn btn-secondary btn-sm">Previous</a>
        <?php endif; ?>
        
        <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
            <a href="?page=<?php echo $i; ?>" class="btn <?php echo $i == $page ? 'btn-primary' : 'btn-secondary'; ?> btn-sm"><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>" class="btn btn-secondary btn-sm">Next</a>
            <a href="?page=<?php echo $total_pages; ?>" class="btn btn-secondary btn-sm">Last</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function applyFilters() {
    const adminFilter = document.getElementById('adminFilter').value;
    const actionFilter = document.getElementById('actionFilter').value.toLowerCase();
    const dateFilter = document.getElementById('dateFilter').value;
    
    const rows = document.querySelectorAll('#logsTable tbody tr');
    
    rows.forEach(row => {
        let show = true;
        
        if (adminFilter && row.dataset.admin !== adminFilter) {
            show = false;
        }
        
        if (actionFilter && !row.dataset.action.includes(actionFilter)) {
            show = false;
        }
        
        if (dateFilter && row.dataset.date !== dateFilter) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
    });
}

function resetFilters() {
    document.getElementById('adminFilter').value = '';
    document.getElementById('actionFilter').value = '';
    document.getElementById('dateFilter').value = '';
    
    const rows = document.querySelectorAll('#logsTable tbody tr');
    rows.forEach(row => row.style.display = '');
}

// Auto-apply filters when selection changes
document.getElementById('adminFilter').addEventListener('change', applyFilters);
document.getElementById('actionFilter').addEventListener('change', applyFilters);
document.getElementById('dateFilter').addEventListener('change', applyFilters);
</script>

<?php include 'includes/footer.php'; ?>