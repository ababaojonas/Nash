<?php
/**
 * stats_queries.php
 * Comprehensive statistics for RK Rental System
 * Includes error handling to prevent "num_rows on string" errors.
 */

if (!isset($conn)) {
    include 'db_connect.php';
}

// 1. COUNT RESERVATIONS (For the Arrivals badge)
$res_query = $conn->query("SELECT id FROM rentals WHERE status = 'reserved'");
if ($res_query instanceof mysqli_result) {
    $count_reserved = $res_query->num_rows;
} else {
    $count_reserved = 0; // Default to 0 if query fails
}

// 2. COUNT ACTIVE RENTALS (Currently out in the field)
$active_query = $conn->query("SELECT id FROM rentals WHERE status = 'active'");
if ($active_query instanceof mysqli_result) {
    $count_active = $active_query->num_rows;
} else {
    $count_active = 0;
}

// 3. COUNT AVAILABLE BIKES (Units ready for rent)
$available_query = $conn->query("SELECT id FROM bikes WHERE status = 'available'");
if ($available_query instanceof mysqli_result) {
    $count_available = $available_query->num_rows;
} else {
    $count_available = 0;
}

// 4. COUNT OVERDUE RENTALS (Based on end_date)
$now_ts = date('Y-m-d H:i:s');
$overdue_query = $conn->query("SELECT id FROM rentals WHERE status = 'active' AND end_date < '$now_ts'");
if ($overdue_query instanceof mysqli_result) {
    $count_overdue = $overdue_query->num_rows;
} else {
    $count_overdue = 0;
}

// 5. TOTAL FLEET COUNT
$fleet_query = $conn->query("SELECT id FROM bikes");
if ($fleet_query instanceof mysqli_result) {
    $count_total_bikes = $fleet_query->num_rows;
} else {
    $count_total_bikes = 0;
}
?>






