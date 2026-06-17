<?php
$host = 'localhost';
$dbname = 'animal_care';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper functions for database interactions
function getOwnerById($pdo, $owner_id) {
    $stmt = $pdo->prepare("SELECT * FROM pet_owners WHERE owner_id = ?");
    $stmt->execute([$owner_id]);
    return $stmt->fetch();
}

function getAdminById($pdo, $admin_id) {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE admin_id = ?");
    $stmt->execute([$admin_id]);
    return $stmt->fetch();
}

function logAdminAction($pdo, $admin_id, $action, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, ip_address, user_agent, details) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$admin_id, $action, $ip, $user_agent, $details]);
}
?>