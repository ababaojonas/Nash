<?php
include 'db_connect.php';
header('Content-Type: application/json');

// Pulls unique customers from your database
$query = "SELECT customer_name, contact_number, license_no, address 
          FROM rentals 
          GROUP BY customer_name, license_no 
          ORDER BY customer_name ASC";

$result = $conn->query($query);
$contacts = [];

if ($result) {
    while($row = $result->fetch_assoc()) {
        $contacts[] = $row;
    }
}
echo json_encode($contacts);
?>






