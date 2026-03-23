<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized");
}

$folder = __DIR__ . '/backups';
if (!is_dir($folder)) mkdir($folder, 0777, true);

// 1. Generate the SQL string (same as before)
$sql = "-- RK Rental Backup\n"; 
// ... (include your existing loop that generates the $sql content) ...

// 2. Define File Names
$sql_filename = "data.sql";
$zip_filename = "RK_Secure_Backup_" . date("Y-m-d_His") . ".zip";
$zip_filepath = $folder . '/' . $zip_filename;
$zip_password = "YourSecretPassword123"; // THIS IS THE PASSWORD TO OPEN THE FILE IN WINDOWS

// 3. Create Password Protected ZIP
$zip = new ZipArchive();
if ($zip->open($zip_filepath, ZipArchive::CREATE) === TRUE) {
    $zip->addFromString($sql_filename, $sql); // Add the SQL content
    $zip->setEncryptionName($sql_filename, ZipArchive::EM_AES_256, $zip_password); // Set Password
    $zip->close();
    
    header("Location: profile_settings.php?backup=success&file=" . $zip_filename);
} else {
    header("Location: profile_settings.php?backup=error");
}
exit();






