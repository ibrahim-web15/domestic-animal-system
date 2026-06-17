<?php
/**
 * qr_debug.php - Drop in project root
 * http://localhost/domestic-animal-system/qr_debug.php
 */
require_once 'includes/config.php';

echo "<style>
body{font-family:monospace;background:#1e1e1e;color:#d4d4d4;padding:30px;}
h2{color:#4ec9b0;border-bottom:1px solid #333;padding-bottom:8px;}
.ok{color:#6a9955;font-weight:bold;} .fail{color:#f44747;font-weight:bold;}
pre{background:#252526;padding:15px;border-radius:6px;overflow-x:auto;}
img{border:3px solid #4ec9b0;display:block;margin:10px 0;}
</style><h1>🔍 QR Display Debug</h1>";

// Get all animals with QR paths from DB
$rows = $pdo->query("SELECT animal_id, name, animal_tag, qr_code_path FROM animals")->fetchAll();

echo "<h2>1. Database QR Paths</h2><pre>";
foreach ($rows as $r) {
    echo "ID:{$r['animal_id']} | {$r['name']} | tag:{$r['animal_tag']} | qr_path: " . ($r['qr_code_path'] ?: 'NULL') . "\n";
}
echo "</pre>";

echo "<h2>2. Physical File Check</h2><pre>";
foreach ($rows as $r) {
    if (!$r['qr_code_path']) {
        echo "ID:{$r['animal_id']} {$r['name']}: no path in DB\n";
        continue;
    }
    // Try multiple path resolutions
    $paths = [
        'forward-slash abs' => str_replace('\\', '/', __DIR__) . '/' . $r['qr_code_path'],
        'backslash abs'     => __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $r['qr_code_path']),
    ];
    foreach ($paths as $label => $p) {
        $exists = file_exists($p);
        echo "[$label]\n  path  : $p\n  exists: " . ($exists ? "YES (".filesize($p)." bytes)" : "NO") . "\n";
    }
    echo "\n";
}
echo "</pre>";

echo "<h2>3. URL Test — try loading image directly</h2>";
$base_urls = [
    '/domestic-animal-system/',
    '/',
];
foreach ($rows as $r) {
    if (!$r['qr_code_path']) continue;
    echo "<p><strong>{$r['name']} (ID:{$r['animal_id']})</strong></p>";
    foreach ($base_urls as $base) {
        $url = $base . $r['qr_code_path'];
        echo "<p>Trying src: <code>$url</code></p>";
        echo "<img src='$url' style='width:120px;height:120px;' onerror=\"this.style.border='3px solid red';this.alt='BROKEN: $url';\">";
    }
    echo "<hr style='border-color:#333;margin:15px 0;'>";
}

echo "<h2>4. Server Info</h2><pre>";
echo "DOCUMENT_ROOT : " . ($_SERVER['DOCUMENT_ROOT'] ?? 'not set') . "\n";
echo "__DIR__       : " . __DIR__ . "\n";
echo "REQUEST_URI   : " . ($_SERVER['REQUEST_URI'] ?? 'not set') . "\n";
echo "HTTP_HOST     : " . ($_SERVER['HTTP_HOST'] ?? 'not set') . "\n";
echo "</pre>";
?>