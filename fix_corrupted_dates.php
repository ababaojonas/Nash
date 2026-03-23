<?php
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

// Find all records with corrupted end_date
$result = $conn->query("SELECT id, customer_name, start_date, end_date FROM rentals WHERE end_date IS NOT NULL AND (end_date = '' OR end_date LIKE '%-0001%' OR end_date LIKE '%\\\\u0000%' OR CHAR_LENGTH(end_date) < 10)");

if ($result && $result->num_rows > 0) {
    $fixed = 0;
    while ($row = $result->fetch_assoc()) {
        // If start_date is valid, use it as base for end_date
        if (strtotime($row['start_date'])) {
            try {
                $startDate = new DateTime($row['start_date']);
                $endDate = clone $startDate;
                $endDate->modify('+1 day'); // Add 1 day for minimum rental
                
                $updateSql = "UPDATE rentals SET end_date = ? WHERE id = ?";
                $updateStmt = $conn->prepare($updateSql);
                $newEndDate = $endDate->format('Y-m-d H:i:s');
                $updateStmt->bind_param("si", $newEndDate, $row['id']);
                
                if ($updateStmt->execute()) {
                    $fixed++;
                }
            } catch (Exception $e) {
                // Skip this record if date parsing fails
            }
        }
    }
    
    if ($fixed > 0) {
        echo "<div style='padding: 20px; background: #090; color: #fff; font-family: Arial;'>";
        echo "<h3>✓ Fixed $fixed corrupted record(s)</h3>";
        echo "<p>Database has been cleaned. Redirecting in 3 seconds...</p>";
        echo "</div>";
        echo "<script>setTimeout(() => window.location.href = 'today_arrivals.php', 3000);</script>";
    } else {
        echo "<div style='padding: 20px; background: #039; color: #fff; font-family: Arial;'>";
        echo "<h3>ℹ No corrupted records found</h3>";
        echo "<p>Database is clean. Redirecting in 3 seconds...</p>";
        echo "</div>";
        echo "<script>setTimeout(() => window.location.href = 'today_arrivals.php', 3000);</script>";
    }
} else {
    echo "<div style='padding: 20px; background: #039; color: #fff; font-family: Arial;'>";
    echo "<h3>ℹ No corrupted records found</h3>";
    echo "<p>Database is clean. Redirecting in 3 seconds...</p>";
    echo "</div>";
    echo "<script>setTimeout(() => window.location.href = 'today_arrivals.php', 3000);</script>";
}

$conn->close();
?>


