<?php
session_start();
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

function showAlertAndError($msg) {
    echo "<script src='assets/vendor/sweetalert2/sweetalert2.all.min.js'></script>
          <script>
            setTimeout(function() {
                Swal.fire({
                    title: 'FAILED!',
                    text: '$msg',
                    icon: 'error',
                    background: '#161616',
                    color: '#fff'
                }).then(() => { window.history.back(); });
            }, 100);
          </script>";
    exit();
}

function showAlertAndRedirect($id) {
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
            title: 'SUCCESS!',
            text: 'Rental has been processed successfully.',
            icon: 'success',
            timer: 2000,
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

function validateJpegUpload($file, $label) {
    if (!isset($file) || !isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        showAlertAndError($label . " upload failed.");
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg'];
    if (!in_array($ext, $allowedExt, true)) {
        showAlertAndError($label . " must be JPG or JPEG only.");
    }

    $mime = mime_content_type($file['tmp_name']);
    if ($mime !== 'image/jpeg') {
        showAlertAndError($label . " must be a valid JPEG image.");
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $bike_id = intval($_POST['bike_id']);
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $contact_no = $conn->real_escape_string($_POST['contact_no']);
    $email = isset($_POST['email']) ? $conn->real_escape_string($_POST['email']) : '';
    $id_type_1 = $_POST['id_type_1'];
    $id_type_2 = $_POST['id_type_2'];
    
    $start_date = $_POST['start_date']; 
    $end_date = $_POST['end_date'];
    $total_price = floatval($_POST['total_amount']);
    $processed_by = $_SESSION['user_id'];

    // --- STEP 1: DOUBLE CHECK FOR CONFLICTS (SERVER-SIDE) ---
    $check_sql = "SELECT id FROM rentals 
                  WHERE bike_id = ? 
                  AND status IN ('active','reserved') 
                  AND (
                      (start_date <= ? AND end_date >= ?) OR 
                      (start_date <= ? AND end_date >= ?) OR
                      (? <= start_date AND ? >= end_date)
                  )";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("issssss", $bike_id, $start_date, $start_date, $end_date, $end_date, $start_date, $end_date);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        showAlertAndError("Conflict Detected! This unit has been reserved by another customer for the selected time.");
    }

    // --- STEP 2: FILE HANDLING ---
    $up = "uploads/";
    if (!is_dir($up)) mkdir($up, 0777, true);

    validateJpegUpload($_FILES['id_photo_1'], "Primary ID");
    validateJpegUpload($_FILES['id_photo_2'], "Secondary ID");

    $p1 = time() . "_1_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['id_photo_1']['name']);
    $p2 = time() . "_2_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['id_photo_2']['name']);
    
    if (!move_uploaded_file($_FILES['id_photo_1']['tmp_name'], $up . $p1)) {
        showAlertAndError("Failed to save Primary ID image.");
    }
    if (!move_uploaded_file($_FILES['id_photo_2']['tmp_name'], $up . $p2)) {
        showAlertAndError("Failed to save Secondary ID image.");
    }

    // --- STEP 3: SAVE RENTAL ---
    $paid_amount = $total_price;
    $stmt = $conn->prepare("INSERT INTO rentals (bike_id, customer_name, contact_no, email, id_type_1, id_photo_1, id_type_2, id_photo_2, start_date, end_date, total_price, paid_amount, processed_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("isssssssssddi", $bike_id, $customer_name, $contact_no, $email, $id_type_1, $p1, $id_type_2, $p2, $start_date, $end_date, $total_price, $paid_amount, $processed_by);

    if ($stmt->execute()) {
        $new_id = $conn->insert_id;
        
        // This line removes the unit from the list by changing its status
        $conn->query("UPDATE bikes SET status = 'rented' WHERE id = $bike_id");
        
        showAlertAndRedirect($new_id);
    } else {
        showAlertAndError("Database Error: " . $conn->error);
    }
} else {
    header("Location: login.php");
    exit();
}
?>












