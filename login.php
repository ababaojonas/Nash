<?php
session_start();
include 'db_connect.php';

$error = "";

// --- LOOP BREAKER (FIXED) ---
// If already logged in, send them to their respective dashboard immediately
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        // FIXED: Send staff to today_arrivals.php instead of login.php to stop the loop
        header("Location: today_arrivals.php");
    }
    exit();
}

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password']; 

    $stmt = $conn->prepare("SELECT id, password, role, full_name FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Use password_verify to check against hashed passwords
        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            // --- RECORD LOGIN TIME ---
            $user_id = $user['id'];
            $ip = $_SERVER['REMOTE_ADDR'];
            $log_stmt = $conn->prepare("INSERT INTO staff_logs (user_id, action, ip_address) VALUES (?, 'login', ?)");
            $log_stmt->bind_param("is", $user_id, $ip);
            $log_stmt->execute();

            // REDIRECT TO LOADING SCREEN
            header("Location: loading.php");
            exit();
        } else {
            $error = "Access Denied: Invalid Credentials";
        }
    } else {
        $error = "Access Denied: Invalid Credentials";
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
    <title>RK Rental | Secure Login</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <style>
        body {
            height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: 'Inter', sans-serif; color: #fff; margin: 0;
            position: relative;
            overflow: hidden;
            background: #111 !important;
        }
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background-color: #101010;
            background-image:
                url("assets/css/garage-dots.svg?v=11"),
                linear-gradient(180deg, #111111 0%, #101010 100%);
            background-position: 0 0, 0 0, 0 0;
            background-size: 14px 14px, auto;
            background-repeat: repeat, repeat;
            z-index: 0;
        }
        .pro-card {
            background: rgba(15, 15, 15, 0.95);
            border: 1px solid #333; border-top: 3px solid #d9534f;
            border-radius: 12px; padding: 30px; width: 90%; max-width: 360px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.8); text-align: center;
            position: relative;
            z-index: 1;
        }
        .logo-main { max-width: 110px; margin-bottom: 15px; filter: drop-shadow(0 0 10px rgba(217, 83, 79, 0.2)); }
        .title { font-family: 'Orbitron', sans-serif; font-size: 1.1rem; letter-spacing: 2px; margin-bottom: 25px; color: #fff; }
        .form-label { font-size: 0.7rem; text-transform: uppercase; color: #888; margin-bottom: 5px; display: block; text-align: left; font-weight: 600; }
        .form-control { background: #151515; border: 1px solid #333; color: #fff; padding: 10px 12px; font-size: 0.9rem; border-radius: 6px; }
        .form-control:focus { background: #1a1a1a; border-color: #d9534f; color: #fff; box-shadow: 0 0 8px rgba(217, 83, 79, 0.2); }
        .form-control::placeholder { color: #7f8791 !important; opacity: 1; }
        .password-container { position: relative; }
        
        /* FIXED: Changed z-login to z-index */
        .toggle-password { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #666; z-index: 10; transition: 0.2s; }
        
        .toggle-password:hover { color: #d9534f; }
        .btn-login {
            background: #d9534f; border: none; padding: 12px; font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem; border-radius: 6px; color: #fff; width: 100%; transition: 0.3s;
            text-transform: uppercase; font-weight: bold; letter-spacing: 1px; margin-top: 10px;
        }
        .btn-login:hover { background: #b52b27; transform: translateY(-1px); box-shadow: 0 5px 15px rgba(217, 83, 79, 0.4); }
        .forgot-link { display: inline-block; margin-top: 20px; font-size: 0.75rem; color: #d9534f; text-decoration: none; font-weight: 600; }
        .alert { font-size: 0.75rem; padding: 10px; background: rgba(217, 83, 79, 0.1); border: 1px solid rgba(217, 83, 79, 0.3); color: #d9534f; border-radius: 6px; }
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
    <img src="rk rental logo.jpg" class="logo-main" alt="RK Bigbike Rental">
    <div class="title">RK Rental</div>

    <?php if($error != ""): ?>
        <div class="alert mb-3">
            <i class="fa fa-shield-halved me-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3 text-start">
            <label for="username" class="form-label">Username or Email</label>
            <input type="text" name="username" class="form-control" id="username" placeholder="Enter username or email" required autofocus>
        </div>
        
        <div class="mb-4 text-start">
            <label for="password" class="form-label">Password</label>
            <div class="password-container">
                <input type="password" name="password" class="form-control" id="password" placeholder="Enter password" required>
                <i class="fa fa-eye toggle-password" id="eyeIcon" onclick="togglePasswordVisibility()"></i>
            </div>
        </div>

        <button type="submit" name="login" class="btn btn-login">
            Login <i class="fa fa-right-to-bracket ms-2"></i>
        </button>
    </form>
    
    <a href="forgot_password.php" class="forgot-link">Reset Forgotten Password</a>
</div>

<script>
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>












