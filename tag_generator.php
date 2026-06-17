<?php
/**
 * Generates a unique animal tag in the format: ANM-XXXXXX (6 alphanumeric chars)
 */
function generateAnimalTag($pdo) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    do {
        $tag = 'ANM-';
        for ($i = 0; $i < 6; $i++) {
            $tag .= $characters[random_int(0, strlen($characters) - 1)];
        }
        // Check uniqueness
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM animals WHERE animal_tag = ?");
        $stmt->execute([$tag]);
        $exists = $stmt->fetchColumn();
    } while ($exists > 0);

    return $tag;
}
?>
