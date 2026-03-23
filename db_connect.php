<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default XAMPP pass is empty
$dbname = "rk_rental"; // Ensure this matches your database name exactly

$conn = new mysqli($host, $user, $pass, $dbname);

// Check if connection actually worked
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set charset to avoid weird character issues
$conn->set_charset("utf8mb4");

function ensureSchema(mysqli $conn): void {
    // Add maintenance_notes if missing
    $col = $conn->query("SHOW COLUMNS FROM bikes LIKE 'maintenance_notes'");
    if ($col && $col->num_rows === 0) {
        $conn->query("ALTER TABLE bikes ADD COLUMN maintenance_notes VARCHAR(255) NULL");
    }

    // Ensure bikes.category supports current UI options (adds Scooter)
    $col = $conn->query("SHOW COLUMNS FROM bikes LIKE 'category'");
    if ($col && ($row = $col->fetch_assoc())) {
        $type = $row['Type'] ?? '';
        if (stripos($type, "'Scooter'") === false) {
            $conn->query("ALTER TABLE bikes MODIFY category ENUM('Sportbike','Scooter','Adventure','Cruiser','Touring','Naked') DEFAULT 'Sportbike'");
        }
    }

    // Ensure rentals.status supports cancelled
    $col = $conn->query("SHOW COLUMNS FROM rentals LIKE 'status'");
    if ($col && ($row = $col->fetch_assoc())) {
        $type = $row['Type'] ?? '';
        if (stripos($type, "'cancelled'") === false) {
            $conn->query("ALTER TABLE rentals MODIFY status ENUM('active','returned','reserved','cancelled') DEFAULT 'active'");
        }
    }

    // Normalize any invalid bike statuses to available
    $conn->query("UPDATE bikes SET status='available' WHERE status IS NULL OR status NOT IN ('available','rented','maintenance')");

    // Normalize any invalid rental statuses to cancelled to avoid blocking availability
    $conn->query("UPDATE rentals SET status='cancelled' WHERE status IS NULL OR status = ''");
}

ensureSchema($conn);
?>






