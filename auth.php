<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

/**
 * Authentication and Authorization Functions
 */

// Login functions
function loginOwner($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM pet_owners WHERE username = ? AND is_active = TRUE");
    $stmt->execute([$username]);
    $owner = $stmt->fetch();
    
    if ($owner && password_verify($password, $owner['password_hash'])) {
        $_SESSION['user_type'] = 'owner';
        $_SESSION['user_id'] = $owner['owner_id'];
        $_SESSION['username'] = $owner['username'];
        $_SESSION['full_name'] = $owner['full_name'];
        $_SESSION['email'] = $owner['email'];
        
        return true;
    }
    return false;
}

function loginAdmin($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? AND is_active = TRUE");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['user_type'] = 'admin';
        $_SESSION['user_id'] = $admin['admin_id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['full_name'] = $admin['full_name'];
        $_SESSION['email'] = $admin['email'];
        $_SESSION['admin_role'] = $admin['role'];
        
        // Update last login
        $update = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE admin_id = ?");
        $update->execute([$admin['admin_id']]);
        
        // Log the login
        logAdminAction($pdo, $admin['admin_id'], 'Admin login', 'Successful login');
        
        return true;
    }
    return false;
}

// Registration function for pet owners
function registerOwner($data) {
    global $pdo;
    
    $username = trim($data['username']);
    $email = trim($data['email']);
    
    // Check if username or email exists
    $check = $pdo->prepare("SELECT owner_id FROM pet_owners WHERE username = ? OR email = ?");
    $check->execute([$username, $email]);
    
    if ($check->rowCount() > 0) {
        return ['success' => false, 'message' => 'Username or email already exists'];
    }
    
    $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO pet_owners (username, password_hash, email, full_name, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
    
    if ($stmt->execute([
        $username,
        $password_hash,
        $email,
        $data['full_name'],
        $data['phone'] ?? null,
        $data['address'] ?? null
    ])) {
        return ['success' => true, 'message' => 'Registration successful!'];
    }
    
    return ['success' => false, 'message' => 'Registration failed'];
}

// Registration function for admins (protected)
function registerAdmin($data, $created_by) {
    global $pdo;
    
    $username = trim($data['username']);
    $email = trim($data['email']);
    
    // Check if username or email exists
    $check = $pdo->prepare("SELECT admin_id FROM admins WHERE username = ? OR email = ?");
    $check->execute([$username, $email]);
    
    if ($check->rowCount() > 0) {
        return ['success' => false, 'message' => 'Username or email already exists'];
    }
    
    $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, email, full_name, role) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([
        $username,
        $password_hash,
        $email,
        $data['full_name'],
        $data['role'] ?? 'admin'
    ])) {
        logAdminAction($pdo, $created_by, 'Created new admin', "Created admin: $username");
        return ['success' => true, 'message' => 'Admin created successfully!'];
    }
    
    return ['success' => false, 'message' => 'Failed to create admin'];
}

// Check user type and permissions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

function isAdmin() {
    return (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin');
}

function isOwner() {
    return (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'owner');
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: /domestic-animal-system/index.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: /domestic-animal-system/pages/pet_owner/dashboard.php');
        exit();
    }
}

function requireOwner() {
    requireLogin();
    if (!isOwner()) {
        header('Location: /domestic-animal-system/pages/admin/dashboard.php');
        exit();
    }
}

// Get current user info
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserName() {
    return $_SESSION['full_name'] ?? null;
}

function getCurrentUserType() {
    return $_SESSION['user_type'] ?? null;
}

// Logout function
function logout() {
    if (isAdmin()) {
        global $pdo;
        logAdminAction($pdo, $_SESSION['user_id'], 'Admin logout', 'Successful logout');
    }
    
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

// Check if owner owns specific animal
function ownerOwnsAnimal($pdo, $animal_id) {
    if (!isOwner()) return false;
    
    $stmt = $pdo->prepare("SELECT animal_id FROM animals WHERE animal_id = ? AND owner_id = ?");
    $stmt->execute([$animal_id, $_SESSION['user_id']]);
    return $stmt->fetch() ? true : false;
}
?>