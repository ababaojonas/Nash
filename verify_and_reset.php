<?php
session_start();

// Reset verification state on fresh GET request to force code entry
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    unset($_SESSION['verified_identity']);
}

include 'db_connect.php';
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_REQUEST['email']) && !empty($_REQUEST['email'])) {
    $_SESSION['reset_target_email'] = mysqli_real_escape_string($conn, $_REQUEST['email']);
}

$email = $_SESSION['reset_target_email'] ?? '';
$is_verified = isset($_SESSION['verified_identity']) && $_SESSION['verified_identity'] === true;
$js_script = ""; 

// --- LOGIC: VERIFY THE CODE ---
if (isset($_POST['verify_code'])) {
    $code = mysqli_real_escape_string($conn, $_POST['code']);
    $check = $conn->query("SELECT id FROM users WHERE email='$email' AND reset_token='$code'");
    
    if ($check && $check->num_rows > 0) {
        $_SESSION['verified_identity'] = true;
        $is_verified = true;
        $js_script = "Swal.fire({ icon: 'success', title: 'VERIFIED', text: 'Identity confirmed.', background: '#0f0f0f', color: '#fff', confirmButtonColor: '#ff4d4d' });";
    } else {
        $js_script = "Swal.fire({ icon: 'error', title: 'INVALID CODE', text: 'The code is incorrect.', background: '#0f0f0f', color: '#fff' });";
    }
}

// --- LOGIC: RESET THE PASSWORD ---
if (isset($_POST['reset_password'])) {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($new_pass === $confirm_pass && !empty($email)) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $email);
        
        if ($stmt->execute()) {
            unset($_SESSION['verified_identity']);
            unset($_SESSION['reset_target_email']);
            $js_script = "Swal.fire({ icon: 'success', title: 'SUCCESS', text: 'Password updated!', background: '#0f0f0f', color: '#fff' }).then(() => { window.location='login.php'; });";
        }
    } else {
        $js_script = "Swal.fire({ icon: 'warning', title: 'MISMATCH', text: 'Passwords do not match!', background: '#0f0f0f', color: '#fff' });";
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
    <title>Security | RK Rental</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    
    <style>
        body { background: #050505; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; color: #fff; margin:0; }
        .pro-card { background: #0f0f0f; border: 1px solid #222; border-top: 3px solid #ff4d4d; border-radius: 15px; padding: 35px; width: 100%; max-width: 400px; box-shadow: 0 20px 50px rgba(0,0,0,0.8); text-align: center; }
        .title { font-family: 'Orbitron', sans-serif; font-size: 1.2rem; letter-spacing: 2px; margin-bottom: 25px; }
        
        /* Container for password and icon */
        .pass-group { position: relative; margin-bottom: 15px; }
        .form-control { background: #000 !important; border: 1px solid #333 !important; color: #fff !important; padding: 12px; border-radius: 8px; width: 100%; }
        .form-control:focus { border-color: #ff4d4d !important; box-shadow: none !important; }
        
        /* The Eye Icon styling */
        .toggle-pass { position: absolute; right: 15px; top: 15px; color: #555; cursor: pointer; transition: 0.3s; z-login: 10; }
        .toggle-pass:hover { color: #ff4d4d; }

        .btn-action { background: #ff4d4d; border: none; padding: 12px; font-family: 'Orbitron'; color: #fff; width: 100%; border-radius: 8px; font-weight: bold; transition: 0.3s; margin-top: 10px; }
        .btn-action:hover { background: #cc0000; transform: translateY(-1px); }
        .btn-exit { background: transparent; border: 1px solid #333; padding: 10px; font-family: 'Orbitron'; color: #666; width: 100%; border-radius: 8px; font-size: 0.8rem; cursor: pointer; margin-top: 15px; }
        .resend-btn { background:none; border:none; color:#ff4d4d; font-size:0.75rem; font-family:'Orbitron'; cursor:pointer; text-transform:uppercase; }
        hr { opacity: 0.1; margin: 25px 0; }
            :root {
}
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

<div class="pro-card">
    <h2 class="title text-uppercase">RK <span class="text-danger">SYSTEM</span></h2>

    <?php if (!$is_verified): ?>
        <p class="text-muted small mb-4">Verification code sent to:<br><b class="text-white"><?php echo htmlspecialchars($email); ?></b></p>
        
        <form method="POST">
            <input type="text" name="code" class="form-control text-center" placeholder="000000" maxlength="6" style="font-size:1.5rem; letter-spacing:8px; font-family:'Orbitron';" required autofocus>
            <button type="submit" name="verify_code" class="btn btn-action">VERIFY IDENTITY</button>
        </form>

        <form method="POST" class="mt-3">
            <button type="submit" name="resend_code" class="resend-btn">Resend New Code</button>
        </form>

        <hr>
        <button type="button" class="btn-exit" onclick="confirmExit()">BACK TO LOGIN</button>

    <?php else: ?>
        <p class="text-success small mb-4"><i class="fa fa-check-circle me-1"></i> Identity Verified.</p>
        
        <form method="POST">
            <div class="pass-group">
                <input type="password" name="new_password" id="new_password" class="form-control" placeholder="New Password" required minlength="6">
                <i class="fa fa-eye toggle-pass" onclick="toggleVisibility('new_password', this)"></i>
            </div>
            
            <div class="pass-group">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm Password" required minlength="6">
                <i class="fa fa-eye toggle-pass" onclick="toggleVisibility('confirm_password', this)"></i>
            </div>
            
            <button type="submit" name="reset_password" class="btn btn-action">UPDATE PASSWORD</button>
            <button type="button" class="btn-exit" onclick="confirmExit()">CANCEL</button>
        </form>
    <?php endif; ?>
</div>

<script>
    // Logic to toggle password visibility
    function toggleVisibility(inputId, icon) {
        const input = document.getElementById(inputId);
        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = "password";
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    function confirmExit() {
        Swal.fire({
            title: 'Are you sure?',
            text: "Your session will be cleared.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff4d4d',
            cancelButtonColor: '#333',
            confirmButtonText: 'Yes, Exit',
            background: '#0f0f0f',
            color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'login.php';
            }
        });
    }
    <?php echo $js_script; ?>
</script>
</body>
</html>












