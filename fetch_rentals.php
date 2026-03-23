<?php
include 'db_connect.php';

if (ob_get_length()) ob_clean();
header('Content-Type: application/json');

// Using 'rental_rate' to match your SQL schema
$sql = "SELECT r.*, b.brand, b.model_name, IFNULL(b.rental_rate, 0) as rental_rate 
        FROM rentals r 
        LEFT JOIN bikes b ON r.bike_id = b.id
        WHERE r.status IN ('active', 'reserved')";

$result = $conn->query($sql);
$events = [];

if ($result) {
    while($row = $result->fetch_assoc()) {
        $status = trim(strtolower($row['status']));
        $isReserved = ($status == 'reserved');
        $color = $isReserved ? '#ffc107' : '#d9534f';
        $textColor = $isReserved ? '#000000' : '#ffffff';

        $days = 1;
        $original_end = $row['end_date'];
        $calendar_end = $row['end_date']; 

        if (!empty($row['start_date']) && !empty($row['end_date'])) {
            $start_dt = new DateTime($row['start_date']);
            $end_dt = new DateTime($row['end_date']);
            $interval = $start_dt->diff($end_dt);
            $days = $interval->days;
            if($days <= 0) $days = 1;

            // UI FIX: FullCalendar 'end' is exclusive
            $end_dt->modify('+1 day');
            $calendar_end = $end_dt->format('Y-m-d');
        }

        $total_calc = $days * floatval($row['rental_rate']);
        $paid = floatval($row['paid_amount'] ?? 0);

        $events[] = [
            'title' => ($row['brand'] ?? 'Unknown') . " " . ($row['model_name'] ?? 'Bike'),
            'start' => $row['start_date'],
            'end'   => $calendar_end,
            'color' => $color,
            'textColor' => $textColor,
            'allDay' => true,
            'extendedProps' => [
                'status' => $status,
                'customer_name' => $row['customer_name'] ?? 'Unknown',
                'contact_no' => $row['contact_no'] ?? 'N/A',
                'paid_amount' => $paid,
                'total_amount' => $total_calc,
                'balance_due' => $total_calc - $paid,
                'days_count' => $days,
                'actual_return' => $original_end 
            ]
        ];
    }
}

echo json_encode($events);
exit();
?>






