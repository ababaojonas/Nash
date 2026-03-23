<?php
session_start();
include 'db_connect.php';

// Security: Admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$status_script = "";
$edit_mode = false;
$edit_data = ['id' => '', 'full_name' => '', 'username' => '', 'email' => ''];

// --- 1. HANDLE FETCH STAFF FOR EDIT ---
if (isset($_GET['edit_id'])) {
    $edit_mode = true;
    $e_id = intval($_GET['edit_id']);
    $stmt = $conn->prepare("SELECT id, full_name, username, email FROM users WHERE id=? AND role='staff'");
    $stmt->bind_param("i", $e_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $edit_data = $res->fetch_assoc();
    }
}

// --- 2. HANDLE DELETE STAFF ---
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    if ($id === $_SESSION['user_id']) {
        $status_script = "Swal.fire({ title: 'RESTRICTED', text: 'You cannot delete your own account.', icon: 'warning', background: '#0a0a0a', color: '#fff' });";
    } else {
        $conn->begin_transaction();
        try {
            $reassign_to = intval($_SESSION['user_id']);
            $stmt1 = $conn->prepare("UPDATE rentals SET processed_by = ? WHERE processed_by = ?");
            $stmt1->bind_param("ii", $reassign_to, $id);
            $stmt1->execute();

            $stmt2 = $conn->prepare("DELETE FROM users WHERE id=? AND role='staff'");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();

            $conn->commit();
            $status_script = "Swal.fire({ title: 'DELETE SUCCESSFUL!', text: 'Personnel access revoked and records reassigned.', icon: 'success', background: '#0a0a0a', color: '#fff', confirmButtonColor: '#ff4d4d' });";
        } catch (Exception $e) {
            $conn->rollback();
            $status_script = "Swal.fire({ title: 'ERROR', text: 'Cannot delete: Staff has linked rental history.', icon: 'error', background: '#0a0a0a', color: '#fff' });";
        }
    }
}

// --- 3. HANDLE STAFF REGISTRATION OR UPDATE ---
if (isset($_POST['save_staff'])) {
    $fullname = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $staff_id = $_POST['staff_id']; 

    if ($edit_mode && !empty($staff_id)) {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE (email=? OR username=?) AND id != ?");
        $checkStmt->bind_param("ssi", $email, $username, $staff_id);
        $checkStmt->execute();
        $res = $checkStmt->get_result();

        if ($res->num_rows > 0) {
            $status_script = "Swal.fire({ title: 'CONFLICT', text: 'Username or Email is already taken by another user.', icon: 'error', background: '#0a0a0a', color: '#fff' });";
        } else {
            $upd = $conn->prepare("UPDATE users SET full_name=?, username=?, email=? WHERE id=? AND role='staff'");
            $upd->bind_param("sssi", $fullname, $username, $email, $staff_id);
            if ($upd->execute()) {
                $status_script = "Swal.fire({ title: 'SYNCHRONIZED', text: 'Identity updated.', icon: 'success', background: '#0a0a0a', color: '#fff' }).then(() => { window.location.href='register_staff.php'; });";
            }
        }
    } else {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email=? OR username=?");
        $checkStmt->bind_param("ss", $email, $username);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $status_script = "Swal.fire({ title: 'CONFLICT', text: 'Identity already exists (Username or Email).', icon: 'error', background: '#0a0a0a', color: '#fff' });";
        } else {
            $pass = $_POST['password'];
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $insStmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, 'staff')");
            $insStmt->bind_param("ssss", $fullname, $username, $email, $hashed);
            if ($insStmt->execute()) {
                $status_script = "Swal.fire({ title: 'AUTHORIZED', text: 'New staff member registered.', icon: 'success', background: '#0a0a0a', color: '#fff' });";
            }
        }
    }
}

$staff_members = $conn->query("SELECT * FROM users WHERE role='staff' ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Staff Management</title>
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
        background: var(--rk-dark);
        color: #fff;
        margin: 0;
        min-height: 100vh;
        background-attachment: fixed;
    }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
        .main-content { width: 100%; padding: 0 40px 40px; }
        @media (max-width: 991px) {
            .main-content { padding: 24px; }
        }
        .glass-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; padding: 25px; backdrop-filter: blur(15px); }
        
        .form-control { background: rgba(0, 0, 0, 0.62) !important; border: 1px solid #666 !important; color: #ffffff !important; font-size: 0.95rem; }
        .form-control:focus { border-color: var(--rk-red) !important; box-shadow: 0 0 10px rgba(255,77,77,0.3); }
        .form-control::placeholder { color: rgba(255,255,255,0.65) !important; }
        
        label, p, h2, h6, div, span, td, th { color: #ffffff !important; }
        .text-danger-custom { color: var(--rk-red) !important; font-family: 'Orbitron'; font-size: 0.75rem; }
        .text-muted-custom { color: var(--rk-muted) !important; font-size: 0.85rem; }

        .custom-table th { padding: 15px 20px; font-family: 'Orbitron'; font-size: 0.75rem; color: var(--rk-red) !important; border-bottom: 2px solid #2c2c2c; text-transform: uppercase; background: #121212; position: sticky; top: 0; z-index: 5; }
        .custom-table td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .custom-table tbody tr:nth-child(even) { background: rgba(255,255,255,0.02); }
        .custom-table tbody tr:hover { background: rgba(255, 77, 77, 0.08); }
        
        .hover-red:hover { color: var(--rk-red) !important; transform: scale(1.2); transition: 0.2s; cursor: pointer; }
        .btn-cancel { border: 1px solid #666; color: #eee !important; transition: 0.3s; margin-top: 10px; text-decoration: none; display: block; text-align: center; font-family: 'Orbitron'; font-size: 0.75rem; }
        .input-group-text { background: rgba(0, 0, 0, 0.62); border: 1px solid #666; color: #fff; cursor: pointer; }
        
        /* Sticky Header and Scrollbar */
        .sticky-top-header { position: sticky; top: 0; background: var(--rk-dark); z-index: 10; padding-bottom: 10px; }
        .table-container { max-height: 60vh; overflow-y: auto; }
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
        .register-staff-page .staff-form,
        .register-staff-page .staff-form label,
        .register-staff-page .staff-form input,
        .register-staff-page .staff-form .form-control,
        .register-staff-page .staff-form .input-group-text {
            font-family: "Arial", sans-serif !important;
        }
        .register-staff-page .staff-table td:nth-child(2) {
            font-family: "Arial", sans-serif !important;
        }
        .register-staff-page .staff-table .text-danger-custom {
            font-family: "Orbitron", serif !important;
            font-weight: 700;
        }
    </style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body class="register-staff-page">

<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="mb-4 sticky-top-header">
        <h2 class="fw-bold mb-0" style="font-family: 'Orbitron'; letter-spacing: 2px;">STAFF <span style="color: var(--rk-red) !important;">REGISTRY</span></h2>
        <p class="text-muted-custom">Manage employee access and authorization credentials</p>
    </div>

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="glass-card">
                <h6 class="fw-bold mb-4" style="font-family: 'Orbitron'; color: var(--rk-red) !important;">
                    <?php echo $edit_mode ? 'UPDATE IDENTITY' : 'AUTHORIZE NEW'; ?>
                </h6>
                <form method="POST" class="staff-form">
                    <input type="hidden" name="staff_id" value="<?php echo $edit_data['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="small text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($edit_data['full_name']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="small text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">Username</label>
                        <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($edit_data['username']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="small text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($edit_data['email']); ?>" required>
                    </div>

                    <?php if(!$edit_mode): ?>
                    <div class="mb-4">
                        <label class="small text-uppercase fw-bold mb-1" style="font-size: 0.7rem;">System Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="passwordField" class="form-control" placeholder="Enter system password" required>
                            <span class="input-group-text" onclick="togglePassword()">
                                <i class="fa fa-eye" id="toggleIcon"></i>
                            </span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="mb-4">
                        <p style="color: #aaa !important; font-size: 0.8rem; font-style: italic;">Passwords are managed exclusively by the staff user.</p>
                    </div>
                    <?php endif; ?>

                    <button type="submit" name="save_staff" class="btn btn-danger w-100 fw-bold py-2" style="font-family: 'Orbitron';">
                        <?php echo $edit_mode ? 'SAVE CHANGES' : 'AUTHORIZE STAFF'; ?>
                    </button>
                    
                    <?php if($edit_mode): ?>
                        <a href="register_staff.php" class="btn btn-cancel w-100 fw-bold py-2">CANCEL EDIT</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="glass-card p-0 overflow-hidden table-container">
                <table class="custom-table w-100 staff-table">
                    <thead>
                        <tr>
                            <th>Personnel Info</th>
                            <th>Contact</th>
                            <th class="text-center">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($staff_members->num_rows > 0): ?>
                            <?php while($row = $staff_members->fetch_assoc()): ?>
                            <tr class="align-middle">
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                    <div class="text-danger-custom">@<?php echo htmlspecialchars($row['username']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td class="text-center">
                                    <a href="register_staff.php?edit_id=<?php echo $row['id']; ?>" class="me-3">
                                        <i class="fa fa-edit hover-red" style="color: #4da3ff !important;"></i>
                                    </a>
                                    <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-link p-0">
                                        <i class="fa fa-trash-alt hover-red" style="color: var(--rk-red) !important;"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center py-5">No staff personnel registered.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
function togglePassword() {
    const field = document.getElementById("passwordField");
    const icon = document.getElementById("toggleIcon");
    if (field.type === "password") {
        field.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        field.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}

function confirmDelete(id) {
    Swal.fire({
        title: 'REVOKE ACCESS?',
        text: "This personnel member will be removed from system registry.",
        icon: 'warning',
        background: '#0a0a0a',
        color: '#fff',
        showCancelButton: true,
        confirmButtonColor: '#ff4d4d',
        confirmButtonText: 'DELETE'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = "register_staff.php?delete_id=" + id;
    });
}

<?php echo $status_script; ?>
</script>
</body>
</html>

















