<?php
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

$bike_id = isset($_GET['bike_id']) ? (int)$_GET['bike_id'] : 0;
$exclude_id = isset($_GET['exclude_id']) ? (int)$_GET['exclude_id'] : 0;

$response = [
    'raw'    => [], 
    'starts' => [], 
    'ends'   => [], 
    'full'   => []  
];

if ($bike_id > 0) {
    // We ignore the $exclude_id so the current reservation doesn't block itself
    $sql = "SELECT start_date, end_date FROM rentals 
            WHERE bike_id = ? 
            AND status IN ('active', 'reserved') 
            AND id != ? 
            ORDER BY start_date ASC";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $bike_id, $exclude_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $from = $row['start_date'];
        $to = $row['end_date'];

        $response['raw'][] = [
            'start' => date('Y-m-d H:i:s', strtotime($from)),
            'end'   => date('Y-m-d H:i:s', strtotime($to))
        ];

        // Format for calendar dots
        $startDate = date('Y-m-d', strtotime($from));
        $endDate = date('Y-m-d', strtotime($to));
        $response['starts'][] = $startDate;
        $response['ends'][] = $endDate;

        // Logic for days in between
        $current = strtotime($startDate . ' +1 day');
        $last = strtotime($endDate . ' -1 day');
        while ($current <= $last) {
            $response['full'][] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);

