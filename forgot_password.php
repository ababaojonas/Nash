<?php
include 'db_connect.php';
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = "";
$success = "";

if (isset($_POST['send_code'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Check if email exists in the users table
    $res = $conn->query("SELECT * FROM users WHERE email='$email'");

    if ($res->num_rows > 0) {
        $code = rand(100000, 999999);

        // Update the reset_token directly in your users table
        $conn->query("UPDATE users SET reset_token='$code' WHERE email='$email'");

        $mail = new PHPMailer(true);
        try {
            // --- SMTP CONFIGURATION ---
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'jonasababao29@gmail.com'; 
            $mail->Password   = 'reimpvwwsfneyxxb'; // Cleaned App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // --- SSL FIX FOR LOCALHOST ---
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $mail->setFrom('jonasababao29@gmail.com', 'RK Rental Support');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Your RK System Reset Code: ' . $code;
            
            // Professional Email Body
            $mail->Body = "
            <div style='background-color: #0a0a0a; color: #fff; padding: 30px; font-family: sans-serif; text-align: center; border-radius: 10px; border: 1px solid #333;'>
                <h2 style='color: #d9534f;'>RK <span style='color:white;'>SYSTEM</span></h2>
                <p>Use the code below to verify your identity:</p>
                <div style='background: #1a1a1a; border: 1px solid #d9534f; padding: 20px; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #d9534f; margin: 20px 0;'>
                    $code
                </div>
                <p style='font-size: 12px; color: #666;'>If you did not request this, please ignore this email.</p>
            </div>";

            $mail->send();
            
            // Redirect to your verify_and_reset.php page
            header("Location: verify_and_reset.php?email=" . urlencode($email));
            exit();
        } catch (Exception $e) { 
            $error = "Mail error: " . $mail->ErrorInfo; 
        }
    } else { 
        $error = "This email is not registered in our system."; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Recovery</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <style>
        body {
            background: #0a0a0a none;
            height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: 'Inter', sans-serif; color: #fff; margin: 0;
        }
        .pro-card {
            background: rgba(15, 15, 15, 0.95);
            border: 1px solid #333;
            border-top: 3px solid #d9534f;
            border-radius: 12px;
            padding: 25px;
            width: 90%; max-width: 360px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.8);
            text-align: center;
        }
        .logo-sm { max-width: 80px; margin-bottom: 15px; }
        .title { font-family: 'Orbitron', sans-serif; font-size: 1.1rem; letter-spacing: 1px; margin-bottom: 5px; }
        .form-label { font-size: 0.7rem; text-transform: uppercase; color: #888; margin-bottom: 4px; display: block; text-align: left; }
        .form-control { 
            background: #151515; border: 1px solid #333; color: #fff; 
            padding: 10px 12px; font-size: 0.9rem; border-radius: 6px; 
        }
        .form-control:focus { background: #1a1a1a; border-color: #d9534f; color: #fff; box-shadow: none; }
        .btn-send {
            background: #d9534f; border: none; padding: 10px; font-family: 'Orbitron', sans-serif;
            font-size: 0.8rem; border-radius: 6px; color: #fff; width: 100%; transition: 0.3s;
            text-transform: uppercase; font-weight: bold;
        }
        .btn-send:hover { background: #b52b27; transform: translateY(-1px); box-shadow: 0 5px 15px rgba(217, 83, 79, 0.3); }
        .back-link { 
            display: inline-block; margin-top: 20px; font-size: 0.75rem; color: #888; 
            text-decoration: none; transition: 0.2s; 
        }
        .back-link:hover { color: #fff; }
        .alert { font-size: 0.75rem; padding: 8px; border-radius: 6px; }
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
    <img src="rk rental logo.jpg" class="logo-sm" alt="RK Logo">
    <h2 class="title">PASSWORD RECOVERY</h2>
    <p class="text-muted mb-4" style="font-size: 0.75rem;">Enter your email to receive a 6-digit reset code.</p>

    <?php if($error) echo "<div class='alert alert-danger mb-3'>$error</div>"; ?>

    <form method="POST">
        <div class="mb-4 text-start">
            <label class="form-label">Registered Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="example@mail.com" required>
        </div>
        
        <button type="submit" name="send_code" class="btn btn-send">
            <i class="fa fa-paper-plane me-2"></i> Send Code
        </button>
    </form>

    <a href="login.php" class="back-link">
        <i class="fa fa-arrow-left me-1"></i> Back to Login
    </a>
</div>

</body>
</html>












