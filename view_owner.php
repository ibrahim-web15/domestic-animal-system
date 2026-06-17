<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Require admin access
requireAdmin();

$owner_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$owner_id) {
    $_SESSION['error'] = "Invalid owner ID";
    header('Location: manage_owners.php');
    exit();
}

// Get owner details
$stmt = $pdo->prepare("SELECT * FROM pet_owners WHERE owner_id = ?");
$stmt->execute([$owner_id]);
$owner = $stmt->fetch();

if (!$owner) {
    $_SESSION['error'] = "Owner not found";
    header('Location: manage_owners.php');
    exit();
}

// Get owner's animals with health record count
$stmt = $pdo->prepare("
    SELECT a.*,
           (SELECT COUNT(*) FROM health_records WHERE animal_id = a.animal_id) as health_count
    FROM animals a
    WHERE a.owner_id = ?
    ORDER BY a.name
");
$stmt->execute([$owner_id]);
$animals = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Owner - Domestic Animal System</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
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
        
        .profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .profile-header h1 {
            color: #333;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 8px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
        }
        
        .info-label {
            font-size: 14px;
            color: #888;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .animals-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        .animals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .animal-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #f5576c;
        }
        
        .animal-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .animal-detail {
            font-size: 14px;
            color: #666;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            🐾 Domestic Animal System - Owner Details
        </div>
        <div class="user-menu">
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="profile-card">
            <div class="profile-header">
                <h1>👤 <?php echo htmlspecialchars($owner['full_name']); ?></h1>
                <a href="manage_owners.php" class="btn-back">← Back to Owners</a>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Username</div>
                    <div class="info-value"><?php echo htmlspecialchars($owner['username']); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($owner['email']); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($owner['phone'] ?: 'Not provided'); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo $owner['is_active'] ? 'active' : 'inactive'; ?>">
                            <?php echo $owner['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Member Since</div>
                    <div class="info-value"><?php echo date('F d, Y', strtotime($owner['created_at'])); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Last Updated</div>
                    <div class="info-value"><?php echo date('F d, Y', strtotime($owner['updated_at'])); ?></div>
                </div>
            </div>
            
            <?php if (!empty($owner['address'])): ?>
            <div style="margin-top: 20px;">
                <h3>Address</h3>
                <p><?php echo nl2br(htmlspecialchars($owner['address'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="animals-section">
            <h2>🐕 Owner's Animals (<?php echo count($animals); ?>)</h2>
            
            <?php if (empty($animals)): ?>
                <p style="text-align: center; color: #888; padding: 40px;">
                    This owner hasn't added any animals yet.
                </p>
            <?php else: ?>
                <div class="animals-grid">
                    <?php foreach ($animals as $animal): ?>
                    <div class="animal-card" id="animal-<?php echo $animal['animal_id']; ?>">
                        <div class="animal-name">
                            <?php
                            $species_icon = match($animal['species']) {
                                'Dog'    => '🐕',
                                'Cat'    => '🐈',
                                'Bird'   => '🐦',
                                'Rabbit' => '🐇',
                                'Cow'    => '🐄',
                                'Horse'  => '🐎',
                                'Goat'   => '🐐',
                                'Sheep'  => '🐑',
                                'Pig'    => '🐖',
                                default  => '🐾'
                            };
                            echo $species_icon . ' ' . htmlspecialchars($animal['name']);
                            ?>
                        </div>

                        <!-- Summary row -->
                        <div class="animal-detail">
                            <strong>Tag:</strong>
                            <code style="background:#eee;padding:1px 6px;border-radius:4px;font-size:12px;">
                                <?php echo htmlspecialchars($animal['animal_tag']); ?>
                            </code>
                        </div>
                        <div class="animal-detail"><strong>Species:</strong> <?php echo htmlspecialchars($animal['species']); ?></div>
                        <div class="animal-detail"><strong>Breed:</strong> <?php echo htmlspecialchars($animal['breed'] ?: 'Unknown'); ?></div>
                        <?php if ($animal['gender']): ?>
                        <div class="animal-detail"><strong>Gender:</strong> <?php echo htmlspecialchars($animal['gender']); ?></div>
                        <?php endif; ?>
                        <?php if ($animal['birthdate']): ?>
                        <div class="animal-detail"><strong>Age:</strong>
                            <?php
                            $age = date_diff(date_create($animal['birthdate']), date_create('today'))->y;
                            echo $age . ' yr(s) (' . date('M d, Y', strtotime($animal['birthdate'])) . ')';
                            ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($animal['color']): ?>
                        <div class="animal-detail"><strong>Color:</strong> <?php echo htmlspecialchars($animal['color']); ?></div>
                        <?php endif; ?>
                        <div class="animal-detail" style="margin-top:8px;">
                            <strong>Health:</strong>
                            <span style="display:inline-block;padding:2px 10px;border-radius:12px;font-size:12px;font-weight:600;
                                background:<?php echo $animal['health_status'] == 'Healthy' ? '#d4edda' : ($animal['health_status'] == 'In Treatment' ? '#fff3cd' : '#f8d7da'); ?>;
                                color:<?php echo $animal['health_status'] == 'Healthy' ? '#155724' : ($animal['health_status'] == 'In Treatment' ? '#856404' : '#721c24'); ?>;">
                                <?php echo htmlspecialchars($animal['health_status']); ?>
                            </span>
                        </div>
                        <div class="animal-detail"><strong>Health Records:</strong> <?php echo $animal['health_count']; ?></div>
                        <div class="animal-detail"><strong>Registered:</strong> <?php echo date('M d, Y', strtotime($animal['created_at'])); ?></div>

                        <?php if ($animal['qr_code_path']): ?>
                        <div style="margin-top:12px;">
                            <img src="/domestic-animal-system/<?php echo htmlspecialchars($animal['qr_code_path']); ?>"
                                 style="width:70px;height:70px;border:2px solid #f5576c;border-radius:6px;">
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>