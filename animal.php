<?php
require_once '../../includes/config.php';

$animal_tag = trim($_GET['tag'] ?? '');

if (!$animal_tag) {
    die('No animal tag provided.');
}

// Look up animal by tag
$stmt = $pdo->prepare("
    SELECT a.*, o.full_name as owner_name, o.phone as owner_phone
    FROM animals a
    JOIN pet_owners o ON a.owner_id = o.owner_id
    WHERE a.animal_tag = ?
");
$stmt->execute([$animal_tag]);
$animal = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $animal ? htmlspecialchars($animal['name']) : 'Animal Not Found'; ?> - Domestic Animal System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .card { background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); padding: 30px; max-width: 450px; width: 100%; }
        .header { text-align: center; margin-bottom: 25px; }
        .header h1 { font-size: 1.8em; color: #333; }
        .tag { display: inline-block; background: #28a745; color: white; padding: 5px 15px; border-radius: 20px; font-family: monospace; font-size: 14px; letter-spacing: 1px; margin-top: 8px; }
        .info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .info-label { color: #888; font-size: 14px; }
        .info-value { font-weight: 600; color: #333; }
        .badge { padding: 3px 10px; border-radius: 12px; font-size: 12px; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .not-found { text-align: center; color: #dc3545; }
        .paw { font-size: 60px; display: block; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($animal): ?>
            <div class="header">
                <span class="paw">🐾</span>
                <h1><?php echo htmlspecialchars($animal['name']); ?></h1>
                <span class="tag"><?php echo htmlspecialchars($animal['animal_tag']); ?></span>
            </div>

            <div class="info-row">
                <span class="info-label">Species</span>
                <span class="info-value"><?php echo htmlspecialchars($animal['species']); ?></span>
            </div>
            <?php if ($animal['breed']): ?>
            <div class="info-row">
                <span class="info-label">Breed</span>
                <span class="info-value"><?php echo htmlspecialchars($animal['breed']); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($animal['gender']): ?>
            <div class="info-row">
                <span class="info-label">Gender</span>
                <span class="info-value"><?php echo htmlspecialchars($animal['gender']); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($animal['color']): ?>
            <div class="info-row">
                <span class="info-label">Color</span>
                <span class="info-value"><?php echo htmlspecialchars($animal['color']); ?></span>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span class="info-label">Health Status</span>
                <span class="info-value">
                    <span class="badge <?php echo $animal['health_status'] == 'Healthy' ? 'badge-success' : 'badge-warning'; ?>">
                        <?php echo htmlspecialchars($animal['health_status']); ?>
                    </span>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Owner</span>
                <span class="info-value"><?php echo htmlspecialchars($animal['owner_name']); ?></span>
            </div>
            <?php if ($animal['owner_phone']): ?>
            <div class="info-row">
                <span class="info-label">Contact</span>
                <span class="info-value"><?php echo htmlspecialchars($animal['owner_phone']); ?></span>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="not-found">
                <span class="paw">❓</span>
                <h2>Animal Not Found</h2>
                <p style="color:#666; margin-top:10px;">Tag: <?php echo htmlspecialchars($animal_tag); ?></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
