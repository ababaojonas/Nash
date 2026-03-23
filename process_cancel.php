<?php
include 'db_connect.php';
session_start();

if (isset($_GET['id'])) {
    $rental_id = intval($_GET['id']);

    $stmt = $conn->prepare("SELECT bike_id FROM rentals WHERE id = ?");
    $stmt->bind_param("i", $rental_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $bike_id = (int)$row['bike_id'];
        $now = date('Y-m-d H:i:s');

        $conn->begin_transaction();
        try {
            // Mark as cancelled to keep history
            $stmt1 = $conn->prepare("UPDATE rentals SET status = 'cancelled' WHERE id = ?");
            $stmt1->bind_param("i", $rental_id);
            $stmt1->execute();

            // Only set available if no active/reserved rental is blocking it
            $check_sql = "SELECT id FROM rentals 
                          WHERE bike_id = ? 
                          AND (status = 'active' OR (status = 'reserved' AND start_date <= DATE_ADD(?, INTERVAL 60 MINUTE)))";
            $stmt2 = $conn->prepare($check_sql);
            $stmt2->bind_param("is", $bike_id, $now);
            $stmt2->execute();
            $conflict = $stmt2->get_result()->num_rows;

            if ($conflict === 0) {
                $stmt3 = $conn->prepare("UPDATE bikes SET status = 'available' WHERE id = ?");
                $stmt3->bind_param("i", $bike_id);
                $stmt3->execute();
            }

            $conn->commit();
            header("Location: today_arrivals.php?msg=cancelled");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            header("Location: today_arrivals.php?error=" . urlencode("cancel_failed"));
            exit();
        }
    }
} else {
    header("Location: today_arrivals.php");
}
?>






