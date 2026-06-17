<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Require admin access
requireAdmin();

$current_admin_id = $_SESSION['user_id'];
$current_admin_role = $_SESSION['admin_role'];

// Get admin ID from URL
$admin_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$admin_id) {
    $_SESSION['error'] = "Invalid admin ID";
    header('Location: manage_admins.php');
    exit();
}

// Get admin details
$stmt = $pdo->prepare("SELECT * FROM admins WHERE admin_id = ?");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

if (!$admin) {
    $_SESSION['error'] = "Admin not found";
    header('Location: manage_admins.php');
    exit();
}

// Check permissions (only super admin can edit other super admins)
if ($admin['role'] === 'super_admin' && $current_admin_role !== 'super_admin' && $admin_id != $current_admin_id) {
    $_SESSION['error'] = "You don't have permission to edit this admin";
    header('Location: manage_admins.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($full_name) || empty($email)) {
        $error = 'Full name and email are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (!empty($password) && strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Build update query
        if (!empty($password)) {
            // Update with new password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET full_name = ?, email = ?, role = ?, password_hash = ? WHERE admin_id = ?");
            $params = [$full_name, $email, $role, $password_hash, $admin_id];
        } else {
            // Update without password
            $stmt = $pdo->prepare("UPDATE admins SET full_name = ?, email = ?, role = ? WHERE admin_id = ?");
            $params = [$full_name, $email, $role, $admin_id];
        }
        
        if ($stmt->execute($params)) {
            logAdminAction($pdo, $current_admin_id, 'Updated admin', "Updated admin ID: $admin_id");
            $_SESSION['success'] = "Admin updated successfully!";
            header('Location: manage_admins.php');
            exit();
        } else {
            $error = 'Failed to update admin';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Admin - Domestic Animal System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            border-color: #f5576c;
            outline: none;
            box-shadow: 0 0 0 4px rgba(245, 87, 108, 0.1);
        }
        
        .btn-update {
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
        }
        
        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(245, 87, 108, 0.4);
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .password-hint {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #f5576c;
            text-decoration: none;
            font-weight: 600;
        }
        
        .info-box {
            background: #e8f4ff;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✏️ Edit Administrator</h1>
        <p class="subtitle">Update admin information for <?php echo htmlspecialchars($admin['username']); ?></p>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <strong>❌ Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <strong>ℹ️ Info:</strong> Leave password blank to keep current password.
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled>
                <small style="color: #888;">Username cannot be changed</small>
            </div>
            
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" 
                       value="<?php echo htmlspecialchars($admin['full_name']); ?>"
                       required>
            </div>
            
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" 
                       value="<?php echo htmlspecialchars($admin['email']); ?>"
                       required>
            </div>
            
            <div class="form-group">
                <label>Role</label>
                <select name="role" <?php echo $current_admin_role !== 'super_admin' && $admin_id != $current_admin_id ? 'disabled' : ''; ?>>
                    <option value="admin" <?php echo $admin['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="super_admin" <?php echo $admin['role'] === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                    <option value="moderator" <?php echo $admin['role'] === 'moderator' ? 'selected' : ''; ?>>Moderator</option>
                </select>
                <?php if ($current_admin_role !== 'super_admin' && $admin_id != $current_admin_id): ?>
                    <small style="color: #888;">Only Super Admins can change roles</small>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label>New Password (optional)</label>
                <input type="password" name="password" placeholder="Enter new password">
                <div class="password-hint">Minimum 8 characters. Leave blank to keep current.</div>
            </div>
            
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" placeholder="Confirm new password">
            </div>
            
            <button type="submit" class="btn-update">Update Admin</button>
        </form>
        
        <div class="back-link">
            <a href="manage_admins.php">← Back to Admin Management</a>
        </div>
    </div>
</body>
</html>