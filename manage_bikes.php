<?php
session_start();
include 'db_connect.php';

// Security: Admin Only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// --- LOGIC: REGISTER NEW UNIT ---
if (isset($_POST['register_bike'])) {
    $model = mysqli_real_escape_string($conn, $_POST['model_name']);
    $plate = mysqli_real_escape_string($conn, $_POST['plate_number']);
    $rate = floatval($_POST['rental_rate']); 
    $brand = mysqli_real_escape_string($conn, $_POST['brand']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);

    // Validation: At least 3 letters and 3 numbers in any order
    if (!preg_match('/(?=(.*[A-Za-z]){3})(?=(.*\d){3})/', $plate)) {
        $error_msg = "Plate number must contain at least 3 letters and 3 numbers.";
    } elseif ($rate <= 0) {
        $error_msg = "Rental rate must be greater than 0.";
    } else {
        $checkPlate = $conn->query("SELECT id FROM bikes WHERE plate_number = '$plate'");
        
        if ($checkPlate->num_rows > 0) {
            $error_msg = "Plate number $plate is already registered!";
        } else {
            $query = "INSERT INTO bikes (model_name, plate_number, rental_rate, brand, category, status) 
                      VALUES ('$model', '$plate', '$rate', '$brand', '$category', 'available')";
            
            if ($conn->query($query)) {
                header("Location: manage_bikes.php?status=success");
                exit();
            }
        }
    }
}

// --- LOGIC: UPDATE EXISTING UNIT ---
if (isset($_POST['update_bike'])) {
    $id = intval($_POST['bike_id']);
    $model = mysqli_real_escape_string($conn, $_POST['model_name']);
    $plate = mysqli_real_escape_string($conn, $_POST['plate_number']);
    $rate = floatval($_POST['rental_rate']);
    $brand = mysqli_real_escape_string($conn, $_POST['brand']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);

    if (!preg_match('/(?=(.*[A-Za-z]){3})(?=(.*\d){3})/', $plate)) {
        $error_msg = "Plate number must contain at least 3 letters and 3 numbers.";
    } elseif ($rate <= 0) {
        $error_msg = "Rental rate must be greater than 0.";
    } else {
        $checkStatus = $conn->query("SELECT status FROM bikes WHERE id=$id")->fetch_assoc();
        if ($checkStatus['status'] !== 'rented') {
            $query = "UPDATE bikes SET model_name='$model', plate_number='$plate', rental_rate='$rate', brand='$brand', category='$category' WHERE id=$id";
            $conn->query($query);
        }
        header("Location: manage_bikes.php?status=updated");
        exit();
    }
}

// --- LOGIC: TOGGLE MAINTENANCE ---
if (isset($_GET['maintenance'])) {
    $id = intval($_GET['maintenance']);
    $current = $_GET['current'];
    $reason = isset($_GET['reason']) ? mysqli_real_escape_string($conn, $_GET['reason']) : '';
    
    if ($current !== 'rented') {
        if ($current == 'maintenance') {
            // Returning to available: clear the notes
            $conn->query("UPDATE bikes SET status='available', maintenance_notes=NULL WHERE id=$id");
        } else {
            // Sending to maintenance: save the reason
            $conn->query("UPDATE bikes SET status='maintenance', maintenance_notes='$reason' WHERE id=$id");
        }
    }
    header("Location: manage_bikes.php");
    exit();
}

// --- LOGIC: DELETE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Check if it's currently rented
    $checkStatus = $conn->query("SELECT status FROM bikes WHERE id=$id")->fetch_assoc();
    
    if ($checkStatus && $checkStatus['status'] !== 'rented') {
        // Block delete if rental history exists to prevent data loss
        $cnt = $conn->query("SELECT COUNT(*) as c FROM rentals WHERE bike_id=$id")->fetch_assoc();
        if ($cnt && (int)$cnt['c'] > 0) {
            header("Location: manage_bikes.php?error=has_rentals");
            exit();
        }
        $conn->query("DELETE FROM bikes WHERE id=$id");
    }
    header("Location: manage_bikes.php");
    exit();
}

$bikes = $conn->query("SELECT * FROM bikes ORDER BY id DESC");
if (isset($_GET['error']) && $_GET['error'] === 'has_rentals') {
    $error_msg = "Cannot delete this unit because rental history exists. Mark it as maintenance instead.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Fleet Command</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
}

    body {
        /* This line handles the background */
        background: var(--rk-dark);
        color: #fff;
        margin: 0;
        font-family: \"Inter\", sans-serif; color: #fff; margin: 0; display: flex; 
        min-height: 100vh;
        background-attachment: fixed; /* This keeps the pattern static while scrolling */
    }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
.text-muted { color: var(--rk-muted) !important; } 
        label.text-muted { color: #e0e0e0 !important; font-weight: 600; } 
        ::placeholder { color: #666 !important; opacity: 1; } 

        .main-content { flex-grow: 1; padding: 40px; width: calc(100% - var(--sidebar-w)); }
        
        .glass-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; overflow: hidden; backdrop-filter: blur(10px); }

        .custom-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .custom-table th { padding: 20px; font-family: 'Orbitron'; font-size: 0.7rem; color: var(--rk-red); border-bottom: 1px solid #2e2e2e; text-transform: uppercase; letter-spacing: 1px; background: #121212; }
        .bike-entry td { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.08); vertical-align: middle; color: #eee; }
        .bike-entry:hover td { background: rgba(255, 77, 77, 0.02); }

        .cat-tag { font-size: 0.55rem; background: rgba(255, 255, 255, 0.08); padding: 2px 8px; border-radius: 4px; color: #fff; text-transform: uppercase; margin-left: 10px; border: 1px solid rgba(255,255,255,0.2); }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 8px; }
        .available { color: #00ff88; } .available .status-dot { background: #00ff88; box-shadow: 0 0 10px #00ff88; }
        .maintenance { color: #ffbb00; } .maintenance .status-dot { background: #ffbb00; box-shadow: 0 0 10px #ffbb00; }
        .rented { color: var(--rk-red); } .rented .status-dot { background: var(--rk-red); box-shadow: 0 0 10px var(--rk-red); }

        .action-btn { width: 35px; height: 35px; border-radius: 8px; background: #111; border: 1px solid #333; color: #999; transition: 0.3s; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-right: 5px; cursor: pointer; outline: none; }
        .action-btn:hover { border-color: var(--rk-red); color: var(--rk-red); background: rgba(255,77,77,0.1); }
        
        .modal-content { background: #0a0a0a; border: 1px solid var(--rk-red); color: #fff; border-radius: 20px; }
        .form-control, .form-select { background: #111 !important; border: 1px solid #444 !important; color: #fff !important; padding: 12px; }
        .form-control:focus, .form-select:focus { border-color: var(--rk-red) !important; box-shadow: none; }

        /* --- SWEETALERT DROPDOWN VISIBILITY FIX --- */
        .swal2-select {
            background-color: #1a1a1a !important;
            color: #ffffff !important;
            border: 1px solid #444 !important;
        }
        .swal2-select option {
            background-color: #1a1a1a !important;
            color: #ffffff !important;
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
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }</style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<?php if(isset($error_msg)): ?>
<script>
    Swal.fire({
        title: 'ERROR',
        text: '<?php echo $error_msg; ?>',
        icon: 'error',
        background: '#0f0f0f',
        color: '#fff',
        confirmButtonColor: '#ff4d4d'
    });
</script>
<?php endif; ?>

<?php if(isset($_GET['status']) && $_GET['status'] == 'updated'): ?>
<script>
    Swal.fire({
        title: 'UNIT UPDATED',
        text: 'Unit details have been successfully modified.',
        icon: 'success',
        background: '#0f0f0f',
        color: '#fff',
        confirmButtonColor: '#ff4d4d',
        timer: 2000
    });
</script>
<?php endif; ?>

<main class="main-content">
    <div class="d-flex justify-content-between align-items-end mb-5">
        <div>
            <h2 class="fw-bold mb-0 text-white" style="font-family: 'Orbitron'; letter-spacing: 2px;">BIKES <span class="text-danger">INVENTORY</span></h2>
            <p class="text-muted small">Manage your unit details and operational status</p>
        </div>
        <button class="btn btn-danger px-4 py-2" data-bs-toggle="modal" data-bs-target="#bikeModal" style="font-family: 'Orbitron'; font-size: 0.8rem;">
            <i class="fa fa-plus me-2"></i> REGISTER UNIT
        </button>
    </div>

    <div class="glass-card">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Bike Details</th>
                    <th>Plate Number</th>
                    <th>Rate / Day</th>
                    <th>Availability</th>
                    <th class="text-end">Command</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $bikes->fetch_assoc()): 
                    $status = strtolower($row['status'] ?? 'available');
                ?>
                <tr class="bike-entry">
                    <td>
                        <div class="d-flex align-items-center">
                            <span class="fw-bold text-white"><?php echo $row['model_name']; ?></span>
                            <span class="cat-tag"><?php echo $row['category']; ?></span>
                        </div>
                        <small class="text-muted text-uppercase" style="font-size: 0.65rem; font-weight: 600;"><?php echo $row['brand']; ?></small>
                    </td>
                    <td><span style="font-family: 'Orbitron'; font-size: 0.75rem; color: #ccc;"><?php echo $row['plate_number']; ?></span></td>
                    <td class="text-success fw-bold currency-safe">&#8369;<?php echo number_format($row['rental_rate'], 2); ?></td>
                    <td>
                        <span class="<?php echo $status; ?>">
                            <span class="status-dot"></span><?php echo ucfirst($status); ?>
                        </span>

                        <?php if ($status === 'maintenance' && !empty($row['maintenance_notes'])): ?>
    <div style="font-size: 0.6rem; color: #ffbb00; margin-top: 2px;">
        <i class="fa fa-screwdriver-wrench me-1"></i><em><?php echo htmlspecialchars($row['maintenance_notes']); ?></em>
    </div>
<?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php if ($status === 'rented'): ?>
                            <span class="action-btn" style="opacity: 0.2; cursor: not-allowed;" title="Cannot modify while rented"><i class="fa fa-tools"></i></span>
                            <span class="action-btn" style="opacity: 0.2; cursor: not-allowed;" title="Cannot edit while rented"><i class="fa fa-pen"></i></span>
                            <span class="action-btn" style="opacity: 0.2; cursor: not-allowed;" title="Cannot delete while rented"><i class="fa fa-trash"></i></span>
                        <?php else: ?>
                            <button onclick="confirmMaintenance(<?php echo $row['id']; ?>, '<?php echo $row['status']; ?>')" class="action-btn" title="Toggle Maintenance"><i class="fa fa-tools"></i></button>
                            <button class="action-btn" onclick='editBike(<?php echo json_encode($row); ?>)' title="Edit Details"><i class="fa fa-pen"></i></button>
                            <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="action-btn" title="Delete Unit"><i class="fa fa-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>

<div class="modal fade" id="bikeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold" id="modalTitle" style="font-family: 'Orbitron';">REGISTER <span class="text-danger">UNIT</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="manage_bikes.php" method="POST" id="bikeForm">
                <input type="hidden" name="bike_id" id="bike_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted mb-1 text-uppercase">Brand</label>
                            <input type="text" name="brand" id="brand" class="form-control" placeholder="Yamaha" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted mb-1 text-uppercase">Category</label>
                            <select name="category" id="category" class="form-select">
                                <option value="Sportbike">Sportbike</option>
                                <option value="Scooter">Scooter</option>
                                <option value="Naked">Naked</option>
                                <option value="Adventure">Adventure</option>
                                <option value="Cruiser">Cruiser</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="small text-muted mb-1 text-uppercase">Model Name</label>
                        <input type="text" name="model_name" id="model_name" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted mb-1 text-uppercase">Plate Number</label>
                            <input type="text" name="plate_number" id="plate_number" class="form-control" 
                                   oninput="this.value = this.value.toUpperCase()" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted mb-1 text-uppercase">Rate / Day</label>
                            <input type="number" step="0.01" min="0.01" name="rental_rate" id="rental_rate" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" name="register_bike" id="submitBtn" class="btn btn-danger w-100 py-3 fw-bold" style="font-family: 'Orbitron';">SAVE UNIT</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Uppercase script for Plate Number
    document.getElementById('plate_number').addEventListener('input', function (e) {
        this.value = this.value.toUpperCase();
    });

function confirmMaintenance(id, currentStatus) {
    if (currentStatus === 'maintenance') {
        // If already in maintenance, toggle back to available
        Swal.fire({
            title: 'RETURN TO SERVICE?',
            text: 'This unit will be marked as available for rent.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ff4d4d',
            background: '#0f0f0f',
            color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `manage_bikes.php?maintenance=${id}&current=${currentStatus}`;
            }
        });
    } else {
        // If setting to maintenance, ask for the reason
        Swal.fire({
            title: 'SET TO MAINTENANCE',
            input: 'select',
            inputOptions: {
                'Routine Checkup': 'Routine Checkup',
                'Engine Repair': 'Engine Repair',
                'Tire Replacement': 'Tire Replacement',
                'General Cleaning': 'General Cleaning',
                'Other': 'Other'
            },
            inputPlaceholder: 'Select reason...',
            showCancelButton: true,
            confirmButtonColor: '#ff4d4d',
            cancelButtonColor: '#1a1a1a',
            background: '#0f0f0f',
            color: '#fff',
            confirmButtonText: 'PROCEED',
            preConfirm: (value) => {
                if (!value) {
                    Swal.showValidationMessage('Please select a reason');
                }
                return value;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `manage_bikes.php?maintenance=${id}&current=${currentStatus}&reason=${encodeURIComponent(result.value)}`;
            }
        });
    }
}

    function confirmDelete(id) {
        Swal.fire({
            title: 'DELETE UNIT?',
            text: "This unit will be permanently deleted from the system.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff4d4d',
            cancelButtonColor: '#1a1a1a',
            confirmButtonText: 'DELETE',
            cancelButtonText: 'CANCEL',
            background: '#0f0f0f',
            color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `manage_bikes.php?delete=${id}`;
            }
        });
    }

    function editBike(bike) {
        document.getElementById('modalTitle').innerHTML = "EDIT <span class='text-danger'>UNIT</span>";
        document.getElementById('submitBtn').name = "update_bike";
        document.getElementById('bike_id').value = bike.id;
        document.getElementById('brand').value = bike.brand;
        document.getElementById('category').value = bike.category;
        document.getElementById('model_name').value = bike.model_name;
        document.getElementById('plate_number').value = bike.plate_number;
        document.getElementById('rental_rate').value = bike.rental_rate;
        new bootstrap.Modal(document.getElementById('bikeModal')).show();
    }
    
    document.getElementById('bikeModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('bikeForm').reset();
        document.getElementById('modalTitle').innerHTML = "REGISTER <span class='text-danger'>UNIT</span>";
        document.getElementById('submitBtn').name = "register_bike";
    });
</script>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>













