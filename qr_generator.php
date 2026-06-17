<?php
require_once __DIR__ . '/phpqrcode.php';

// ── Public URL for QR codes ──────────────────────────────────────────────────
// Update this when your ngrok URL changes
define('QR_BASE_URL', '  https://trieciously-ecotypic-sherice.ngrok-free.dev');

/**
 * Generates a QR code PNG for an animal and saves it to disk.
 * Returns the relative path on success, or FALSE on failure.
 */
function generateAnimalQRCode($animal_id, $animal_tag, $animal_name) {

    if (!extension_loaded('gd')) {
        error_log("QR Generator: GD extension is not loaded.");
        return false;
    }

    // Build directory — forward slashes for Windows GD compatibility
    $project_root = str_replace('\\', '/', dirname(__DIR__));
    $qr_dir       = $project_root . '/assets/qrcodes/';

    if (!is_dir($qr_dir)) mkdir($qr_dir, 0755, true);
    if (!is_writable($qr_dir)) {
        error_log("QR Generator: Directory not writable: $qr_dir");
        return false;
    }

    // Build file paths
    $safe_tag      = preg_replace('/[^A-Za-z0-9\-]/', '', $animal_tag);
    $filename      = 'animal_' . (int)$animal_id . '_' . $safe_tag . '.png';
    $full_path     = $qr_dir . $filename;
    $relative_path = 'assets/qrcodes/' . $filename;

    // Build QR URL using public ngrok URL
    $qr_url = QR_BASE_URL
              . '/domestic-animal-system/pages/public/animal.php?tag='
              . urlencode($animal_tag);

    // Catch PHP errors as exceptions
    $php_errors = [];
    set_error_handler(function($no, $str) use (&$php_errors) {
        $php_errors[] = $str;
        return true;
    });

    try {
        QRcode::png($qr_url, $full_path, QR_ECLEVEL_M, 3, 4);
    } catch (Throwable $e) {
        restore_error_handler();
        error_log("QR Generator Error: " . $e->getMessage());
        return false;
    }

    restore_error_handler();

    if (!file_exists($full_path) || filesize($full_path) === 0) {
        error_log("QR Generator: File not created: $full_path");
        return false;
    }

    return $relative_path;
}
?>