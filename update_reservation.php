<?php
include 'db_connect.php';
session_start();
date_default_timezone_set('Asia/Manila');

// 1. Authorization check
if (!isset($_SESSION['user_id'])) { 
    die("Unauthorized access."); 
}

function showCheckinAlertAndRedirect($id) {
    echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <script src='assets/vendor/sweetalert2/sweetalert2.all.min.js'></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a0a; }
        :root {}
        body { font-family: "Inter", sans-serif; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Regular.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Regular.ttf") format("truetype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Bold.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Bold.ttf") format("truetype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }
    </style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>
    <script>
        Swal.fire({
            title: 'CHECK-IN SUCCESS',
            text: 'The rental is now active. Redirecting to receipt...',
            icon: 'success',
            timer: 1800,
            showConfirmButton: false,
            background: '#161616',
            color: '#fff'
        }).then(() => {
            window.location.href = 'view_receipt.php?id=$id';
        });
    </script>
</body>
</html>
HTML;
    exit();
}

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']); 
    $action = $_GET['action']; 
    $processed_by = $_SESSION['user_id']; 
    $now = date('Y-m-d H:i:s');

    // Start a transaction to ensure database integrity
    $conn->begin_transaction();

    try {
        // Fetch the bike_id and current status
        $info_stmt = $conn->prepare("SELECT bike_id, status FROM rentals WHERE id = ?");
        $info_stmt->bind_param("i", $id);
        $info_stmt->execute();
        $rental_data = $info_stmt->get_result()->fetch_assoc();

        if (!$rental_data) {
            throw new Exception("Rental record not found.");
        }

        $bike_id = $rental_data['bike_id'];
        $current_status = $rental_data['status'];

        if ($action === 'checkin') {
            if ($current_status !== 'reserved') {
                throw new Exception("Only reserved bookings can be checked in.");
            }

            // UPDATE RENTAL: Set status to active and record the time they actually took the bike
            // Added 'actual_start_date' (ensure this column exists or remove from query)
            $stmt = $conn->prepare("UPDATE rentals SET status = 'active', processed_by = ? WHERE id = ?");
            $stmt->bind_param("ii", $processed_by, $id);
            $stmt->execute();

            // Update Bike Status to rented
            $bike_stmt = $conn->prepare("UPDATE bikes SET status = 'rented' WHERE id = ?");
            $bike_stmt->bind_param("i", $bike_id);
            $bike_stmt->execute();

            $msg = "checked_in";

        } elseif ($action === 'cancel') {
            // Update Rental Status to cancelled
            $stmt = $conn->prepare("UPDATE rentals SET status = 'cancelled', processed_by = ? WHERE id = ?");
            $stmt->bind_param("ii", $processed_by, $id);
            $stmt->execute();

            /**
             * SMART BIKE STATUS UPDATE:
             * We only set the bike back to 'available' if:
             * 1. No one is currently using it (status = 'active')
             * 2. No one is about to use it within the next 60 minutes (status = 'reserved')
             */
            $check_sql = "SELECT id FROM rentals 
                          WHERE bike_id = ? 
                          AND (status = 'active' 
                               OR (status = 'reserved' AND start_date <= DATE_ADD(?, INTERVAL 60 MINUTE)))";
            
            $check_active = $conn->prepare($check_sql);
            $check_active->bind_param("is", $bike_id, $now);
            $check_active->execute();
            $conflicting_rentals = $check_active->get_result()->num_rows;

            if ($conflicting_rentals === 0) {
                $bike_stmt = $conn->prepare("UPDATE bikes SET status = 'available' WHERE id = ?");
                $bike_stmt->bind_param("i", $bike_id);
                $bike_stmt->execute();
            }

            $msg = "cancelled";
        } else {
            throw new Exception("Invalid action requested.");
        }

        $conn->commit();
        if ($action === 'checkin') {
            showCheckinAlertAndRedirect($id);
        }
        header("Location: today_arrivals.php?success=$msg");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: today_arrivals.php?error=" . urlencode($e->getMessage()));
        exit();
    }

} else { 
    header("Location: today_arrivals.php"); 
    exit(); 
}







