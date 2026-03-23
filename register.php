<?php
session_start();
include 'db_connect.php';

$message = "";
$message_type = "";

if (isset($_POST['register'])) {
    $fullname = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    // HASHING the password so it works with the login script
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Check if username or email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "Username or Email already exists.";
        $message_type = "danger";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $fullname, $username, $email, $password, $role);
        
        if ($stmt->execute()) {
            $message = "Account created! You can now log in.";
            $message_type = "success";
        } else {
            $message = "Registration failed. Try again.";
            $message_type = "danger";
        }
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
    <title>RK Rental | Register</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <style>
        body {
            background: #0a0a0a none;
            height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-family: 'Inter', sans-serif; 
            color: #fff; 
            margin: 0;
        }
        .pro-card {
            background: rgba(15, 15, 15, 0.95);
            border: 1px solid #333;
            border-top: 3px solid #d9534f;
            border-radius: 12px;
            padding: 30px;
            width: 95%; 
            max-width: 400px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.8);
            text-align: center;
        }
        .title { 
            font-family: 'Orbitron', sans-serif; 
            font-size: 1.1rem; 
            letter-spacing: 2px; 
            margin-bottom: 25px; 
            color: #fff;
        }
        .form-label { 
            font-size: 0.7rem; 
            text-transform: uppercase; 
            color: #888; 
            margin-bottom: 5px; 
            display: block; 
            text-align: left;
            font-weight: 600;
        }
        .form-control, .form-select { 
            background: #151515 !important; 
            border: 1px solid #333 !important; 
            color: #fff !important; 
            padding: 10px 12px; 
            font-size: 0.9rem; 
            border-radius: 6px; 
        }
        .form-control:focus, .form-select:focus { 
            border-color: #d9534f !important; 
            box-shadow: 0 0 8px rgba(217, 83, 79, 0.2); 
        }
        .btn-register {
            background: #d9534f; 
            border: none; 
            padding: 12px; 
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem; 
            border-radius: 6px; 
            color: #fff; 
            width: 100%; 
            transition: 0.3s;
            text-transform: uppercase;
            font-weight: bold;
            margin-top: 10px;
        }
        .btn-register:hover { background: #b52b27; transform: translateY(-1px); }
        .alert { font-size: 0.75rem; border-radius: 6px; }
        .alert-success { background: rgba(40, 167, 69, 0.1); border-color: #28a745; color: #28a745; }
        .alert-danger { background: rgba(217, 83, 79, 0.1); border-color: #d9534f; color: #d9534f; }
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
    <div class="title">CREATE ACCOUNT</div>

    <?php if($message != ""): ?>
        <div class="alert alert-<?php echo $message_type; ?> mb-3">
            <i class="fa <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2"></i> 
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="row">
            <div class="col-md-12 mb-3 text-start">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="John Doe" required>
            </div>
        </div>
        
        <div class="mb-3 text-start">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="johndoe123" required>
        </div>

        <div class="mb-3 text-start">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="john@example.com" required>
        </div>

        <div class="mb-3 text-start">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
                <option value="staff">Staff</option>
                <option value="admin">Admin</option>
            </select>
        </div>

        <div class="mb-4 text-start">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" name="register" class="btn btn-register">
            Create Personnel <i class="fa fa-user-plus ms-2"></i>
        </button>
    </form>
    
    <div class="mt-4">
        <a href="login.php" style="color: #888; font-size: 0.75rem; text-decoration: none;">
            Already have an account? <span style="color: #d9534f;">Login here</span>
        </a>
    </div>
</div>

</body>
</html>












