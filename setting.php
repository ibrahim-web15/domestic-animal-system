<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireOwner();

$page_title = 'Settings';
include 'includes/header.php';

$owner_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user data
$stmt = $pdo->prepare("SELECT * FROM pet_owners WHERE owner_id = ?");
$stmt->execute([$owner_id]);
$user = $stmt->fetch();

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $stmt = $pdo->prepare("UPDATE pet_owners SET full_name=?, email=?, phone=?, address=? WHERE owner_id=?");
        if ($stmt->execute([$full_name, $email, $phone, $address, $owner_id])) {
            $_SESSION['full_name'] = $full_name;
            $message = "Profile updated successfully!";
            // Refresh user data
            $user['full_name'] = $full_name;
            $user['email'] = $email;
            $user['phone'] = $phone;
            $user['address'] = $address;
        } else {
            $error = "Failed to update profile.";
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if (!password_verify($current, $user['password_hash'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE pet_owners SET password_hash=? WHERE owner_id=?");
        if ($stmt->execute([$hash, $owner_id])) {
            $message = "Password changed successfully!";
        } else {
            $error = "Failed to change password.";
        }
    }
}
?>

<!-- Display Messages -->
<?php if ($message): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="row">
    <!-- Profile Settings -->
    <div class="card">
        <div class="card-header">
            <h3>👤 Profile Settings</h3>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                <small style="color: #888;">Username cannot be changed</small>
            </div>
            
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?: ''); ?>">
            </div>
            
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?: ''); ?></textarea>
            </div>
            
            <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
        </form>
    </div>

    <!-- Change Password -->
    <div class="card">
        <div class="card-header">
            <h3>🔒 Change Password</h3>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>
            
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required>
                <small style="color: #888;">Minimum 6 characters</small>
            </div>
            
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            
            <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
        </form>
    </div>
</div>

<!-- Account Information -->
<div class="card">
    <div class="card-header">
        <h3>📋 Account Information</h3>
    </div>
    <table>
        <tr>
            <th style="width: 150px;">Member Since:</th>
            <td><?php echo date('F j, Y', strtotime($user['created_at'])); ?></td>
        </tr>
        <tr>
            <th>Last Updated:</th>
            <td><?php echo date('F j, Y', strtotime($user['updated_at'])); ?></td>
        </tr>
        <tr>
            <th>Account Status:</th>
            <td><span class="badge badge-success">Active</span></td>
        </tr>
    </table>
</div>

<?php include 'includes/footer.php'; ?>