<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Require admin access
requireAdmin();

$current_admin_id = $_SESSION['user_id'];
$current_admin_role = $_SESSION['admin_role'];

// Check if settings table exists, create if not
$pdo->exec("
    CREATE TABLE IF NOT EXISTS system_settings (
        setting_id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_type VARCHAR(50) DEFAULT 'text',
        description TEXT,
        updated_by INT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (updated_by) REFERENCES admins(admin_id)
    )
");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $current_admin_role === 'super_admin') {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8); // Remove 'setting_' prefix
            
            // Check if setting exists
            $check = $pdo->prepare("SELECT setting_id FROM system_settings WHERE setting_key = ?");
            $check->execute([$setting_key]);
            
            if ($check->fetch()) {
                // Update
                $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?");
                $stmt->execute([$value, $current_admin_id, $setting_key]);
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)");
                $stmt->execute([$setting_key, $value, $current_admin_id]);
            }
        }
    }
    
    logAdminAction($pdo, $current_admin_id, 'Updated system settings', 'System settings were updated');
    $_SESSION['success'] = "System settings updated successfully!";
    header('Location: system_settings.php');
    exit();
}

// Get all settings
$settings = [];
$stmt = $pdo->query("SELECT * FROM system_settings ORDER BY setting_key");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row;
}

// Default settings if not exists
$default_settings = [
    'site_name' => ['value' => 'Domestic Animal System', 'type' => 'text', 'desc' => 'Website name'],
    'site_description' => ['value' => 'Manage your domestic animals efficiently', 'type' => 'textarea', 'desc' => 'Site description'],
    'items_per_page' => ['value' => '20', 'type' => 'number', 'desc' => 'Number of items per page'],
    'allow_registration' => ['value' => '1', 'type' => 'checkbox', 'desc' => 'Allow new user registration'],
    'require_email_verification' => ['value' => '0', 'type' => 'checkbox', 'desc' => 'Require email verification'],
    'default_user_role' => ['value' => 'pet_owner', 'type' => 'select', 'options' => ['pet_owner' => 'Pet Owner'], 'desc' => 'Default role for new users'],
    'session_timeout' => ['value' => '3600', 'type' => 'number', 'desc' => 'Session timeout in seconds'],
    'max_login_attempts' => ['value' => '5', 'type' => 'number', 'desc' => 'Maximum login attempts before lockout'],
    'lockout_duration' => ['value' => '900', 'type' => 'number', 'desc' => 'Lockout duration in seconds'],
    'maintenance_mode' => ['value' => '0', 'type' => 'checkbox', 'desc' => 'Put site in maintenance mode'],
    'contact_email' => ['value' => 'admin@domesticanimals.com', 'type' => 'email', 'desc' => 'Contact email address'],
    'support_phone' => ['value' => '', 'type' => 'text', 'desc' => 'Support phone number'],
    'enable_notifications' => ['value' => '1', 'type' => 'checkbox', 'desc' => 'Enable email notifications'],
    'backup_frequency' => ['value' => 'daily', 'type' => 'select', 'options' => ['hourly' => 'Hourly', 'daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'], 'desc' => 'Database backup frequency'],
    'date_format' => ['value' => 'Y-m-d', 'type' => 'text', 'desc' => 'Date format (PHP date format)'],
    'time_format' => ['value' => 'H:i:s', 'type' => 'text', 'desc' => 'Time format (PHP time format)'],
    'timezone' => ['value' => 'America/New_York', 'type' => 'select', 'options' => ['America/New_York' => 'Eastern Time', 'America/Chicago' => 'Central Time', 'America/Denver' => 'Mountain Time', 'America/Los_Angeles' => 'Pacific Time', 'UTC' => 'UTC'], 'desc' => 'System timezone'],
];

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Domestic Animal System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
        }
        
        .navbar {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }
        
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
            color: white;
        }
        
        .logout-btn {
            padding: 8px 16px;
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        
        .container {
            max-width: 1000px;
            margin: 80px auto 40px;
            padding: 0 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 8px;
        }
        
        .settings-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        .settings-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }
        
        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: #888;
            position: relative;
        }
        
        .tab-btn.active {
            color: #f5576c;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            right: 0;
            height: 3px;
            background: #f5576c;
        }
        
        .settings-tab {
            display: none;
        }
        
        .settings-tab.active {
            display: block;
        }
        
        .setting-group {
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .setting-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .setting-group input[type="text"],
        .setting-group input[type="number"],
        .setting-group input[type="email"],
        .setting-group select,
        .setting-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .setting-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-right: 10px;
        }
        
        .setting-description {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }
        
        .btn-save {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .btn-save:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(245, 87, 108, 0.3);
        }
        
        .btn-save:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .warning-box {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .checkbox-wrapper {
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            🐾 Domestic Animal System - System Settings
        </div>
        <div class="user-menu">
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-header">
            <h1>⚙️ System Settings</h1>
            <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($current_admin_role !== 'super_admin'): ?>
            <div class="warning-box">
                ⚠️ You are viewing settings as read-only. Only Super Admins can modify system settings.
            </div>
        <?php endif; ?>
        
        <div class="settings-card">
            <div class="settings-tabs">
                <button class="tab-btn active" onclick="showTab('general')">General</button>
                <button class="tab-btn" onclick="showTab('security')">Security</button>
                <button class="tab-btn" onclick="showTab('notifications')">Notifications</button>
                <button class="tab-btn" onclick="showTab('display')">Display</button>
                <button class="tab-btn" onclick="showTab('backup')">Backup</button>
            </div>
            
            <form method="POST" action="" id="settingsForm">
                <!-- General Settings Tab -->
                <div class="settings-tab active" id="tab-general">
                    <div class="setting-group">
                        <label>Site Name</label>
                        <input type="text" name="setting_site_name" 
                               value="<?php echo htmlspecialchars($settings['site_name']['setting_value'] ?? $default_settings['site_name']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['site_name']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Site Description</label>
                        <textarea name="setting_site_description" rows="3" <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>><?php echo htmlspecialchars($settings['site_description']['setting_value'] ?? $default_settings['site_description']['value']); ?></textarea>
                        <div class="setting-description"><?php echo $default_settings['site_description']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Contact Email</label>
                        <input type="email" name="setting_contact_email" 
                               value="<?php echo htmlspecialchars($settings['contact_email']['setting_value'] ?? $default_settings['contact_email']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['contact_email']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Support Phone</label>
                        <input type="text" name="setting_support_phone" 
                               value="<?php echo htmlspecialchars($settings['support_phone']['setting_value'] ?? $default_settings['support_phone']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['support_phone']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Items Per Page</label>
                        <input type="number" name="setting_items_per_page" 
                               value="<?php echo htmlspecialchars($settings['items_per_page']['setting_value'] ?? $default_settings['items_per_page']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['items_per_page']['desc']; ?></div>
                    </div>
                </div>
                
                <!-- Security Settings Tab -->
                <div class="settings-tab" id="tab-security">
                    <div class="checkbox-wrapper setting-group">
                        <input type="checkbox" name="setting_allow_registration" value="1" 
                               <?php echo ($settings['allow_registration']['setting_value'] ?? $default_settings['allow_registration']['value']) ? 'checked' : ''; ?>
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <label style="display: inline;">Allow New User Registration</label>
                        <div class="setting-description"><?php echo $default_settings['allow_registration']['desc']; ?></div>
                    </div>
                    
                    <div class="checkbox-wrapper setting-group">
                        <input type="checkbox" name="setting_require_email_verification" value="1" 
                               <?php echo ($settings['require_email_verification']['setting_value'] ?? $default_settings['require_email_verification']['value']) ? 'checked' : ''; ?>
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <label style="display: inline;">Require Email Verification</label>
                        <div class="setting-description"><?php echo $default_settings['require_email_verification']['desc']; ?></div>
                    </div>
                    
                    <div class="checkbox-wrapper setting-group">
                        <input type="checkbox" name="setting_maintenance_mode" value="1" 
                               <?php echo ($settings['maintenance_mode']['setting_value'] ?? $default_settings['maintenance_mode']['value']) ? 'checked' : ''; ?>
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <label style="display: inline;">Maintenance Mode</label>
                        <div class="setting-description"><?php echo $default_settings['maintenance_mode']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Session Timeout (seconds)</label>
                        <input type="number" name="setting_session_timeout" 
                               value="<?php echo htmlspecialchars($settings['session_timeout']['setting_value'] ?? $default_settings['session_timeout']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['session_timeout']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Max Login Attempts</label>
                        <input type="number" name="setting_max_login_attempts" 
                               value="<?php echo htmlspecialchars($settings['max_login_attempts']['setting_value'] ?? $default_settings['max_login_attempts']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['max_login_attempts']['desc']; ?></div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Lockout Duration (seconds)</label>
                        <input type="number" name="setting_lockout_duration" 
                               value="<?php echo htmlspecialchars($settings['lockout_duration']['setting_value'] ?? $default_settings['lockout_duration']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['lockout_duration']['desc']; ?></div>
                    </div>
                </div>
                
                <!-- Notifications Tab -->
                <div class="settings-tab" id="tab-notifications">
                    <div class="checkbox-wrapper setting-group">
                        <input type="checkbox" name="setting_enable_notifications" value="1" 
                               <?php echo ($settings['enable_notifications']['setting_value'] ?? $default_settings['enable_notifications']['value']) ? 'checked' : ''; ?>
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <label style="display: inline;">Enable Email Notifications</label>
                        <div class="setting-description"><?php echo $default_settings['enable_notifications']['desc']; ?></div>
                    </div>
                </div>
                
                <!-- Display Settings Tab -->
                <div class="settings-tab" id="tab-display">
                    <div class="setting-group">
                        <label>Date Format</label>
                        <input type="text" name="setting_date_format" 
                               value="<?php echo htmlspecialchars($settings['date_format']['setting_value'] ?? $default_settings['date_format']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['date_format']['desc']; ?> (e.g., Y-m-d)</div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Time Format</label>
                        <input type="text" name="setting_time_format" 
                               value="<?php echo htmlspecialchars($settings['time_format']['setting_value'] ?? $default_settings['time_format']['value']); ?>"
                               <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                        <div class="setting-description"><?php echo $default_settings['time_format']['desc']; ?> (e.g., H:i:s)</div>
                    </div>
                    
                    <div class="setting-group">
                        <label>Timezone</label>
                        <select name="setting_timezone" <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                            <?php foreach ($default_settings['timezone']['options'] as $value => $label): ?>
                                <option value="<?php echo $value; ?>" 
                                    <?php echo ($settings['timezone']['setting_value'] ?? $default_settings['timezone']['value']) == $value ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="setting-description"><?php echo $default_settings['timezone']['desc']; ?></div>
                    </div>
                </div>
                
                <!-- Backup Settings Tab -->
                <div class="settings-tab" id="tab-backup">
                    <div class="setting-group">
                        <label>Backup Frequency</label>
                        <select name="setting_backup_frequency" <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                            <?php foreach ($default_settings['backup_frequency']['options'] as $value => $label): ?>
                                <option value="<?php echo $value; ?>" 
                                    <?php echo ($settings['backup_frequency']['setting_value'] ?? $default_settings['backup_frequency']['value']) == $value ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="setting-description"><?php echo $default_settings['backup_frequency']['desc']; ?></div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <a href="backup_database.php" class="btn-save" style="display: inline-block; width: auto; padding: 10px 20px; text-decoration: none; background: #28a745;">Create Backup Now</a>
                    </div>
                </div>
                
                <button type="submit" class="btn-save" <?php echo $current_admin_role !== 'super_admin' ? 'disabled' : ''; ?>>
                    <?php echo $current_admin_role === 'super_admin' ? 'Save All Settings' : 'View Only Mode'; ?>
                </button>
            </form>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // Update tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        // Confirm before saving
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            if (!confirm('Are you sure you want to update system settings?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>