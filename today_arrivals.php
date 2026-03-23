<?php
// 1. Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Include database connection
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

// 3. Authorized users only
if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access.");
}

function redirectWithError($code) {
    header("Location: today_arrivals.php?error=" . urlencode($code));
    exit();
}

function validateJpegUploadOptional($file, $label) {
    if (!isset($file) || !isset($file['error'])) {
        return;
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        redirectWithError(strtolower(str_replace(' ', '_', $label)) . "_upload");
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg'], true)) {
        redirectWithError("filetype");
    }

    $mime = mime_content_type($file['tmp_name']);
    if ($mime !== 'image/jpeg') {
        redirectWithError("filetype");
    }
}

// --- HANDLE POST REQUEST (INSERT/UPDATE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rental_id = $_POST['rental_id'] ?? null;
    $bike_id = (int)($_POST['bike_id'] ?? 0);
    $customer_name = trim($_POST['customer_name'] ?? '');
    $contact_no = $_POST['contact_no'] ?? '';
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $total_price = (float)($_POST['total_amount'] ?? 0); 
    $paid_amount = (float)($_POST['down_payment'] ?? 0);
    $deposit_type = $_POST['deposit_type'] ?? 'Cash';
    $deposit_details = $_POST['deposit_details'] ?? '';
    
    // Validate datetime format (YYYY-MM-DD HH:MM)
    if (!$start_date || !preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $start_date)) {
        header("Location: today_arrivals.php?error=invalid_dates");
        exit();
    }
    if (!$end_date || !preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $end_date)) {
        header("Location: today_arrivals.php?error=invalid_dates");
        exit();
    }
    
    $secondary_id_type = $_POST['secondary_id_type'] ?? '';
    $id_type_1 = "Driver's License";

    // Safety Check: Prevent overlapping reservations
    $check_sql = "SELECT id FROM rentals 
                  WHERE bike_id = ? 
                  AND status IN ('active', 'reserved') 
                  AND id != ? 
                  AND (? < DATE_ADD(end_date, INTERVAL 30 MINUTE) 
                  AND ? > DATE_SUB(start_date, INTERVAL 30 MINUTE))";
    $check_stmt = $conn->prepare($check_sql);
    $check_id = $rental_id ? (int)$rental_id : 0; 
    $check_stmt->bind_param("iiss", $bike_id, $check_id, $start_date, $end_date);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        header("Location: today_arrivals.php?error=conflict");
        exit();
    }

    $upload_dir = "uploads/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $id_photo_1 = $_POST['existing_photo_1'] ?? "";
    $id_photo_2 = $_POST['existing_photo_2'] ?? "";

    validateJpegUploadOptional($_FILES['primary_id_img'] ?? null, "Primary ID");
    validateJpegUploadOptional($_FILES['secondary_id_img'] ?? null, "Secondary ID");

    if (isset($_FILES['primary_id_img']) && $_FILES['primary_id_img']['error'] == 0) {
        $id_photo_1 = "ID1_" . time() . "_" . uniqid() . ".jpg";
        if (!move_uploaded_file($_FILES['primary_id_img']['tmp_name'], $upload_dir . $id_photo_1)) {
            redirectWithError("primary_id_upload");
        }
    }

    if (isset($_FILES['secondary_id_img']) && $_FILES['secondary_id_img']['error'] == 0) {
        $id_photo_2 = "ID2_" . time() . "_" . uniqid() . ".jpg";
        if (!move_uploaded_file($_FILES['secondary_id_img']['tmp_name'], $upload_dir . $id_photo_2)) {
            redirectWithError("secondary_id_upload");
        }
    }

    if ($rental_id) {
        $existing_stmt = $conn->prepare("SELECT bike_id, customer_name, contact_no, id_type_2, id_photo_1, id_photo_2, start_date, end_date, total_price, paid_amount, deposit_type, deposit_details FROM rentals WHERE id = ?");
        $existing_stmt->bind_param("i", $rental_id);
        $existing_stmt->execute();
        $existing = $existing_stmt->get_result()->fetch_assoc();
        $existing_stmt->close();

        $hasNewPrimary = isset($_FILES['primary_id_img']) && $_FILES['primary_id_img']['error'] === UPLOAD_ERR_OK;
        $hasNewSecondary = isset($_FILES['secondary_id_img']) && $_FILES['secondary_id_img']['error'] === UPLOAD_ERR_OK;

        $existingStart = $existing ? date('Y-m-d H:i', strtotime($existing['start_date'])) : null;
        $existingEnd = $existing ? date('Y-m-d H:i', strtotime($existing['end_date'])) : null;
        $normalizedStart = $start_date ? date('Y-m-d H:i', strtotime($start_date)) : null;
        $normalizedEnd = $end_date ? date('Y-m-d H:i', strtotime($end_date)) : null;
        $existingTotal = $existing ? (float)$existing['total_price'] : null;
        $existingPaid = $existing ? (float)$existing['paid_amount'] : null;
        $existingDepositDetails = $existing ? trim((string)$existing['deposit_details']) : null;

        $noChanges = $existing &&
            (int)$existing['bike_id'] === (int)$bike_id &&
            $existing['customer_name'] === $customer_name &&
            $existing['contact_no'] === $contact_no &&
            $existing['id_type_2'] === $secondary_id_type &&
            $existingStart === $normalizedStart &&
            $existingEnd === $normalizedEnd &&
            $existingTotal === (float)$total_price &&
            $existingPaid === (float)$paid_amount &&
            $existing['deposit_type'] === $deposit_type &&
            $existingDepositDetails === trim((string)$deposit_details) &&
            !$hasNewPrimary &&
            !$hasNewSecondary;

        if ($noChanges) {
            header("Location: today_arrivals.php?error=no_changes");
            exit();
        }

        $sql = "UPDATE rentals SET bike_id=?, customer_name=?, contact_no=?, id_type_2=?, id_photo_1=?, id_photo_2=?, start_date=?, end_date=?, total_price=?, paid_amount=?, deposit_type=?, deposit_details=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssssssddssi", $bike_id, $customer_name, $contact_no, $secondary_id_type, $id_photo_1, $id_photo_2, $start_date, $end_date, $total_price, $paid_amount, $deposit_type, $deposit_details, $rental_id);
        $msg = "updated";
    } else {
        $sql = "INSERT INTO rentals (bike_id, customer_name, contact_no, id_type_1, id_type_2, id_photo_1, id_photo_2, start_date, end_date, total_price, paid_amount, deposit_type, deposit_details, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'reserved')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssssssddss", $bike_id, $customer_name, $contact_no, $id_type_1, $secondary_id_type, $id_photo_1, $id_photo_2, $start_date, $end_date, $total_price, $paid_amount, $deposit_type, $deposit_details);
        $msg = "1";
    }

    if ($stmt->execute()) {
        header("Location: today_arrivals.php?success=" . $msg);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Arrivals</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <style>
        .fa, .fa-solid, .fa-regular, .fa-brands,
        .fa::before, .fa-solid::before, .fa-regular::before, .fa-brands::before {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 900;
        }
    </style>
    <link rel="stylesheet" href="assets/vendor/flatpickr/flatpickr.min.css">
    <link rel="stylesheet" href="assets/vendor/flatpickr/dark.css">
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ffc107;
            --rk-yellow: #ffc107;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
            --rk-bg-layer:
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.03) 0 1px, transparent 1.3px) 0 0 / 18px 18px,
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.018) 0 1px, transparent 1.3px) 9px 9px / 18px 18px,
                linear-gradient(180deg, #111111 0%, #090909 56%, #050505 100%);
        }
        body { background-color: var(--rk-dark); background-image: var(--rk-bg-layer); background-attachment: fixed; color: #ffffff !important; margin: 0; font-family: 'Inter', sans-serif; min-height: 100vh; }
        #main-content { flex: 1; padding: 0 40px 40px; background: transparent; min-height: 100vh; }
        @media (max-width: 991px) {
            #main-content { padding: 24px; }
        }
        .header-card { background: var(--glass); border: 1px solid var(--rk-border); border-left: 4px solid var(--rk-red); padding: 20px 30px; border-radius: 20px; backdrop-filter: blur(10px); box-shadow: 0 10px 30px rgba(0,0,0,0.5); margin-bottom: 30px; }
        .arrival-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; border-top: 4px solid var(--rk-yellow); overflow: hidden; backdrop-filter: blur(10px); }
        .table thead th {
            background: #121212;
            color: #ffffff !important;
            font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.4px;
            padding: 15px;
            border: none;
            border-bottom: 1px solid var(--rk-yellow);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.6);
        }
        .arrival-card .table tbody,
        .arrival-card .table tbody td,
        .arrival-card .table tbody td * {
            font-family: Arial, sans-serif !important;
        }
        .table tbody td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.08); background: #111 !important; color: #ffffff !important; vertical-align: middle; }
        .header-card .text-secondary.small { font-family: Arial, sans-serif; }
        .icon-svg { width: 14px; height: 14px; display: inline-block; vertical-align: middle; fill: currentColor; }
        .btn-reserve-trigger { background: transparent; border: 2px solid var(--rk-red); color: var(--rk-red); font-family: 'Orbitron'; font-size: 0.75rem; padding: 10px 20px; border-radius: 6px; transition: 0.3s; }
        .btn-reserve-trigger:hover { background: var(--rk-red); color: #000; box-shadow: 0 0 15px rgba(255, 193, 7, 0.4); }
        .action-icon-btn {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.04);
            transition: 0.2s ease;
        }
        .action-icon-btn i { font-size: 0.85rem; }
        .action-icon-btn:hover { transform: translateY(-1px); }
        .action-icon-btn.action-edit { color: #4dd0ff; border-color: rgba(77, 208, 255, 0.5); }
        .action-icon-btn.action-edit:hover { background: rgba(77, 208, 255, 0.15); }
        .action-icon-btn.action-checkin { color: #ffc107; border-color: #ffc107; }
        .action-icon-btn.action-checkin:hover { background: rgba(255, 238, 0, 0.27); }
        .action-icon-btn.action-cancel { color: #ff6b6b; border-color: rgba(255, 107, 107, 0.6); }
        .action-icon-btn.action-cancel:hover { background: rgba(255, 107, 107, 0.18); }
        .arrival-modal-content { background: linear-gradient(180deg, #191919 0%, #121212 100%); border: 1px solid #ffc107; color: #ffffff !important; border-radius: 12px; overflow: hidden; font-family: Arial, sans-serif; }
        .arrival-modal-content .modal-header { border-bottom: 1px solid rgba(255,193,7,0.22); background: rgba(255,193,7,0.05); }
        .arrival-modal-content .modal-footer { border-top: 1px solid rgba(255,193,7,0.22) !important; background: #0f0f0f; }
        .modal-subtitle { font-size: 0.64rem; letter-spacing: 1.2px; text-transform: uppercase; color: #b8b8b8; margin: 0; }
        .form-panel { background: rgba(0,0,0,0.34); border: 1px solid #2e2e2e; border-radius: 10px; padding: 12px; height: 100%; }
        .panel-title { font-family: Arial, sans-serif; font-size: 0.68rem; letter-spacing: 1px; color: #ffc107; margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }
        .form-control, .form-select { background: #212121 !important; border: 1px solid #4a4a4a !important; color: #ffffff !important; font-size: 0.84rem; border-radius: 7px; }
        .form-control:focus, .form-select:focus { border-color: #ffc107 !important; box-shadow: 0 0 0 0.18rem rgba(255,193,7,0.14) !important; }
        .form-control::placeholder { color: #9d9d9d !important; }
        label { font-size: 0.62rem; text-transform: uppercase; color: #ffc107 !important; font-weight: bold; margin-bottom: 4px; display: block; letter-spacing: 0.7px; font-family: Arial, sans-serif; }
        .id-upload-box { background: #0c0c0c; border: 1px dashed #4f4f4f; padding: 8px; border-radius: 8px; margin-bottom: 12px; }
        .id-format-note { font-size: 0.62rem; color: #a8a8a8; text-align: right; margin-top: -6px; margin-bottom: 8px; }
        .id-preview-wrap { min-height: 36px; margin-top: 4px; }
        .id-preview-thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #555; cursor: pointer; }
        .estimate-box { background: #0a0a0a; border: 1px solid #ffc107; padding: 12px; border-radius: 8px; margin-bottom: 12px; box-shadow: inset 0 0 0 1px rgba(255,193,7,0.08); }
        .submit-reserve-btn { font-family: Arial, sans-serif; letter-spacing: 1px; font-size: 0.72rem; padding: 9px 12px; }
        .arrival-modal-content input,
        .arrival-modal-content select,
        .arrival-modal-content textarea,
        .arrival-modal-content .form-control,
        .arrival-modal-content .form-select,
        .arrival-modal-content .modal-title,
        .arrival-modal-content .modal-subtitle,
        .arrival-modal-content .panel-title {
            font-family: Arial, sans-serif !important;
        }
        #est_total, #est_days { font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important; }
        
        /* Fix: Ensure SweetAlert is ALWAYS on top of the calendar */
.swal2-container { 
    z-index: 999999 !important; 
}

.flatpickr-calendar { 
    position: fixed !important; 
    top: 50% !important; 
    left: 50% !important; 
    transform: translate(-50%, -50%) !important; 
    z-index: 99999 !important; /* Lower than SweetAlert */
    border: 1px solid #ffc107 !important; 
    background: #111 !important; 
    box-shadow: 0 0 50px rgba(0,0,0,0.9);
}

/* This creates the dark background ONLY when the calendar is open */
.flatpickr-calendar.open::before {
    content: '';
    position: fixed;
    top: -500vh;
    left: -500vw;
    width: 1000vw;
    height: 1000vh;
    background: rgba(0,0,0,0.85);
    z-index: -1;
}
        .fp-guide-bar { background: #ffc107; color: #000; padding: 12px; font-size: 11px; text-align: center; font-family: Arial, sans-serif; font-weight: bold; letter-spacing: 1px; border-bottom: 2px solid #000; }
        .fp-action-row { display: flex; background: #000; border-top: 1px solid #333; padding: 10px; gap: 10px; }
        .btn-fp-action { flex: 1; padding: 8px; font-family: Arial, sans-serif; font-size: 10px; font-weight: bold; border: none; border-radius: 4px; }
        .btn-fp-clear { background: #444; color: #fff; }
        .btn-fp-close { background: #dc3545; color: #fff; }
        .btn-fp-complete { background: #ffc107; color: #000; }
        .fp-legend { display: flex; justify-content: center; gap: 15px; padding: 8px; font-size: 9px; background: #000; color: #888; font-family: Arial, sans-serif; text-transform: uppercase; }
        .day-mark { position: absolute; bottom: 3px; left: 50%; transform: translateX(-50%); width: 4px; height: 4px; border-radius: 50%; }
        .mark-start { background: #28a745; box-shadow: 0 0 5px #28a745; } 
        .mark-end { background: #dc3545; box-shadow: 0 0 5px #dc3545; } 
        .swal2-container { z-index: 100000 !important; }
        body { font-family: \"Inter\", sans-serif; }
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
        }</style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div id="main-content">
        <div class="header-card d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold m-0" style="font-family: 'Orbitron'; letter-spacing: 1px;">RESERVATION <span class="text-warning">ARRIVALS</span></h4>
                <p class="text-secondary small m-0 uppercase" style="font-size: 0.65rem; letter-spacing: 2px;">
                    <i class="fa fa-calendar-alt text-warning me-1"></i> DAILY BOOKING OVERVIEW | <?php echo date('l, F d, Y'); ?>
                </p>
            </div>
            <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-light fw-bold" style="font-family: 'Orbitron'; font-size: 0.75rem; border: 2px solid #444;" onclick="printBlankContract()">
            <i class="fa fa-print me-2 text-warning"></i>PRINT CONTRACT
        </button>
        
        <button type="button" class="btn btn-reserve-trigger" onclick="prepareNew()" data-bs-toggle="modal" data-bs-target="#arrivalModal">
            <i class="fa fa-plus me-2"></i>NEW RESERVATION
        </button>
    </div>
        </div>

        <div class="arrival-card">
            <div class="table-responsive">
                <table class="table m-0">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Unit</th>
                            <th>Pickup</th>
                            <th>Return</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT r.*, b.brand, b.model_name, b.rental_rate FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'reserved' ORDER BY r.start_date ASC";
                        $arrivals = $conn->query($query);
                        if($arrivals && $arrivals->num_rows > 0):
                            while($row = $arrivals->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-warning" style="font-size: 0.9rem;"><?php echo strtoupper(htmlspecialchars(substr($row['customer_name'], 0, 12))); ?></div>
                                    <small class="text-white-50"><?php echo htmlspecialchars($row['contact_no']); ?></small>
                                </td>
                                <td style="font-size: 0.9rem;"><?php echo htmlspecialchars($row['brand'] . " " . substr($row['model_name'], 0, 10)); ?></td>
                                <td style="font-size: 0.85rem; white-space: nowrap;">
                                    <div><?php echo date('M d, Y', strtotime($row['start_date'])); ?></div>
                                    <small class="text-warning"><?php echo date('h:i A', strtotime($row['start_date'])); ?></small>
                                </td>
                                <td style="font-size: 0.85rem; white-space: nowrap;">
                                    <div><?php echo date('M d, Y', strtotime($row['end_date'])); ?></div>
                                    <small class="text-info"><?php echo date('h:i A', strtotime($row['end_date'])); ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning text-dark" style="font-size: 0.65rem; text-transform: uppercase; font-weight: bold;">Reserved</span>
                                </td>
                                <td class="text-center" style="white-space: nowrap;">
                                    <button type="button" class="action-icon-btn action-edit me-1" data-row="<?php echo htmlspecialchars(base64_encode(json_encode($row, JSON_UNESCAPED_UNICODE)), ENT_QUOTES, 'UTF-8'); ?>" onclick="handleEditClick(this)" title="Edit" aria-label="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button type="button" class="action-icon-btn action-checkin me-1" onclick="confirmCheckIn(<?php echo $row['id']; ?>, '<?php echo addslashes($row['customer_name']); ?>', <?php echo $row['total_price']; ?>, <?php echo $row['paid_amount']; ?>, '<?php echo date('Y-m-d', strtotime($row['start_date'])); ?>')" title="Check-in" aria-label="Check-in">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                    <button type="button" class="action-icon-btn action-cancel" onclick="cancelReservation(<?php echo $row['id']; ?>)" title="Cancel" aria-label="Cancel">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted small">No pending reservations found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="arrivalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content arrival-modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="modalTitle" style="font-family: 'Orbitron'; color: #ffc107; margin-bottom: 2px;">RESERVATION FORM</h5>
                        <p class="modal-subtitle">Configure customer details, schedule, and security requirements</p>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="reservationForm" action="today_arrivals.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="rental_id" id="rental_id">
                    <input type="hidden" name="total_amount" id="hidden_total_amount" value="0">
                    <input type="hidden" name="start_date" id="start_date_hidden">
                    <input type="hidden" name="end_date" id="end_date_hidden">
                    <input type="hidden" name="existing_photo_1" id="existing_photo_1">
                    <input type="hidden" name="existing_photo_2" id="existing_photo_2">

                    <div class="modal-body p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-panel">
                                    <div class="panel-title"><i class="fa fa-user-gear"></i> Customer & Schedule</div>
                                <label>Selected Bike</label>
                                <select name="bike_id" id="bike_id" class="form-select mb-3" required>
                                    <option value="" selected disabled>Choose a bike...</option>
                                    <?php 
                                    $bikes = $conn->query("SELECT id, brand, model_name, rental_rate FROM bikes ORDER BY brand ASC");
                                    while($b = $bikes->fetch_assoc()): ?>
                                        <option value="<?= $b['id'] ?>" data-rate="<?= $b['rental_rate'] ?>">
                                            <?= htmlspecialchars($b['brand'] . " " . $b['model_name']) ?> (&#8369;<?= number_format($b['rental_rate'], 2) ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <label>Customer Name</label>
                                <input type="text" name="customer_name" id="customer_name" class="form-control mb-3" required>
                                <label>Contact Number</label>
                                <input type="text" name="contact_no" id="contact_no" class="form-control mb-3" maxlength="11" minlength="11" inputmode="numeric" pattern="09[0-9]{9}" title="Enter an 11-digit mobile number starting with 09." placeholder="09XXXXXXXXX" required>
                                
                                <label>Pickup Date</label>
                                <input type="text" id="pickup_date" class="form-control mb-3" placeholder="Select pickup date..." readonly required>
                                
                                <label>Return Date</label>
                                <input type="text" id="return_date" class="form-control mb-3" placeholder="Select return date..." readonly required>
                                
                                <label>Time (Pickup & Return)</label>
                                <input type="time" id="pickup_time" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-panel">
                                    <div class="panel-title"><i class="fa fa-id-card"></i> Verification & Payment</div>
                                <div class="id-upload-box">
                                    <label>Primary: Driver's License</label>
                                    <input type="file" name="primary_id_img" id="primary_id_img" class="form-control mb-2" accept=".jpg,.jpeg,image/jpeg">
                                    <div class="id-preview-wrap">
                                        <img id="preview_primary_id_img" class="id-preview-thumb d-none" alt="Primary ID preview">
                                    </div>
                                    <label>Secondary ID Type</label>
                                    <select name="secondary_id_type" id="secondary_id_type" class="form-select mb-2" required>
                                        <option value="" selected disabled>Select ID Type...</option>
                                        <option value="Passport">Passport</option>
                                        <option value="National ID">National ID</option>
                                        <option value="Voter's ID">Voter's ID</option>
                                        <option value="Postal ID">Postal ID</option>
                                    </select>
                                    <input type="file" name="secondary_id_img" id="secondary_id_img" class="form-control mb-2" accept=".jpg,.jpeg,image/jpeg">
                                    <div class="id-preview-wrap">
                                        <img id="preview_secondary_id_img" class="id-preview-thumb d-none" alt="Secondary ID preview">
                                    </div>
                                    <div class="id-format-note">Accepted format: JPG/JPEG only</div>
                                    <label>Security Deposit / Collateral</label>
                                    <div class="input-group mb-2">
                                        <select name="deposit_type" id="deposit_type" class="form-select" style="max-width: 120px;" required>
                                            <option value="Cash">Cash</option>
                                            <option value="Motorcycle">Motorcycle</option>
                                        </select>
                                        <input type="text" name="deposit_details" id="deposit_details" class="form-control" placeholder="&#8369;2,000 or Plate No." required>
                                    </div>
                                </div>
                                <div class="estimate-box d-flex justify-content-between align-items-center">
                                    <div><label>Total</label><h3 class="text-warning fw-bold m-0" id="est_total">&#8369; 0.00</h3></div>
                                    <div class="text-end"><span class="badge bg-warning text-dark" id="est_days">0 Days</span></div>
                                </div>
                                <label class="mt-2">Down Payment</label>
                                <input type="number" name="down_payment" id="down_payment" class="form-control" step="0.01" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" id="submitBtn" class="btn btn-warning w-100 fw-bold submit-reserve-btn">
                            <svg class="icon-svg me-2" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 4h18a1 1 0 0 1 1 1v4H2V5a1 1 0 0 1 1-1zm-1 7h22v8a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-8zm4 2v2h5v-2H6zm8.5 1a1.5 1.5 0 1 0 0 .001z"/>
                            </svg>
                            REGISTER RESERVATION
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/vendor/jquery/jquery-3.6.0.min.js"></script>
    <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script src="assets/vendor/flatpickr/flatpickr.js"></script>
    <script src="calendar_handler.js"></script>

    <script>
    function printBlankContract() {
        window.open('RK-BIG-BIKE-RENTAL-CONTRACT.pdf', '_blank');
    }

    const arrivalModal = new bootstrap.Modal(document.getElementById('arrivalModal'), { focus: false });

    $(document).ready(function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            let message = "Operation completed successfully!";
            const code = urlParams.get('success');
            if(code === '1') message = "Reservation has been successfully registered!";
            if(code === 'updated') message = "Reservation details have been updated!";
            if(code === 'checkedin') message = "Check-in successful! The rental is now active.";
            if(code === 'cancelled') message = "The reservation has been cancelled.";
            Swal.fire({ icon: 'success', title: 'SUCCESS', text: message, background: '#161616', color: '#fff', confirmButtonColor: '#ffc107', timer: 3500 })
                .then(() => window.history.replaceState({}, document.title, "today_arrivals.php"));
        }
        if (urlParams.has('error')) {
            let err = 'Something went wrong.';
            const code = urlParams.get('error');
            if (code === 'conflict') err = 'Conflict detected. The selected schedule overlaps an existing booking.';
            if (code === 'filetype') err = 'Upload failed. Only JPG/JPEG files are allowed.';
            if (code === 'primary_id_upload') err = 'Failed to upload the Primary ID image.';
            if (code === 'secondary_id_upload') err = 'Failed to upload the Secondary ID image.';
            if (code === 'invalid_dates') err = 'Invalid date/time format. Please select both pickup and return dates with a valid time.';
            if (code === 'no_changes') err = 'No changes detected. Update was skipped.';
            Swal.fire({ icon: 'error', title: 'ERROR', text: err, background: '#161616', color: '#fff', confirmButtonColor: '#ffc107' })
                .then(() => window.history.replaceState({}, document.title, "today_arrivals.php"));
        }

        bindImagePreview('primary_id_img', 'preview_primary_id_img');
        bindImagePreview('secondary_id_img', 'preview_secondary_id_img');

        const contactInput = document.getElementById('contact_no');
        if (contactInput) {
            contactInput.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '').slice(0, 11);
            });
        }

        const reservationForm = document.getElementById('reservationForm');
        if (reservationForm) {
            reservationForm.addEventListener('submit', function(e) {
                const contactNo = contactInput ? contactInput.value.trim() : '';
                if (!/^09\d{9}$/.test(contactNo)) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'INVALID CONTACT NUMBER',
                        text: 'Please enter an 11-digit mobile number starting with 09.',
                        icon: 'warning',
                        background: '#161616',
                        color: '#fff',
                        confirmButtonColor: '#ffc107'
                    });
                    if (contactInput) contactInput.focus();
                }
            });
        }
    });

    function prepareNew() {
        $('#reservationForm')[0].reset();
        $('#rental_id').val('');
        $('#est_total').html("&#8369; 0.00"); 
        $('#est_days').text("0 Days");
        selectedPickupDate = null;
        selectedReturnDate = null;
        document.getElementById('pickup_date').value = '';
        document.getElementById('return_date').value = '';
        setPreviewSource('preview_primary_id_img', '');
        setPreviewSource('preview_secondary_id_img', '');
        if(pickupFp) pickupFp.destroy();
        if(returnFp) returnFp.destroy();
    }

    function decodeB64Json(b64) {
        if (!b64) return {};
        const bin = atob(b64);
        if (typeof TextDecoder !== 'undefined') {
            const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
            return JSON.parse(new TextDecoder('utf-8').decode(bytes));
        }
        return JSON.parse(decodeURIComponent(escape(bin)));
    }

    function handleEditClick(el) {
        try {
            const b64 = el.getAttribute('data-row') || '';
            const data = decodeB64Json(b64);
            openEditModal(data);
        } catch (e) {
            console.error('Failed to parse reservation data for edit.', e);
            Swal.fire({ title: 'ERROR', text: 'Unable to open edit form.', icon: 'error', background: '#161616', color: '#fff' });
        }
    }

    function confirmCheckIn(rentalId, customerName, totalPrice, paidAmount, startDateOnly) {
        const today = new Date().toLocaleDateString('en-CA');
        if (today < startDateOnly) {
            Swal.fire({ 
                title: 'UNIT NOT IN GARAGE', 
                text: `This unit is not scheduled for arrival until ${startDateOnly}. Early check-in is blocked.`, 
                icon: 'error', 
                background: '#161616', 
                color: '#fff' 
            });
            return;
        }
        Swal.fire({
            title: 'Confirm Check-In?', html: `<p>Start rental for <b>${customerName}</b>?</p><h4 class="text-warning">Balance: ?${(totalPrice - paidAmount).toLocaleString()}</h4>`,
            icon: 'question', showCancelButton: true, confirmButtonColor: '#ffc107', background: '#161616', color: '#fff'
        }).then((res) => { if (res.isConfirmed) window.location.href = `update_reservation.php?action=checkin&id=${rentalId}`; });
    }

    function openEditModal(data) {
        prepareNew();
        $('#rental_id').val(data.id);
        $('#bike_id').val(data.bike_id);
        $('#customer_name').val(data.customer_name);
        $('#contact_no').val(data.contact_no);
        $('#secondary_id_type').val(data.id_type_2);
        $('#down_payment').val(data.paid_amount);
        $('#deposit_type').val(data.deposit_type);
        $('#deposit_details').val(data.deposit_details);
        setPreviewSource('preview_primary_id_img', data.id_photo_1 ? ('uploads/' + data.id_photo_1) : '');
        setPreviewSource('preview_secondary_id_img', data.id_photo_2 ? ('uploads/' + data.id_photo_2) : '');
        
        selectedPickupDate = new Date(data.start_date);
        selectedReturnDate = new Date(data.end_date);
        
        const pickupFormatted = selectedPickupDate.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const returnFormatted = selectedReturnDate.toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        
        $('#pickup_date').val(pickupFormatted);
        $('#return_date').val(returnFormatted);
        
        const hours = String(selectedPickupDate.getHours()).padStart(2, '0');
        const minutes = String(selectedPickupDate.getMinutes()).padStart(2, '0');
        $('#pickup_time').val(`${hours}:${minutes}`);

        const existingTotal = parseFloat(data.total_price || 0);
        const startDay = new Date(selectedPickupDate.getFullYear(), selectedPickupDate.getMonth(), selectedPickupDate.getDate());
        const endDay = new Date(selectedReturnDate.getFullYear(), selectedReturnDate.getMonth(), selectedReturnDate.getDate());
        const diffTime = endDay - startDay;
        const days = Math.max(1, Math.ceil(diffTime / (1000 * 60 * 60 * 24)));
        $('#est_total').text("? " + existingTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#est_days').text(days + " Day" + (days > 1 ? "s" : ""));
        $('#hidden_total_amount').val(existingTotal);
        $('#start_date_hidden').val(formatDateTimeForDB(selectedPickupDate));
        $('#end_date_hidden').val(formatDateTimeForDB(selectedReturnDate));
        arrivalModal.show();
        
        const rentalId = data.id;
        fetch(`get_busy_dates.php?bike_id=${data.bike_id}&exclude_id=${rentalId}`)
            .then(res => res.json())
            .then(bookingData => {
                initPickupCalendar(bookingData);
                initReturnCalendar();
            })
            .catch(err => {
                console.error('Failed to load busy dates:', err);
                initPickupCalendar({ raw: [] });
                initReturnCalendar();
            });
    }

    function cancelReservation(id) {
        Swal.fire({ title: 'Cancel Reservation?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', background: '#161616', color: '#fff' })
            .then((res) => { if (res.isConfirmed) window.location.href = `update_reservation.php?action=cancel&id=${id}`; });
    }

    function setPreviewSource(previewId, src) {
        const preview = document.getElementById(previewId);
        if (!preview) return;
        if (src) {
            preview.src = src;
            preview.classList.remove('d-none');
        } else {
            preview.src = '';
            preview.classList.add('d-none');
        }
    }

    function bindImagePreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;

        input.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) {
                setPreviewSource(previewId, '');
                return;
            }

            const lower = file.name.toLowerCase();
            const valid = file.type === 'image/jpeg' || lower.endsWith('.jpg') || lower.endsWith('.jpeg');
            if (!valid) {
                Swal.fire({
                    title: 'INVALID FILE',
                    text: 'Please upload JPG or JPEG files only.',
                    icon: 'warning',
                    background: '#161616',
                    color: '#fff'
                });
                this.value = '';
                setPreviewSource(previewId, '');
                return;
            }

            setPreviewSource(previewId, URL.createObjectURL(file));
        });

        preview.addEventListener('click', function() {
            if (this.src) window.open(this.src, '_blank');
        });
    }
    </script>
</body>
</html>




