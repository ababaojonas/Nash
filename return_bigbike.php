<?php
session_start();
include 'db_connect.php';

// Set Timezone to Philippines
date_default_timezone_set('Asia/Manila');

// Security: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$status_script = "";
$user_role = $_SESSION['role'] ?? 'staff'; 

// --- HANDLE THE RETURN LOGIC ---
if (isset($_POST['return_bike'])) {
    $rental_id = intval($_POST['rental_id']);
    $bike_id = intval($_POST['bike_id']);
    $late_fee = floatval($_POST['late_fee'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $nowTs = strtotime($now);

    $due_stmt = $conn->prepare("SELECT end_date FROM rentals WHERE id = ? AND status = 'active'");
    $due_stmt->bind_param("i", $rental_id);
    $due_stmt->execute();
    $due_row = $due_stmt->get_result()->fetch_assoc();
    $due_stmt->close();

    if (!$due_row) {
        $status_script = "Swal.fire({ title: 'ERROR', text: 'Active rental not found.', icon: 'error', background: '#0a0a0a', color: '#fff' });";
    } else {
        $dueDateTs = strtotime($due_row['end_date']);
    if ($dueDateTs > $nowTs) {
        $status_script = "Swal.fire({ title: 'RETURN BLOCKED', text: 'This unit can only be returned on or after its designated return schedule.', icon: 'warning', background: '#0a0a0a', color: '#fff', confirmButtonColor: '#ff4d4d' });";
    } else {
        $conn->begin_transaction();
        try {
            $stmt1 = $conn->prepare("UPDATE rentals SET status='returned', late_fee=?, end_date=? WHERE id=?");
            $stmt1->bind_param("dsi", $late_fee, $now, $rental_id);
            $stmt1->execute();

            $stmt2 = $conn->prepare("UPDATE bikes SET status='available' WHERE id=?");
            $stmt2->bind_param("i", $bike_id);
            $stmt2->execute();

            $conn->commit();

            $msg = ($late_fee > 0) ? "Returned with \u{20B1}" . number_format($late_fee, 2) . " late charges collected." : "Unit is now available in inventory.";
            $status_script = "Swal.fire({
                title: 'RETURNED!',
                text: '$msg',
                icon: 'success',
                background: '#0a0a0a',
                color: '#fff',
                confirmButtonColor: '#ff4d4d'
            });";
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = addslashes($e->getMessage());
            $status_script = "Swal.fire({ title: 'ERROR', text: 'Transaction failed: $error_msg', icon: 'error', background: '#0a0a0a', color: '#fff' });";
        }
    }
    }
}

// --- FETCH ACTIVE RENTALS ---
$active_rentals = $conn->query("SELECT r.*, b.brand, b.model_name, b.plate_number 
                                FROM rentals r 
                                JOIN bikes b ON r.bike_id = b.id 
                                WHERE r.status='active'
                                ORDER BY r.end_date ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Return Station</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --glass: rgba(20, 20, 20, 0.78);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
        }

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

        body {
            background: var(--rk-dark);
            color: #fff;
            margin: 0;
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif;
            min-height: 100vh;
            background-attachment: fixed;
        }

        .main-content { width: 100%; padding: 0 40px 40px; min-height: 100vh; }
        @media (max-width: 991px) {
            .main-content { padding: 24px; }
        }

        .glass-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; padding: 25px; backdrop-filter: blur(10px); transition: 0.3s; height: 100%; }
        .glass-card:hover { border-color: var(--rk-red); transform: translateY(-5px); }
        .bike-brand { color: var(--rk-red); font-family: "Orbitron"; font-size: 0.7rem; letter-spacing: 1.5px; }
        .plate-badge { font-family: "Orbitron"; font-size: 0.7rem; color: #fff; background: rgba(255, 77, 77, 0.2); border: 1px solid var(--rk-red); padding: 2px 10px; border-radius: 4px; }
        .renter-box { background: rgba(255,255,255,0.08); border-radius: 12px; padding: 15px; margin: 15px 0; border-left: 3px solid var(--rk-red); }
        .fee-warning { color: #ffca2c; font-weight: bold; font-family: "Orbitron"; font-size: 0.8rem; margin-top: 10px; display: block; }
        .collateral-box { background: rgba(0,0,0,0.45); border: 1px dashed #7a7a7a; border-radius: 8px; padding: 10px; margin-top: 10px; }
        .collateral-box .text-info { color: #7bdcff !important; }
        .collateral-box .text-white-50 { color: rgba(255,255,255,0.78) !important; }
    </style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold mb-0" style="font-family: 'Orbitron'; letter-spacing: 2px;">RETURN <span class="text-danger">STATION</span></h2>
            <p style="color: rgba(255,255,255,0.6); font-size: 0.85rem;">Currently out: <b><?php echo $active_rentals->num_rows; ?> Units</b></p>
        </div>
        <div class="text-end">
             <small class="text-white-50 text-uppercase d-block" style="letter-spacing: 2px; font-size: 0.7rem;">Today</small>
             <span class="fw-bold text-white" style="font-family: 'Orbitron';"><?php echo date('M d, Y'); ?></span>
        </div>
    </div>

    <div class="row g-4">
        <?php if($active_rentals && $active_rentals->num_rows > 0): ?>
            <?php while($row = $active_rentals->fetch_assoc()): 
                $end_date_ts = strtotime($row['end_date']);
                $current_time = time();
                $can_return_now = $current_time >= $end_date_ts;
                
                $grace_period_seconds = 30 * 60; 
                $late_hours = 0;
                $calculated_fee = 0;

                if ($current_time > ($end_date_ts + $grace_period_seconds)) {
                    $diff_seconds = $current_time - $end_date_ts;
                    $late_hours = ceil($diff_seconds / 3600);
                    $calculated_fee = $late_hours * 200; 
                }
                
                $collateral_str = ($row['deposit_type'] ?? 'N/A') . ": " . ($row['deposit_details'] ?? 'None');
                $customer_display = $row['customer_name'] ?? 'UNKNOWN CUSTOMER';
            ?>
            <div class="col-xl-4 col-md-6">
                <div class="glass-card d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <i class="fa fa-motorcycle fa-2x text-danger opacity-75"></i>
                        <span class="plate-badge"><?php echo htmlspecialchars($row['plate_number']); ?></span>
                    </div>
                    <div class="mb-3">
                        <span class="bike-brand text-uppercase"><?php echo htmlspecialchars($row['brand']); ?></span>
                        <h5 class="fw-bold mb-0 text-white" style="font-family: 'Orbitron';"><?php echo htmlspecialchars($row['model_name']); ?></h5>
                    </div>
                    <div class="renter-box">
                        <small class="text-danger d-block text-uppercase fw-bold mb-1" style="font-size: 0.6rem;">Renter</small>
                        <span class="fw-bold text-white" style="font-size: 1.1rem;"><?php echo strtoupper(htmlspecialchars($customer_display)); ?></span>
                        
                        <div class="collateral-box">
                            <small class="text-white-50 d-block" style="font-size: 0.6rem; letter-spacing: 1px;">COLLATERAL TO RETURN:</small>
                            <span class="text-info fw-bold small"><i class="fa fa-shield-alt me-1"></i> <?php echo htmlspecialchars($collateral_str); ?></span>
                        </div>

                        <div class="mt-2 pt-2 border-top border-secondary">
                            <small class="d-block text-white-50"><i class="fa fa-clock me-1 text-danger"></i> Due: <?php echo date("M d, g:i A", $end_date_ts); ?></small>
                            <?php if($calculated_fee > 0): ?>
                                <span class="fee-warning">
                                    <i class="fa fa-exclamation-triangle me-1"></i> LATE FEE: &#8369;<?php echo number_format($calculated_fee, 2); ?>
                                    <br><small style="font-size: 0.6rem; color: #fff;">(<?php echo $late_hours; ?> HOUR/S LATE)</small>
                                </span>
                            <?php else: ?>
                                <span class="text-success small fw-bold d-block mt-2"><i class="fa fa-check-circle me-1"></i> STATUS: ON TIME</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <form id="form_<?php echo $row['id']; ?>" method="POST" class="mt-auto">
                        <input type="hidden" name="rental_id" value="<?php echo $row['id']; ?>">
                        <input type="hidden" name="bike_id" value="<?php echo $row['bike_id']; ?>">
                        <input type="hidden" name="late_fee" value="<?php echo $calculated_fee; ?>">
                        <input type="hidden" name="return_bike" value="1">
                        <button type="button" class="btn btn-outline-danger w-100 fw-bold py-2 <?php echo $can_return_now ? '' : 'disabled'; ?>" onclick="confirmReturn(<?php echo $row['id']; ?>, '<?php echo addslashes($row['brand'] . ' ' . $row['model_name']); ?>', <?php echo $calculated_fee; ?>, '<?php echo addslashes($collateral_str); ?>', <?php echo $can_return_now ? 'true' : 'false'; ?>)">RECEIVE UNIT</button>
                    </form>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="glass-card p-5">
                    <i class="fa fa-check-double fa-3x text-success mb-3 opacity-50"></i>
                    <h5 class="text-light" style="font-family: 'Orbitron';">NO ACTIVE RENTALS</h5>
                    <p class="text-white-50">All bikes are currently in the shop or available for rent.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function confirmReturn(rentalId, bikeInfo, fee, collateral, isDueToday) {
    if (!isDueToday) {
        Swal.fire({
            title: 'RETURN BLOCKED',
            text: 'This unit can only be returned on or after its designated return schedule.',
            icon: 'warning',
            background: '#0a0a0a',
            color: '#fff',
            confirmButtonColor: '#ff4d4d'
        });
        return;
    }
    let title = 'VERIFY RETURN?';
    let icon = 'warning';
    let btnText = 'CONFIRM RETURN';
    
    let htmlContent = `<div style="text-align: left; font-family: 'Inter', sans-serif;">
                        <p>Confirming that <b>${bikeInfo}</b> has been inspected and is ready for inventory.</p>
                        <div class="p-2 mb-3" style="background: rgba(13, 202, 240, 0.1); border: 1px solid #0dcaf0; border-radius:8px;">
                            <small class="text-info d-block fw-bold">REMINDER: RETURN COLLATERAL</small>
                            <span class="text-white small">${collateral}</span>
                        </div>`;

    if(fee > 0) {
        title = '?? PENALTY DETECTED';
        icon = 'error';
        btnText = 'FEE COLLECTED & RETURN';
        htmlContent += `
        <div style="background: rgba(255, 77, 77, 0.15); border-left: 4px solid #ff4d4d; padding: 15px; margin-top: 15px;">
            <span style="color: #ff4d4d; font-weight: bold; font-family: 'Orbitron'; font-size: 0.95rem;">
                LATE FEE: \u20B1${fee.toLocaleString(undefined, {minimumFractionDigits: 2})}
            </span>
            <p style="margin-bottom: 0; font-size: 0.85rem; color: #fff; margin-top: 5px;">
                Collect penalty payment before clicking confirm.
            </p>
        </div>`;
    }

    htmlContent += `</div>`;

    Swal.fire({
        title: title,
        html: htmlContent,
        icon: icon,
        background: '#0a0a0a',
        color: '#fff',
        showCancelButton: true,
        confirmButtonColor: '#ff4d4d',
        cancelButtonColor: '#333',
        confirmButtonText: btnText,
        cancelButtonText: 'CANCEL'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('form_' + rentalId).submit();
        }
    });
}

<?php echo $status_script; ?>
</script>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>

















