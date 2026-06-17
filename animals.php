<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/tag_generator.php';
require_once '../../includes/qr_generator.php';
requireOwner();

$page_title = 'My Animals';
include 'includes/header.php';

$owner_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Add Animal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $species = $_POST['species'];
    $breed = trim($_POST['breed'] ?? '');
    // If "Other" was selected, use the custom breed input
    if ($breed === 'Other' && !empty($_POST['breed_custom'])) {
        $breed = trim($_POST['breed_custom']);
    }
    $gender = $_POST['gender'];
    $birthdate = $_POST['birthdate'] ?: null;
    $color = trim($_POST['color']);
    $health_status = $_POST['health_status'];
    
    if (empty($name) || empty($species)) {
        $error = "Name and species are required!";
    } else {
        // Generate unique animal tag
        $animal_tag = generateAnimalTag($pdo);
        
        // Insert animal with tag
        $stmt = $pdo->prepare("INSERT INTO animals (owner_id, animal_tag, name, species, breed, birthdate, gender, color, health_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$owner_id, $animal_tag, $name, $species, $breed, $birthdate, $gender, $color, $health_status])) {
            $animal_id = $pdo->lastInsertId();

            // Generate QR code (non-fatal — animal is saved even if QR fails)
            try {
                $qr_path = generateAnimalQRCode($animal_id, $animal_tag, $name);
                if ($qr_path) {
                    // Use a fresh query with rowCount check to confirm DB update
                    $update = $pdo->prepare("UPDATE animals SET qr_code_path = ? WHERE animal_id = ?");
                    $update->execute([$qr_path, (int)$animal_id]);
                    $message = "Animal added successfully! Tag: " . htmlspecialchars($animal_tag);
                } else {
                    $message = "Animal added (Tag: " . htmlspecialchars($animal_tag) . ") but QR generation failed. Run generate_all_qr.php to retry.";
                }
            } catch (Exception $e) {
                $message = "Animal added (Tag: " . htmlspecialchars($animal_tag) . ") — QR error: " . htmlspecialchars($e->getMessage());
            }
        } else {
            $error = "Failed to add animal.";
        }
    }
}

// Handle Edit Animal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $animal_id = $_POST['animal_id'];
    $name = trim($_POST['name']);
    $species = $_POST['species'];
    $breed = trim($_POST['breed'] ?? '');
    // If "Other" was selected, use the custom breed input
    if ($breed === 'Other' && !empty($_POST['breed_custom'])) {
        $breed = trim($_POST['breed_custom']);
    }
    $gender = $_POST['gender'];
    $birthdate = $_POST['birthdate'] ?: null;
    $color = trim($_POST['color']);
    $health_status = $_POST['health_status'];
    
    $stmt = $pdo->prepare("UPDATE animals SET name=?, species=?, breed=?, birthdate=?, gender=?, color=?, health_status=? WHERE animal_id=? AND owner_id=?");
    if ($stmt->execute([$name, $species, $breed, $birthdate, $gender, $color, $health_status, $animal_id, $owner_id])) {
        $message = "Animal updated successfully!";
    } else {
        $error = "Failed to update animal.";
    }
}

// Handle Delete Animal
if (isset($_GET['delete'])) {
    $animal_id = $_GET['delete'];
    
    // Check if animal has health records
    $check = $pdo->prepare("SELECT COUNT(*) FROM health_records WHERE animal_id=?");
    $check->execute([$animal_id]);
    if ($check->fetchColumn() > 0) {
        $error = "Cannot delete animal with health records. Delete records first.";
    } else {
        // Delete QR code file if exists
        $qr = $pdo->prepare("SELECT qr_code_path FROM animals WHERE animal_id=? AND owner_id=?");
        $qr->execute([$animal_id, $owner_id]);
        $qr_path = $qr->fetchColumn();
        
        if ($qr_path) {
            $qr_file = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR
                       . str_replace('/', DIRECTORY_SEPARATOR, $qr_path);
            if (file_exists($qr_file)) {
                unlink($qr_file);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM animals WHERE animal_id=? AND owner_id=?");
        if ($stmt->execute([$animal_id, $owner_id])) {
            $message = "Animal deleted successfully!";
        }
    }
}

// Regenerate QR code
if (isset($_GET['regenerate_qr'])) {
    $animal_id = $_GET['regenerate_qr'];
    
    // Get animal details
    $stmt = $pdo->prepare("SELECT * FROM animals WHERE animal_id=? AND owner_id=?");
    $stmt->execute([$animal_id, $owner_id]);
    $animal = $stmt->fetch();
    
    if ($animal) {
        // Delete old QR code file if it exists
        if ($animal['qr_code_path']) {
            $old_file = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR
                        . str_replace('/', DIRECTORY_SEPARATOR, $animal['qr_code_path']);
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }

        // Generate new QR code
        try {
            $qr_path = generateAnimalQRCode($animal['animal_id'], $animal['animal_tag'], $animal['name']);
            if ($qr_path) {
                $update = $pdo->prepare("UPDATE animals SET qr_code_path = ? WHERE animal_id = ?");
                $update->execute([$qr_path, $animal_id]);
                $message = "QR code generated successfully!";
            } else {
                // Build a helpful diagnostic message
                $diag = [];
                if (!extension_loaded('gd')) {
                    $diag[] = "GD extension is not enabled — open php.ini and uncomment <code>extension=gd</code>, then restart Apache.";
                } else {
                    $qr_dir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'qrcodes';
                    if (!is_dir($qr_dir)) {
                        $diag[] = "Folder <code>assets/qrcodes/</code> could not be created — check folder permissions.";
                    } elseif (!is_writable($qr_dir)) {
                        $diag[] = "Folder <code>assets/qrcodes/</code> exists but is not writable.";
                    } else {
                        $diag[] = "Unknown error during QR image generation. Check XAMPP error log.";
                    }
                }
                $error = "QR generation failed: " . implode(" ", $diag);
            }
        } catch (Exception $e) {
            $error = "QR generation error: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Get animal for editing
$edit_animal = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM animals WHERE animal_id=? AND owner_id=?");
    $stmt->execute([$_GET['edit'], $owner_id]);
    $edit_animal = $stmt->fetch();
}

// Get animal for viewing
$view_animal = null;
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM animals WHERE animal_id=? AND owner_id=?");
    $stmt->execute([$_GET['view'], $owner_id]);
    $view_animal = $stmt->fetch();
}

// Get all animals
$stmt = $pdo->prepare("SELECT * FROM animals WHERE owner_id=? ORDER BY name");
$stmt->execute([$owner_id]);
$animals = $stmt->fetchAll();
?>

<style>
/* Additional styles for tag and QR features */
.animal-tag {
    background: #f0f0f0;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    color: #666;
    font-family: monospace;
    display: inline-block;
    margin-left: 5px;
}

.tag-badge {
    background: #28a745;
    color: white;
    padding: 3px 10px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.5px;
    display: inline-block;
}

.qr-thumb {
    width: 30px;
    height: 30px;
    cursor: pointer;
    transition: transform 0.3s;
}

.qr-thumb:hover {
    transform: scale(1.1);
}

.btn-qr {
    background: #17a2b8;
    color: white;
}

.btn-qr:hover {
    background: #138496;
}

.tag-info {
    background: #e8f4ff;
    padding: 10px;
    border-radius: 5px;
    margin: 10px 0;
    font-size: 13px;
    border-left: 4px solid #17a2b8;
}

.qr-preview {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    z-index: 9999;
    text-align: center;
}

.qr-preview.show {
    display: block;
}

.qr-preview img {
    width: 200px;
    height: 200px;
    margin: 10px 0;
}

.qr-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 9998;
}

.qr-overlay.show {
    display: block;
}
</style>

<!-- Display Messages -->
<?php if ($message): ?>
    <div class="alert alert-success">✅ <?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">❌ <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($view_animal): ?>
    <!-- View Animal Details -->
    <div class="card">
        <div class="card-header">
            <h2>📋 <?php echo htmlspecialchars($view_animal['name']); ?></h2>
            <div>
                <a href="animals.php?edit=<?php echo $view_animal['animal_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="view_qr.php?id=<?php echo $view_animal['animal_id']; ?>" class="btn btn-qr btn-sm">📱 View QR</a>
                <a href="animals.php" class="btn btn-primary btn-sm">Back to List</a>
            </div>
        </div>
        
        <div class="tag-info">
            <strong>🔖 Animal Tag:</strong> 
            <span style="font-family: monospace; font-size: 16px; background: #333; color: white; padding: 3px 10px; border-radius: 5px;">
                <?php echo htmlspecialchars($view_animal['animal_tag']); ?>
            </span>
            <p style="margin-top: 5px;">This unique tag can be used to identify your animal. Scan the QR code for quick access.</p>
        </div>
        
        <table>
            <tr><th style="width: 150px;">Name:</th><td><?php echo htmlspecialchars($view_animal['name']); ?></td></tr>
            <tr><th>Species:</th><td><?php echo htmlspecialchars($view_animal['species']); ?></td></tr>
            <tr><th>Breed:</th><td><?php echo htmlspecialchars($view_animal['breed'] ?: 'Not specified'); ?></td></tr>
            <tr><th>Gender:</th><td><?php echo htmlspecialchars($view_animal['gender'] ?: 'Not specified'); ?></td></tr>
            <tr><th>Birthdate:</th><td>
                <?php 
                if ($view_animal['birthdate']) {
                    echo date('F j, Y', strtotime($view_animal['birthdate']));
                    $age = date_diff(date_create($view_animal['birthdate']), date_create('today'))->y;
                    echo " ({$age} years old)";
                } else {
                    echo "Not specified";
                }
                ?>
            </td></tr>
            <tr><th>Color:</th><td><?php echo htmlspecialchars($view_animal['color'] ?: 'Not specified'); ?></td></tr>
            <tr><th>Health Status:</th><td>
                <span class="badge <?php echo $view_animal['health_status'] == 'Healthy' ? 'badge-success' : 'badge-warning'; ?>">
                    <?php echo htmlspecialchars($view_animal['health_status']); ?>
                </span>
            </td></tr>
            <tr><th>Animal Tag:</th><td><code><?php echo $view_animal['animal_tag']; ?></code></td></tr>
            <tr><th>QR Code:</th><td>
                <?php if ($view_animal['qr_code_path']): ?>
                    <?php $qr_url_view = '/domestic-animal-system/' . $view_animal['qr_code_path']; ?>
                    <img src="<?php echo htmlspecialchars($qr_url_view); ?>" style="width: 100px; height: 100px; cursor: pointer;" onclick="showQR('<?php echo htmlspecialchars($qr_url_view); ?>', '<?php echo addslashes($view_animal['name']); ?>')">
                    <br>
                    <a href="view_qr.php?id=<?php echo $view_animal['animal_id']; ?>" class="btn btn-qr btn-sm" style="margin-top: 5px;">View Full Size</a>
                    <a href="animals.php?regenerate_qr=<?php echo $view_animal['animal_id']; ?>" class="btn btn-warning btn-sm" style="margin-top: 5px;">Regenerate QR</a>
                <?php else: ?>
                    <a href="animals.php?regenerate_qr=<?php echo $view_animal['animal_id']; ?>" class="btn btn-qr btn-sm">Generate QR Code</a>
                <?php endif; ?>
            </td></tr>
            <tr><th>Registered:</th><td><?php echo date('F j, Y', strtotime($view_animal['created_at'])); ?></td></tr>
        </table>
        
        <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid #f0f0f0;">
            <h3>Quick Actions</h3>
            <div style="display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap;">
                <a href="health.php?action=add&animal_id=<?php echo $view_animal['animal_id']; ?>" class="btn btn-primary">➕ Add Health Record</a>
                <a href="feeding.php?action=log&animal_id=<?php echo $view_animal['animal_id']; ?>" class="btn btn-primary">🍖 Log Feeding</a>
                <a href="view_qr.php?id=<?php echo $view_animal['animal_id']; ?>" class="btn btn-qr">📱 Print QR Code</a>
            </div>
        </div>
    </div>

<?php elseif ($edit_animal): ?>
    <!-- Edit Animal Form -->
    <div class="card">
        <div class="card-header">
            <h2>✏️ Edit <?php echo htmlspecialchars($edit_animal['name']); ?></h2>
            <a href="animals.php" class="btn btn-primary btn-sm">Cancel</a>
        </div>
        
        <form method="POST" id="edit_form">
            <input type="hidden" name="animal_id" value="<?php echo $edit_animal['animal_id']; ?>">
            
            <div class="form-group">
                <label>Name *</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($edit_animal['name']); ?>" required>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Species *</label>
                    <select name="species" id="edit_species"
                            onchange="updateBreeds('edit', '')" required>
                        <option value="Dog" <?php echo $edit_animal['species'] == 'Dog' ? 'selected' : ''; ?>>🐕 Dog</option>
                        <option value="Cat" <?php echo $edit_animal['species'] == 'Cat' ? 'selected' : ''; ?>>🐈 Cat</option>
                        <option value="Bird" <?php echo $edit_animal['species'] == 'Bird' ? 'selected' : ''; ?>>🐦 Bird</option>
                        <option value="Rabbit" <?php echo $edit_animal['species'] == 'Rabbit' ? 'selected' : ''; ?>>🐇 Rabbit</option>
                        <option value="Cow" <?php echo $edit_animal['species'] == 'Cow' ? 'selected' : ''; ?>>🐄 Cow</option>
                        <option value="Horse" <?php echo $edit_animal['species'] == 'Horse' ? 'selected' : ''; ?>>🐎 Horse</option>
                        <option value="Goat" <?php echo $edit_animal['species'] == 'Goat' ? 'selected' : ''; ?>>🐐 Goat</option>
                        <option value="Sheep" <?php echo $edit_animal['species'] == 'Sheep' ? 'selected' : ''; ?>>🐑 Sheep</option>
                        <option value="Pig" <?php echo $edit_animal['species'] == 'Pig' ? 'selected' : ''; ?>>🐖 Pig</option>
                        <option value="Other" <?php echo $edit_animal['species'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Breed</label>
                    <select name="breed" id="edit_breed" onchange="toggleCustomBreed('edit')">
                        <option value="">Loading...</option>
                    </select>
                    <input type="text" id="edit_breed_custom" name="breed_custom"
                           placeholder="Enter breed name"
                           style="display:none; margin-top:8px;">
                </div>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Select</option>
                        <option value="Male" <?php echo $edit_animal['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo $edit_animal['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Birthdate</label>
                    <input type="date" name="birthdate" value="<?php echo $edit_animal['birthdate']; ?>">
                </div>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" value="<?php echo htmlspecialchars($edit_animal['color']); ?>">
                </div>
                
                <div class="form-group">
                    <label>Health Status</label>
                    <select name="health_status">
                        <option value="Healthy" <?php echo $edit_animal['health_status'] == 'Healthy' ? 'selected' : ''; ?>>Healthy</option>
                        <option value="In Treatment" <?php echo $edit_animal['health_status'] == 'In Treatment' ? 'selected' : ''; ?>>In Treatment</option>
                        <option value="Recovering" <?php echo $edit_animal['health_status'] == 'Recovering' ? 'selected' : ''; ?>>Recovering</option>
                    </select>
                </div>
            </div>
            
            <div class="tag-info">
                <strong>🔖 Animal Tag:</strong> <?php echo $edit_animal['animal_tag']; ?> (cannot be changed)
            </div>
            
            <button type="submit" name="edit" class="btn btn-primary">Update Animal</button>
        </form>
    </div>

<?php elseif (isset($_GET['action']) && $_GET['action'] == 'add'): ?>
    <!-- Add Animal Form -->
    <div class="card">
        <div class="card-header">
            <h2>➕ Add New Animal</h2>
            <a href="animals.php" class="btn btn-primary btn-sm">Cancel</a>
        </div>
        
        <form method="POST" id="add_form">
            <div class="form-group">
                <label>Name *</label>
                <input type="text" name="name" placeholder="e.g., Max, Bella, Charlie" required>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Species *</label>
                    <select name="species" id="add_species" onchange="updateBreeds('add', '')" required>
                        <option value="">Select Species</option>
                        <option value="Dog">🐕 Dog</option>
                        <option value="Cat">🐈 Cat</option>
                        <option value="Bird">🐦 Bird</option>
                        <option value="Rabbit">🐇 Rabbit</option>
                        <option value="Cow">🐄 Cow</option>
                        <option value="Horse">🐎 Horse</option>
                        <option value="Goat">🐐 Goat</option>
                        <option value="Sheep">🐑 Sheep</option>
                        <option value="Pig">🐖 Pig</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Breed</label>
                    <select name="breed" id="add_breed" onchange="toggleCustomBreed('add')">
                        <option value="">Select Species first</option>
                    </select>
                    <input type="text" id="add_breed_custom" name="breed_custom"
                           placeholder="Enter breed name"
                           style="display:none; margin-top:8px;">
                </div>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Birthdate</label>
                    <input type="date" name="birthdate">
                </div>
            </div>
            
            <div class="row">
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" placeholder="e.g., Brown, White with spots">
                </div>
                
                <div class="form-group">
                    <label>Health Status</label>
                    <select name="health_status">
                        <option value="Healthy">Healthy</option>
                        <option value="In Treatment">In Treatment</option>
                        <option value="Recovering">Recovering</option>
                    </select>
                </div>
            </div>
            
            <div class="tag-info">
                <strong>ℹ️ Note:</strong> A unique animal tag and QR code will be automatically generated for this animal.
            </div>
            
            <button type="submit" name="add" class="btn btn-primary">Add Animal</button>
        </form>
    </div>

<?php else: ?>
    <!-- List All Animals -->
    <div class="card">
        <div class="card-header">
            <h2>🐕 My Animals</h2>
            <div>
                <a href="animals.php?action=add" class="btn btn-primary">➕ Add Animal</a>
                <?php if (!empty($animals)): ?>
                <a href="print_qr_sheet.php" class="btn btn-qr" target="_blank">🖨️ Print All QR</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($animals)): ?>
            <div class="empty-state">
                <p>You haven't added any animals yet.</p>
                <a href="animals.php?action=add" class="btn btn-primary">Add Your First Animal</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Tag</th>
                            <th>Name</th>
                            <th>Species</th>
                            <th>Breed</th>
                            <th>Health</th>
                            <th>QR</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($animals as $animal): ?>
                        <tr>
                            <td>
                                <span class="tag-badge" title="Unique Animal Tag">
                                    <?php echo htmlspecialchars($animal['animal_tag']); ?>
                                </span>
                            </td>
                            <td><strong><?php echo htmlspecialchars($animal['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($animal['species']); ?></td>
                            <td><?php echo htmlspecialchars($animal['breed'] ?: '-'); ?></td>
                            <td>
                                <span class="badge <?php echo $animal['health_status'] == 'Healthy' ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo htmlspecialchars($animal['health_status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($animal['qr_code_path']): ?>
                                    <?php $qr_url_list = '/domestic-animal-system/' . $animal['qr_code_path']; ?>
                                    <img src="<?php echo htmlspecialchars($qr_url_list); ?>" class="qr-thumb" onclick="showQR('<?php echo htmlspecialchars($qr_url_list); ?>', '<?php echo addslashes($animal['name']); ?>')">
                                <?php else: ?>
                                    <span class="badge badge-warning">No QR</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="animals.php?view=<?php echo $animal['animal_id']; ?>" class="btn btn-primary btn-sm">View</a>
                                <a href="animals.php?edit=<?php echo $animal['animal_id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                <?php if ($animal['qr_code_path']): ?>
                                    <a href="view_qr.php?id=<?php echo $animal['animal_id']; ?>" class="btn btn-qr btn-sm">📱 QR</a>
                                <?php endif; ?>
                                <a href="animals.php?delete=<?php echo $animal['animal_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete <?php echo $animal['name']; ?>? This will also delete its QR code.')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="margin-top: 20px; text-align: right;">
                <strong>Total Animals:</strong> <?php echo count($animals); ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- QR Preview Modal -->
<div class="qr-overlay" id="qrOverlay" onclick="hideQR()"></div>
<div class="qr-preview" id="qrPreview">
    <h3 id="qrAnimalName">Animal QR Code</h3>
    <img id="qrImage" src="" alt="QR Code">
    <p>Scan to view animal details</p>
    <button onclick="hideQR()" class="btn btn-primary btn-sm">Close</button>
</div>

<script>
function showQR(imagePath, animalName) {
    document.getElementById('qrImage').src = imagePath;
    document.getElementById('qrAnimalName').textContent = animalName + "'s QR Code";
    document.getElementById('qrPreview').classList.add('show');
    document.getElementById('qrOverlay').classList.add('show');
}

function hideQR() {
    document.getElementById('qrPreview').classList.remove('show');
    document.getElementById('qrOverlay').classList.remove('show');
}
</script>


<script>
const breedData = {
    Dog: [
        "Aspin (Mixed Breed)", "Labrador Retriever", "German Shepherd", "Golden Retriever",
        "Bulldog", "Poodle", "Beagle", "Rottweiler", "Dachshund", "Siberian Husky",
        "Doberman Pinscher", "Shih Tzu", "Chihuahua", "Pomeranian", "Maltese",
        "Chow Chow", "Dalmatian", "Border Collie", "Boxer", "Great Dane",
        "Cocker Spaniel", "Schnauzer", "Pug", "Basset Hound", "Bichon Frise", "Other"
    ],
    Cat: [
        "Puspin (Mixed Breed)", "Persian", "Siamese", "Maine Coon", "Ragdoll",
        "Bengal", "Sphynx", "British Shorthair", "Abyssinian", "Birman",
        "Scottish Fold", "Russian Blue", "Norwegian Forest", "Tonkinese",
        "American Shorthair", "Burmese", "Devon Rex", "Cornish Rex", "Other"
    ],
    Bird: [
        "Parakeet / Budgerigar", "Cockatiel", "Lovebird", "African Grey Parrot",
        "Macaw", "Cockatoo", "Canary", "Finch", "Conure", "Eclectus Parrot",
        "Dove", "Quaker Parrot", "Lorikeet", "Pionus Parrot", "Other"
    ],
    Rabbit: [
        "Mixed Breed", "Holland Lop", "Mini Lop", "Lionhead", "Flemish Giant",
        "Netherland Dwarf", "Rex", "Mini Rex", "Angora", "Dutch",
        "Californian", "New Zealand", "Harlequin", "Checkered Giant", "Other"
    ],
    Cow: [
        "Mixed Breed", "Holstein Friesian", "Jersey", "Angus", "Hereford",
        "Brahman", "Simmental", "Limousin", "Charolais", "Gyr",
        "Brown Swiss", "Shorthorn", "Dexter", "Highland", "Wagyu",
        "Sahiwal", "Murrah Buffalo", "Nili-Ravi Buffalo", "Other"
    ],
    Horse: [
        "Mixed Breed", "Arabian", "Thoroughbred", "Quarter Horse", "Appaloosa",
        "Paint Horse", "Morgan", "Tennessee Walking Horse", "Friesian",
        "Andalusian", "Clydesdale", "Shire", "Shetland Pony", "Mustang",
        "Lipizzaner", "Hanoverian", "Warmblood", "Standardbred", "Other"
    ],
    Goat: [
        "Mixed Breed", "Boer", "Nubian", "Alpine", "Saanen",
        "LaMancha", "Toggenburg", "Oberhasli", "Nigerian Dwarf", "Pygmy",
        "Angora", "Cashmere", "Kalahari Red", "Fainting Goat", "Kiko", "Other"
    ],
    Sheep: [
        "Mixed Breed", "Merino", "Suffolk", "Dorper", "Romney",
        "Corriedale", "Rambouillet", "Border Leicester", "Jacob", "Texel",
        "Hampshire", "Dorset", "Cheviot", "Southdown", "Other"
    ],
    Pig: [
        "Mixed Breed", "Large White", "Landrace", "Duroc", "Hampshire",
        "Berkshire", "Pietrain", "Chester White", "Spotted", "Poland China",
        "Tamworth", "Mangalitsa", "Meishan", "Vietnam Potbelly", "Other"
    ],
    Other: ["Other / Mixed", "Unknown"]
};

function updateBreeds(selectId, currentVal) {
    const speciesEl = document.getElementById(selectId + '_species');
    const breedEl   = document.getElementById(selectId + '_breed');
    const customEl  = document.getElementById(selectId + '_breed_custom');
    if (!speciesEl || !breedEl) return;

    const species = speciesEl.value;
    const breeds  = breedData[species] || ["Other"];

    breedEl.innerHTML = '<option value="">Select Breed</option>';
    breeds.forEach(b => {
        const opt = document.createElement('option');
        opt.value = b;
        opt.textContent = b;
        if (currentVal && b === currentVal) opt.selected = true;
        breedEl.appendChild(opt);
    });

    // Show/hide custom input
    toggleCustomBreed(selectId);
}

function toggleCustomBreed(selectId) {
    const breedEl  = document.getElementById(selectId + '_breed');
    const customEl = document.getElementById(selectId + '_breed_custom');
    if (!breedEl || !customEl) return;
    if (breedEl.value === 'Other') {
        customEl.style.display = 'block';
        customEl.required = true;
    } else {
        customEl.style.display = 'none';
        customEl.required = false;
        customEl.value = '';
    }
}

// Before form submit, copy custom breed value into breed select if "Other" chosen
function prepareBreedSubmit(formId, selectId) {
    const form    = document.getElementById(formId);
    const breedEl = document.getElementById(selectId + '_breed');
    const customEl= document.getElementById(selectId + '_breed_custom');
    if (!form) return;
    form.addEventListener('submit', function() {
        if (breedEl && customEl && breedEl.value === 'Other' && customEl.value.trim()) {
            breedEl.value = customEl.value.trim();
        }
    });
}
</script>
<script>
// Init breed dropdowns on page load
document.addEventListener('DOMContentLoaded', function() {
    // Add form
    var addSpecies = document.getElementById('add_species');
    if (addSpecies) {
        updateBreeds('add', '');
        prepareBreedSubmit('add_form', 'add');
    }
    // Edit form — pre-select current breed
    var editSpecies = document.getElementById('edit_species');
    if (editSpecies) {
        var currentBreed = <?php echo isset($edit_animal) ? json_encode($edit_animal['breed'] ?? '') : '""'; ?>;
        updateBreeds('edit', currentBreed);
        prepareBreedSubmit('edit_form', 'edit');
    }
});
</script>
<?php include 'includes/footer.php'; ?>