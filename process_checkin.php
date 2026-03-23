<?php
include 'db_connect.php';
session_start();

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $rental_id = intval($_GET['id']);

    // 1. Get the bike_id and Customer Name using Prepared Statement
    $stmt_fetch = $conn->prepare("SELECT bike_id, customer_name FROM rentals WHERE id = ?");
    $stmt_fetch->bind_param("i", $rental_id);
    $stmt_fetch->execute();
    $result = $stmt_fetch->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $bike_id = $row['bike_id'];
        $customer = strtoupper($row['customer_name']);

        // 2. Start Transaction
        $conn->begin_transaction();

        try {
            // Update rental status to 'active'
            $stmt1 = $conn->prepare("UPDATE rentals SET status = 'active' WHERE id = ?");
            $stmt1->bind_param("i", $rental_id);
            $stmt1->execute();

            // Update bike status to 'rented'
            $stmt2 = $conn->prepare("UPDATE bikes SET status = 'rented' WHERE id = ?");
            $stmt2->bind_param("i", $bike_id);
            $stmt2->execute();

            // Commit the changes
            $conn->commit();

            // 3. Success UI - Redirecting to today_arrivals.php
            echo "<!DOCTYPE html>
            <html>
            <head>
                <script src='assets/vendor/sweetalert2/sweetalert2.all.min.js'></script>
                <style>
                    body { background-color: #0a0a0a; font-family: 'Inter', sans-serif; }
                    h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
                    @font-face {
                        font-family: 'Orbitron';
                        src: url('assets/fonts/Orbitron-Regular.woff2') format('woff2'),
                             url('assets/fonts/Orbitron-Regular.ttf') format('truetype');
                        font-weight: 400;
                        font-style: normal;
                        font-display: swap;
                    }
                    @font-face {
                        font-family: 'Orbitron';
                        src: url('assets/fonts/Orbitron-Bold.woff2') format('woff2'),
                             url('assets/fonts/Orbitron-Bold.ttf') format('truetype');
                        font-weight: 700;
                        font-style: normal;
                        font-display: swap;
                    }
                    body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
                        font-family: 'Orbitron', 'Segoe UI', 'Tahoma', 'Verdana', 'Arial', sans-serif !important;
                    }
                </style>
                <link rel='stylesheet' href='assets/css/offline-ui.css'>
</head>
            <body>
                <script>
                    Swal.fire({
                        title: 'CHECK-IN COMPLETE',
                        text: 'Rental session for $customer is now ACTIVE.',
                        icon: 'success',
                        confirmButtonColor: '#ffc107',
                        background: '#161616',
                        color: '#fff'
                    }).then(() => {
                        window.location.href = 'today_arrivals.php';
                    });
                </script>
            </body>
            </html>";

        } catch (Exception $e) {
            $conn->rollback();
            echo "System Error: " . $e->getMessage();
        }
    } else {
        echo "Error: Rental record not found.";
    }
} else {
    header("Location: today_arrivals.php");
    exit();
}

$conn->close();
?>













