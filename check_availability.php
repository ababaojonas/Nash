<?php
include 'db_connect.php';

$bike_id = $_GET['bike_id'] ?? 0;
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

// Check if any active or reserved rental overlaps with these dates
$sql = "SELECT id FROM rentals 
        WHERE bike_id = ? 
        AND status IN ('active', 'reserved')
        AND (
            (start_date <= ? AND end_date >= ?) OR 
            (start_date <= ? AND end_date >= ?) OR
            (? <= start_date AND ? >= end_date)
        )";

$stmt = $conn->prepare($sql);
$stmt->bind_param("issssss", $bike_id, $start, $start, $end, $end, $start, $end);
$stmt->execute();
$result = $stmt->get_result();

header('Content-Type: application/json');
echo json_encode(['available' => ($result->num_rows === 0)]);
?>






