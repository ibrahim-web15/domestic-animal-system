<?php
session_start();
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] === 'admin') {
        header('Location: pages/admin/dashboard.php');
        exit();
    } else {
        header('Location: pages/pet_owner/dashboard.php');
        exit();
    }
}

$error = '';
$success = '';

// Check for logout message
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $success = 'You have been successfully logged out.';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $login_type = $_POST['login_type'] ?? 'owner';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        if ($login_type === 'admin') {
            // Admin login - CHECK ADMIN TABLE FIRST
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND is_active = TRUE");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Set admin session
                $_SESSION['user_id'] = $user['admin_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_type'] = 'admin';
                $_SESSION['admin_role'] = $user['role'];
                
                // Update last login
                $update = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE admin_id = ?");
                $update->execute([$user['admin_id']]);
                
                // Redirect to admin dashboard
                header('Location: pages/admin/dashboard.php');
                exit();
            } else {
                $error = 'Invalid admin credentials';
            }
        } else {
            // Pet owner login
            $stmt = $pdo->prepare("SELECT * FROM pet_owners WHERE username = ? AND is_active = TRUE");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Set owner session
                $_SESSION['user_id'] = $user['owner_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_type'] = 'owner';
                
                // Redirect to pet owner dashboard
                header('Location: pages/pet_owner/dashboard.php');
                exit();
            } else {
                $error = 'Invalid owner credentials';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Domestic Animal System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            max-width: 450px;
            width: 100%;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo h1 {
            font-size: 2.2em;
            color: #333;
            margin-bottom: 5px;
        }
        
        .logo p {
            color: #667eea;
            font-size: 1.1em;
            font-weight: 500;
        }
        
        .login-type-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            justify-content: center;
        }
        
        .login-type-btn {
            flex: 1;
            padding: 15px;
            border: 2px solid #e1e1e1;
            background: white;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        
        .login-type-btn.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .login-type-btn.admin.active {
            border-color: #f093fb;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .form-group input:focus {
            border-color: #667eea;
            outline: none;
            background: white;
        }
        
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn-login.admin-mode {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }
        
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .admin-hint {
            background: #fff3e0;
            color: #ef6c00;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }
        
        .admin-hint.show {
            display: block;
        }
        
        .test-credentials {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            font-size: 13px;
        }
        
        .credential-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            padding: 8px;
            background: white;
            border-radius: 5px;
        }
        
        .credential-label {
            font-weight: 600;
            color: #666;
        }
        
        .credential-value {
            color: #333;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <h1>🐾 Domestic Animal</h1>
            <p>Maintenance System</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <strong>❌ Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>✅ Success:</strong> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <!-- Login Type Selector -->
        <div class="login-type-selector">
            <div class="login-type-btn active" onclick="setLoginType('owner')" id="ownerBtn">
                <span style="font-size: 24px; display: block;">🐕</span>
                <span>Pet Owner</span>
            </div>
            <div class="login-type-btn admin" onclick="setLoginType('admin')" id="adminBtn">
                <span style="font-size: 24px; display: block;">👑</span>
                <span>Administrator</span>
            </div>
        </div>
        
        <!-- Admin Hint -->
        <div class="admin-hint" id="adminHint">
            👑 You're logging in as an Administrator. Use your admin credentials.
        </div>
        
        <form method="POST" action="" id="loginForm">
            <input type="hidden" name="login_type" id="loginType" value="owner">
            
            <div class="form-group">
                <label for="username" id="usernameLabel">👤 Username</label>
                <input type="text" id="username" name="username" 
                       placeholder="Enter your username" 
                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       required>
            </div>
            
            <div class="form-group">
                <label for="password">🔒 Password</label>
                <input type="password" id="password" name="password" 
                       placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="btn-login" id="loginButton">Login as Pet Owner</button>
        </form>
        
        <div class="register-link">
            Don't have an account? <a href="register.php">Register as Pet Owner</a>
        </div>
        
        <!-- Test Credentials -->
        <div class="test-credentials">
            <div style="font-weight: 600; margin-bottom: 10px;">🔐 Test Credentials:</div>
            <div class="credential-row">
                <span class="credential-label">🐕 Pet Owner:</span>
                <span class="credential-value">Register new account</span>
            </div>
            <div class="credential-row">
                <span class="credential-label">👑 Admin:</span>
                <span class="credential-value">admin / Admin@123</span>
            </div>
        </div>
    </div>

    <script>
        function setLoginType(type) {
            const ownerBtn = document.getElementById('ownerBtn');
            const adminBtn = document.getElementById('adminBtn');
            const loginType = document.getElementById('loginType');
            const loginButton = document.getElementById('loginButton');
            const usernameLabel = document.getElementById('usernameLabel');
            const adminHint = document.getElementById('adminHint');
            
            if (type === 'admin') {
                // Admin mode
                adminBtn.classList.add('active');
                ownerBtn.classList.remove('active');
                loginType.value = 'admin';
                loginButton.textContent = 'Login as Administrator';
                loginButton.classList.add('admin-mode');
                usernameLabel.innerHTML = '👑 Admin Username';
                adminHint.classList.add('show');
            } else {
                // Owner mode
                ownerBtn.classList.add('active');
                adminBtn.classList.remove('active');
                loginType.value = 'owner';
                loginButton.textContent = 'Login as Pet Owner';
                loginButton.classList.remove('admin-mode');
                usernameLabel.innerHTML = '👤 Username';
                adminHint.classList.remove('show');
            }
        }
        
        // Auto-detect admin username
        document.getElementById('username').addEventListener('input', function(e) {
            if (e.target.value.toLowerCase().includes('admin')) {
                setLoginType('admin');
            }
        });
        
        // Keyboard shortcut for admin demo (Ctrl+Shift+A)
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.shiftKey && e.key === 'A') {
                setLoginType('admin');
                document.getElementById('username').value = 'admin';
                document.getElementById('password').value = 'Admin@123';
                e.preventDefault();
            }
        });
    </script>
</body>
</html>