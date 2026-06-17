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

if (!$animal) {
    header('Location: animals.php');
    exit();
}

$page_title = 'QR Code - ' . htmlspecialchars($animal['name']);
include 'includes/header.php';
?>

<div class="card" style="max-width: 500px; margin: 0 auto; text-align: center;">
    <div class="card-header">
        <h2>📱 <?php echo htmlspecialchars($animal['name']); ?>'s QR Code</h2>
        <a href="animals.php?view=<?php echo $animal['animal_id']; ?>" class="btn btn-secondary btn-sm">← Back</a>
    </div>

    <div style="padding: 20px;">
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; display: inline-block; margin-bottom: 20px;">
            <strong>🔖 Animal Tag:</strong>
            <div style="font-family: monospace; font-size: 22px; background: #333; color: white; padding: 8px 20px; border-radius: 8px; margin-top: 8px; letter-spacing: 2px;">
                <?php echo htmlspecialchars($animal['animal_tag']); ?>
            </div>
        </div>

        <?php
        $qr_abs_file = str_replace('\\', '/', dirname(__DIR__, 2)) . '/' . $animal['qr_code_path'];
        $qr_abs_url  = '/domestic-animal-system/' . $animal['qr_code_path'];
        if ($animal['qr_code_path'] && file_exists($qr_abs_file)): ?>
            <div style="margin: 20px 0;">
                <img src="<?php echo htmlspecialchars($qr_abs_url); ?>"
                     alt="QR Code for <?php echo htmlspecialchars($animal['name']); ?>"
                     style="width: 250px; height: 250px; border: 4px solid #28a745; border-radius: 10px;">
            </div>

            <p style="color: #666; margin-bottom: 20px;">Scan this QR code to view <?php echo htmlspecialchars($animal['name']); ?>'s profile.</p>

            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <a href="download_qr.php?id=<?php echo $animal['animal_id']; ?>" class="btn btn-primary">⬇️ Download QR</a>
                <button onclick="window.print()" class="btn btn-secondary">🖨️ Print</button>
                <a href="animals.php?regenerate_qr=<?php echo $animal['animal_id']; ?>" class="btn btn-warning">🔄 Regenerate</a>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">No QR code found for this animal.</div>
            <a href="animals.php?regenerate_qr=<?php echo $animal['animal_id']; ?>" class="btn btn-primary">Generate QR Code</a>
        <?php endif; ?>
    </div>
</div>

<style>
@media print {
    .navbar, .btn, .card-header a { display: none !important; }
}
</style>

<?php include 'includes/footer.php'; ?>