<?php
include 'db_connect.php';
$result = $conn->query("SELECT id, customer_name, start_date, end_date FROM rentals WHERE customer_name LIKE '%SAMPLE%' LIMIT 1");
if ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . "\n";
    echo "Customer: " . $row['customer_name'] . "\n";
    echo "Start Date (raw): " . $row['start_date'] . "\n";
    echo "End Date (raw): " . $row['end_date'] . "\n";
    echo "End Date (strlen): " . strlen($row['end_date']) . "\n";
}
?>


