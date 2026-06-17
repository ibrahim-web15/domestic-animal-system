<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Require admin access
requireAdmin();

// Get parameters
$report_type = $_GET['type'] ?? 'summary';
$date_from = $_GET['from'] ?? date('Y-m-01');
$date_to = $_GET['to'] ?? date('Y-m-d');

// Set filename
$filename = "report_{$report_type}_{$date_from}_to_{$date_to}.csv";

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Generate report based on type
switch ($report_type) {
    case 'summary':
        generateSummaryReport($pdo, $output, $date_from, $date_to);
        break;
    case 'animals':
        generateAnimalsReport($pdo, $output, $date_from, $date_to);
        break;
    case 'owners':
        generateOwnersReport($pdo, $output, $date_from, $date_to);
        break;
    case 'activity':
        generateActivityReport($pdo, $output, $date_from, $date_to);
        break;
    case 'health':
        generateHealthReport($pdo, $output, $date_from, $date_to);
        break;
    default:
        generateSummaryReport($pdo, $output, $date_from, $date_to);
}

fclose($output);
exit();

/**
 * Generate Summary Report
 */
function generateSummaryReport($pdo, $output, $date_from, $date_to) {
    // Report headers
    fputcsv($output, ['DOMESTIC ANIMAL SYSTEM - SUMMARY REPORT']);
    fputcsv($output, ["Period: $date_from to $date_to"]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Overall Statistics
    fputcsv($output, ['OVERALL STATISTICS']);
    fputcsv($output, ['Metric', 'Value']);
    
    // Total owners
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pet_owners");
    $total_owners = $stmt->fetch()['total'];
    fputcsv($output, ['Total Pet Owners', $total_owners]);
    
    // Total animals
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM animals");
    $total_animals = $stmt->fetch()['total'];
    fputcsv($output, ['Total Animals', $total_animals]);
    
    // Total admins
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM admins");
    $total_admins = $stmt->fetch()['total'];
    fputcsv($output, ['Total Administrators', $total_admins]);
    
    fputcsv($output, []); // Empty line
    
    // New Registrations
    fputcsv($output, ['NEW REGISTRATIONS (Selected Period)']);
    fputcsv($output, ['Type', 'Count']);
    
    // New owners
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pet_owners WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $new_owners = $stmt->fetch()['total'];
    fputcsv($output, ['New Pet Owners', $new_owners]);
    
    // New animals
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM animals WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $new_animals = $stmt->fetch()['total'];
    fputcsv($output, ['New Animals', $new_animals]);
    
    fputcsv($output, []); // Empty line
    
    // Animals by Species
    fputcsv($output, ['ANIMALS BY SPECIES']);
    fputcsv($output, ['Species', 'Count']);
    
    $stmt = $pdo->query("SELECT species, COUNT(*) as count FROM animals GROUP BY species ORDER BY count DESC");
    $species_data = $stmt->fetchAll();
    
    foreach ($species_data as $row) {
        fputcsv($output, [$row['species'] ?: 'Unknown', $row['count']]);
    }
    
    fputcsv($output, []); // Empty line
    
    // Health Status
    fputcsv($output, ['HEALTH STATUS']);
    fputcsv($output, ['Status', 'Count']);
    
    $stmt = $pdo->query("SELECT health_status, COUNT(*) as count FROM animals GROUP BY health_status");
    $health_data = $stmt->fetchAll();
    
    foreach ($health_data as $row) {
        fputcsv($output, [$row['health_status'] ?: 'Unknown', $row['count']]);
    }
    
    fputcsv($output, []); // Empty line
    
    // Top Owners
    fputcsv($output, ['TOP 5 PET OWNERS (BY ANIMAL COUNT)']);
    fputcsv($output, ['Owner Name', 'Username', 'Email', 'Animal Count']);
    
    $stmt = $pdo->query("
        SELECT o.full_name, o.username, o.email, COUNT(a.animal_id) as animal_count 
        FROM pet_owners o
        LEFT JOIN animals a ON o.owner_id = a.owner_id
        GROUP BY o.owner_id
        ORDER BY animal_count DESC
        LIMIT 5
    ");
    $top_owners = $stmt->fetchAll();
    
    foreach ($top_owners as $row) {
        fputcsv($output, [$row['full_name'], $row['username'], $row['email'], $row['animal_count']]);
    }
}

/**
 * Generate Animals Report
 */
function generateAnimalsReport($pdo, $output, $date_from, $date_to) {
    // Report headers
    fputcsv($output, ['DOMESTIC ANIMAL SYSTEM - ANIMALS REPORT']);
    fputcsv($output, ["Period: $date_from to $date_to"]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Headers
    fputcsv($output, [
        'ID',
        'Name',
        'Species',
        'Breed',
        'Gender',
        'Birthdate',
        'Health Status',
        'Registration Date',
        'Owner Name',
        'Owner Email'
    ]);
    
    // Get animals data
    $stmt = $pdo->prepare("
        SELECT 
            a.animal_id,
            a.name,
            a.species,
            a.breed,
            a.gender,
            a.birthdate,
            a.health_status,
            a.created_at as registration_date,
            o.full_name as owner_name,
            o.email as owner_email
        FROM animals a
        JOIN pet_owners o ON a.owner_id = o.owner_id
        WHERE DATE(a.created_at) BETWEEN ? AND ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $animals = $stmt->fetchAll();
    
    foreach ($animals as $animal) {
        fputcsv($output, [
            $animal['animal_id'],
            $animal['name'],
            $animal['species'],
            $animal['breed'],
            $animal['gender'],
            $animal['birthdate'],
            $animal['health_status'],
            $animal['registration_date'],
            $animal['owner_name'],
            $animal['owner_email']
        ]);
    }
}

/**
 * Generate Owners Report
 */
function generateOwnersReport($pdo, $output, $date_from, $date_to) {
    // Report headers
    fputcsv($output, ['DOMESTIC ANIMAL SYSTEM - PET OWNERS REPORT']);
    fputcsv($output, ["Period: $date_from to $date_to"]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Headers
    fputcsv($output, [
        'ID',
        'Username',
        'Full Name',
        'Email',
        'Phone',
        'Status',
        'Animal Count',
        'Registration Date'
    ]);
    
    // Get owners data
    $stmt = $pdo->prepare("
        SELECT 
            o.owner_id,
            o.username,
            o.full_name,
            o.email,
            o.phone,
            o.is_active,
            o.created_at,
            COUNT(a.animal_id) as animal_count
        FROM pet_owners o
        LEFT JOIN animals a ON o.owner_id = a.owner_id
        WHERE DATE(o.created_at) BETWEEN ? AND ?
        GROUP BY o.owner_id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $owners = $stmt->fetchAll();
    
    foreach ($owners as $owner) {
        fputcsv($output, [
            $owner['owner_id'],
            $owner['username'],
            $owner['full_name'],
            $owner['email'],
            $owner['phone'],
            $owner['is_active'] ? 'Active' : 'Inactive',
            $owner['animal_count'],
            $owner['created_at']
        ]);
    }
}

/**
 * Generate Activity Report
 */
function generateActivityReport($pdo, $output, $date_from, $date_to) {
    // Report headers
    fputcsv($output, ['DOMESTIC ANIMAL SYSTEM - ACTIVITY REPORT']);
    fputcsv($output, ["Period: $date_from to $date_to"]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Summary
    fputcsv($output, ['ACTIVITY SUMMARY']);
    
    // Total activities
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM admin_logs WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$date_from, $date_to]);
    $total_activities = $stmt->fetch()['total'];
    fputcsv($output, ['Total Activities', $total_activities]);
    
    fputcsv($output, []); // Empty line
    fputcsv($output, ['DETAILED ACTIVITY LOG']);
    fputcsv($output, ['Date/Time', 'Admin', 'Action', 'Details', 'IP Address']);
    
    // Detailed logs
    $stmt = $pdo->prepare("
        SELECT 
            l.created_at,
            a.username,
            l.action,
            l.details,
            l.ip_address
        FROM admin_logs l
        JOIN admins a ON l.admin_id = a.admin_id
        WHERE DATE(l.created_at) BETWEEN ? AND ?
        ORDER BY l.created_at DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $logs = $stmt->fetchAll();
    
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['created_at'],
            $log['username'],
            $log['action'],
            $log['details'],
            $log['ip_address']
        ]);
    }
}

/**
 * Generate Health Records Report
 */
function generateHealthReport($pdo, $output, $date_from, $date_to) {
    // Report headers
    fputcsv($output, ['DOMESTIC ANIMAL SYSTEM - HEALTH RECORDS REPORT']);
    fputcsv($output, ["Period: $date_from to $date_to"]);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Headers
    fputcsv($output, [
        'Date',
        'Animal',
        'Owner',
        'Record Type',
        'Description',
        'Veterinarian',
        'Next Due Date'
    ]);
    
    // Detailed records
    $stmt = $pdo->prepare("
        SELECT 
            h.record_date,
            a.name as animal_name,
            o.full_name as owner_name,
            h.record_type,
            h.description,
            h.vet_name,
            h.next_due_date
        FROM health_records h
        JOIN animals a ON h.animal_id = a.animal_id
        JOIN pet_owners o ON a.owner_id = o.owner_id
        WHERE DATE(h.record_date) BETWEEN ? AND ?
        ORDER BY h.record_date DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $records = $stmt->fetchAll();
    
    foreach ($records as $record) {
        fputcsv($output, [
            $record['record_date'],
            $record['animal_name'],
            $record['owner_name'],
            $record['record_type'],
            $record['description'],
            $record['vet_name'],
            $record['next_due_date']
        ]);
    }
}
?>