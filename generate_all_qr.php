<?php
/**
 * generate_all_qr.php
 * Drop in project root → open in browser → DELETE after use.
 * http://localhost/domestic-animal-system/generate_all_qr.php
 */
require_once 'includes/config.php';
require_once 'includes/phpqrcode.php';

// ── UPDATE THIS URL every time ngrok restarts ─────────────────────
define('QR_BASE_URL', '  https://trieciously-ecotypic-sherice.ngrok-free.dev');
// ─────────────────────────────────────────────────────────────────

echo "<style>
body{font-family:'Segoe UI',sans-serif;background:#f0f2f5;padding:30px;}
.card{background:white;border-radius:12px;padding:25px;margin-bottom:20px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
h1{color:#333;} h2{color:#555;font-size:1.1em;}
.ok{color:#28a745;font-weight:bold;} .fail{color:#dc3545;font-weight:bold;}
.warn{color:#856404;font-weight:bold;} .info{color:#0d6efd;}
table{width:100%;border-collapse:collapse;font-size:14px;}
th{background:#f8f9fa;padding:10px;text-align:left;border-bottom:2px solid #dee2e6;}
td{padding:10px;border-bottom:1px solid #f0f0f0;vertical-align:middle;}
img{border:2px solid #28a745;border-radius:4px;}
</style>";

echo "<div class='card'>
<h1>🔧 Regenerate All QR Codes</h1>
<p class='info'>🌐 QR codes will use: <strong>" . QR_BASE_URL . "</strong></p>
<p class='info'>📱 Anyone can scan these QR codes from anywhere!</p>
</div>";

// Setup QR directory — forward slashes required for GD on Windows
$project_root = str_replace('\\', '/', __DIR__);
$qr_dir       = $project_root . '/assets/qrcodes/';

if (!is_dir($qr_dir)) mkdir($qr_dir, 0755, true);

if (!is_writable($qr_dir)) {
    echo "<div class='card'><p class='fail'>❌ Directory not writable: $qr_dir<br>Give write permission to this folder and try again.</p></div>";
    exit;
}

// Fetch all animals
$animals = $pdo->query("SELECT * FROM animals ORDER BY animal_id")->fetchAll();

if (empty($animals)) {
    echo "<div class='card'><p class='warn'>No animals found in database.</p></div>";
    exit;
}

echo "<div class='card'><h2>Processing " . count($animals) . " animals...</h2>
<table>
<thead><tr><th>ID</th><th>Name</th><th>Tag</th><th>QR URL</th><th>File</th><th>DB</th><th>Preview</th></tr></thead>
<tbody>";

foreach ($animals as $animal) {
    $id       = $animal['animal_id'];
    $tag      = $animal['animal_tag'];
    $name     = $animal['name'];
    $safe_tag = preg_replace('/[^A-Za-z0-9\-]/', '', $tag);
    $filename = 'animal_' . (int)$id . '_' . $safe_tag . '.png';
    $fullpath = $qr_dir . $filename;           // forward slashes — required for GD
    $relpath  = 'assets/qrcodes/' . $filename;
    $web_url  = '/domestic-animal-system/' . $relpath;

    $qr_url = QR_BASE_URL
              . '/domestic-animal-system/pages/public/animal.php?tag='
              . urlencode($tag);

    // Delete old file first
    if (file_exists($fullpath)) unlink($fullpath);

    // Generate — catch ALL PHP errors as exceptions
    $php_errors = [];
    set_error_handler(function($no, $str) use (&$php_errors) {
        $php_errors[] = $str;
        return true;
    });
    $thrown = null;
    try {
        QRcode::png($qr_url, $fullpath, QR_ECLEVEL_M, 3, 4);
    } catch (Throwable $e) {
        $thrown = $e->getMessage();
    }
    restore_error_handler();

    $file_ok = file_exists($fullpath) && filesize($fullpath) > 0;
    $db_ok   = false;

    if ($file_ok) {
        $stmt  = $pdo->prepare("UPDATE animals SET qr_code_path = ? WHERE animal_id = ?");
        $db_ok = $stmt->execute([$relpath, (int)$id]);
    }

    $file_status = $file_ok
        ? "<span class='ok'>✅ Created</span>"
        : "<span class='fail'>❌ " . htmlspecialchars($thrown ?: implode('; ', $php_errors) ?: 'Failed') . "</span>";

    $db_status = $db_ok
        ? "<span class='ok'>✅ Saved</span>"
        : "<span class='fail'>❌ Not saved</span>";

    echo "<tr>
        <td>$id</td>
        <td><strong>" . htmlspecialchars($name) . "</strong></td>
        <td><code>" . htmlspecialchars($tag) . "</code></td>
        <td><small><code>" . htmlspecialchars($qr_url) . "</code></small></td>
        <td>$file_status</td>
        <td>$db_status</td>
        <td>" . ($file_ok ? "<img src='$web_url' width='70' height='70' onerror=\"this.style.border='3px solid red';\">" : "-") . "</td>
    </tr>";
}

echo "</tbody></table></div>";

// DB verification
echo "<div class='card'><h2>✅ Database Verification</h2>
<table><thead><tr><th>ID</th><th>Name</th><th>Tag</th><th>qr_code_path</th></tr></thead><tbody>";
foreach ($pdo->query("SELECT animal_id, name, animal_tag, qr_code_path FROM animals ORDER BY animal_id")->fetchAll() as $r) {
    $status = $r['qr_code_path']
        ? "<span class='ok'>✅ " . htmlspecialchars($r['qr_code_path']) . "</span>"
        : "<span class='fail'>❌ NULL</span>";
    echo "<tr>
        <td>{$r['animal_id']}</td>
        <td>" . htmlspecialchars($r['name']) . "</td>
        <td><code>" . htmlspecialchars($r['animal_tag']) . "</code></td>
        <td>$status</td>
    </tr>";
}
echo "</tbody></table></div>";

echo "<div class='card' style='background:#fff3cd;'>
<p class='warn'>⚠️ <strong>Remember:</strong> ngrok free plan gives a new URL every restart.<br>
When that happens — update <code>QR_BASE_URL</code> at the top of this file and run it again.<br><br>
🗑️ <strong>Delete this file</strong> from your server after use.</p>
</div>";
?>