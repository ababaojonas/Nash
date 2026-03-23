<?php
session_start();
include 'db_connect.php';

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 2. Collect and Sanitize Data
    // We use null coalescing (??) to prevent "Undefined login" errors if a field is missing
    $bike_id      = intval($_POST['bike_id'] ?? 0);
    $customer_name = mysqli_real_escape_string($conn, $_POST['customer_name'] ?? '');
    $contact_no    = mysqli_real_escape_string($conn, $_POST['contact_no'] ?? '');
    $start_date    = $_POST['start_date'] ?? '';
    $end_date      = $_POST['end_date'] ?? '';
    $downpayment   = floatval($_POST['downpayment'] ?? 0);
    $status        = 'reserved';

    // 3. Basic Validation
    if ($bike_id === 0 || empty($customer_name) || empty($start_date) || empty($end_date)) {
        die("Error: Required fields are missing.");
    }

    // 4. Insert into Rentals Table
    $sql = "INSERT INTO rentals (bike_id, customer_name, contact_no, start_date, end_date, downpayment, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    // i = int, s = string, d = double
    $stmt->bind_param("issssds", $bike_id, $customer_name, $contact_no, $start_date, $end_date, $downpayment, $status);

    if ($stmt->execute()) {
        // 5. Success Alert and Redirect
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
                    title: 'RESERVATION SAVED!',
                    text: 'The unit has been blocked for " . addslashes(strtoupper($customer_name)) . ".',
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
    } else {
        echo "Database Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
} else {
    // Redirect if accessed directly without POST
    header("Location: today_arrivals.php");
    exit();
}
?>











