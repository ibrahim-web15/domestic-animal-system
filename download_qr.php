<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireOwner();

$owner_id = $_SESSION['user_id'];
$animal_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$animal_id) {
    header('Location: animals.php');
    exit();
}

// Verify the animal belongs to this owner
$stmt = $pdo->prepare("SELECT * FROM animals WHERE animal_id = ? AND owner_id = ?");
$stmt->execute([$animal_id, $owner_id]);
$animal = $stmt->fetch();

if (!$animal || !$animal['qr_code_path']) {
    header('Location: animals.php');
    exit();
}

$file_path = str_replace('\\', '/', dirname(__DIR__, 2)) . '/' . $animal['qr_code_path'];

if (!file_exists($file_path)) {
    header('Location: animals.php');
    exit();
}

// Force download
$filename = 'QR_' . $animal['animal_tag'] . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $animal['name']) . '.png';
header('Content-Type: image/png');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit();
?>