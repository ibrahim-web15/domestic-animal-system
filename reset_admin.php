<?php
/**
 * reset_admin.php — Drop in project root, open in browser, DELETE after use.
 * http://localhost/domestic-animal-system/reset_admin.php
 */
require_once 'includes/config.php';

$message = '';
$type    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_pass    = trim($_POST['new_password'] ?? '');
    $confirm     = trim($_POST['confirm_password'] ?? '');
    $admin_id    = (int)($_POST['admin_id'] ?? 0);

    if (empty($new_pass) || strlen($new_pass) < 6) {
        $message = 'Password must be at least 6 characters.';
        $type    = 'error';
    } elseif ($new_pass !== $confirm) {
        $message = 'Passwords do not match.';
        $type    = 'error';
    } else {
        $hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE admin_id = ?");
        if ($stmt->execute([$hash, $admin_id]) && $stmt->rowCount() > 0) {
            $message = "✅ Password reset successfully! You can now login with your new password.";
            $type    = 'success';
        } else {
            $message = 'Failed to update password. Admin not found.';
            $type    = 'error';
        }
    }
}

$admins = $pdo->query("SELECT admin_id, username, full_name, role FROM admins ORDER BY admin_id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',sans-serif; background:linear-gradient(135deg,#f093fb,#f5576c); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .card { background:white; border-radius:20px; padding:40px; max-width:480px; width:100%; box-shadow:0 30px 60px rgba(0,0,0,0.2); }
        h1 { color:#333; margin-bottom:6px; font-size:1.6em; }
        .subtitle { color:#888; font-size:14px; margin-bottom:25px; }
        .alert { padding:14px; border-radius:10px; margin-bottom:20px; font-size:14px; }
        .alert.success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .alert.error   { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .form-group { margin-bottom:20px; }
        label { display:block; font-weight:600; color:#555; font-size:14px; margin-bottom:6px; }
        select, input[type=password] { width:100%; padding:12px 15px; border:2px solid #e1e1e1; border-radius:10px; font-size:15px; outline:none; transition:border-color 0.2s; }
        select:focus, input:focus { border-color:#f5576c; }
        .btn { width:100%; padding:14px; background:linear-gradient(135deg,#f093fb,#f5576c); color:white; border:none; border-radius:10px; font-size:16px; font-weight:600; cursor:pointer; margin-top:5px; }
        .btn:hover { opacity:0.9; }
        .warning { background:#fff3cd; color:#856404; padding:12px; border-radius:8px; font-size:13px; margin-top:20px; }
        .admin-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:12px; background:#cce5ff; color:#004085; margin-left:6px; }
    </style>
</head>
<body>
<div class="card">
    <h1>🔑 Reset Admin Password</h1>
    <p class="subtitle">Select your admin account and set a new password.</p>

    <?php if ($message): ?>
        <div class="alert <?php echo $type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($type !== 'success'): ?>
    <form method="POST">
        <div class="form-group">
            <label>Admin Account</label>
            <select name="admin_id" required>
                <option value="">Select admin...</option>
                <?php foreach ($admins as $a): ?>
                    <option value="<?php echo $a['admin_id']; ?>">
                        <?php echo htmlspecialchars($a['username']); ?> — <?php echo htmlspecialchars($a['full_name']); ?>
                        (<?php echo htmlspecialchars($a['role']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="Enter new password" required>
        </div>

        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Re-enter new password" required>
        </div>

        <button type="submit" class="btn">Reset Password</button>
    </form>
    <?php else: ?>
        <a href="index.php" style="display:block; text-align:center; margin-top:15px; color:#f5576c; font-weight:600;">→ Go to Login</a>
    <?php endif; ?>

    <div class="warning">⚠️ Delete <strong>reset_admin.php</strong> from your server after use.</div>
</div>
</body>
</html>