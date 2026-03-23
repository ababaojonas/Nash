<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$uid = intval($_SESSION['user_id']); 
$user_role = $_SESSION['role'] ?? 'staff';
$status_script = "";

// Handle status messages from redirects
if (isset($_GET['updated'])) {
    $status_script = "Swal.fire({ title: 'SUCCESS', text: 'Profile updated successfully.', icon: 'success', background: '#0a0a0a', color: '#fff' });";
}

// Fetch current user data
$user_query = $conn->query("SELECT * FROM users WHERE id=$uid");
$user = $user_query->fetch_assoc();

// --- BACKUP ALERTS ---
if (isset($_GET['backup'])) {
    if ($_GET['backup'] == 'success') {
        $status_script = "Swal.fire({ title: 'BACKUP CREATED', text: 'Redirecting to secure vault...', icon: 'success', background: '#0a0a0a', color: '#fff', timer: 2000, showConfirmButton: false }).then(() => { window.location.href='manage_backups.php'; });";
    } else {
        $status_script = "Swal.fire({ title: 'BACKUP FAILED', text: 'Check folder permissions.', icon: 'error', background: '#0a0a0a', color: '#fff' });";
    }
}

// --- HANDLE PROFILE UPDATE LOGIC ---
if (isset($_POST['update_profile'])) {
    $new_user = mysqli_real_escape_string($conn, $_POST['username']);
    $new_email = mysqli_real_escape_string($conn, $_POST['email']);
    $new_pass = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];

    $info_changed = ($new_user !== $user['username'] || $new_email !== $user['email']);

    if (empty($new_pass)) {
        if ($info_changed) {
            $query = "UPDATE users SET username='$new_user', email='$new_email' WHERE id=$uid";
            if ($conn->query($query)) {
                header("Location: profile_settings.php?updated=1");
                exit();
            }
        } else {
            $status_script = "Swal.fire({ title: 'NO CHANGES', text: 'Change your info or provide a new password.', icon: 'info', background: '#0a0a0a', color: '#fff' });";
        }
    } else {
        if ($new_pass !== $confirm_pass) {
            $status_script = "Swal.fire({ title: 'MISMATCH', text: 'Passwords do not match.', icon: 'error', background: '#0a0a0a', color: '#fff' });";
        } else {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $query = "UPDATE users SET username='$new_user', email='$new_email', password='$hashed_pass' WHERE id=$uid";
            if ($conn->query($query)) {
                header("Location: profile_settings.php?updated=1");
                exit();
            }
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
    <title>RK Rental | Security Settings</title>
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
        .main-content { width: 100%; padding: 0 40px 40px; display: flex; flex-direction: column; align-items: center; }
        @media (max-width: 991px) {
            .main-content { padding: 24px; }
        }
        .settings-card { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; padding: 20px 25px; backdrop-filter: blur(15px); width: 100%; max-width: 400px; box-shadow: 0 15px 40px rgba(0,0,0,0.6); margin: 0 auto; }
        .profile-hex { width: 55px; height: 55px; background: #111; border: 2px solid var(--rk-red); display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; border-radius: 15px; box-shadow: 0 0 15px rgba(255, 77, 77, 0.2); }
        label { color: #ffffff !important; font-weight: 700 !important; font-size: 0.65rem !important; letter-spacing: 1px; margin-bottom: 4px; text-transform: uppercase; }
        .form-control { background: rgba(0, 0, 0, 0.62) !important; border: 1px solid #666 !important; color: #ffffff !important; padding: 8px 12px; font-size: 0.85rem; font-weight: 500; }
        .form-control:focus { border-color: var(--rk-red) !important; box-shadow: 0 0 8px rgba(255, 77, 77, 0.15); }
        .form-control::placeholder { color: rgba(255, 255, 255, 0.66) !important; }
        .input-group-text { background: #171717 !important; border-color: #666 !important; color: var(--rk-red) !important; min-width: 40px; justify-content: center; cursor: pointer; }
        .btn-danger { font-family: "Arial", sans-serif; font-weight: 700; letter-spacing: 1px; padding: 10px; margin-top: 5px; font-size: 0.8rem; }
        .btn-backup-group { background: rgba(255, 193, 7, 0.1); border: 1px solid #ffc107; color: #ffc107; font-family: "Orbitron", "Arial", sans-serif; font-size: 0.75rem; padding: 12px; transition: 0.3s; text-decoration: none; display: block; border-radius: 10px; text-align: center; }
        .btn-backup-group:hover { background: #ffc107; color: #000; box-shadow: 0 0 20px rgba(255, 193, 7, 0.4); }
        .header-title { font-size: 1.6rem; letter-spacing: 2px; margin-bottom: 2px; }
        .sub-text { color: var(--rk-muted); font-size: 0.75rem; margin-bottom: 20px; }
        body.profile-settings-page .main-content,
        body.profile-settings-page .main-content input,
        body.profile-settings-page .main-content select,
        body.profile-settings-page .main-content textarea,
        body.profile-settings-page .main-content table,
        body.profile-settings-page .main-content th,
        body.profile-settings-page .main-content td,
        body.profile-settings-page .main-content .form-control,
        body.profile-settings-page .main-content .form-select {
            font-family: "Arial", sans-serif !important;
        }
        body.profile-settings-page .main-content button,
        body.profile-settings-page .main-content .btn,
        body.profile-settings-page .main-content h1,
        body.profile-settings-page .main-content h2,
        body.profile-settings-page .main-content h3,
        body.profile-settings-page .main-content h4,
        body.profile-settings-page .main-content h5,
        body.profile-settings-page .main-content h6 {
            font-family: "Orbitron", "Arial", sans-serif !important;
        }
    </style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body class="profile-settings-page">

<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="text-center mb-3">
        <h2 class="fw-bold text-white header-title">PROFILE <span class="text-danger">SETTINGS</span></h2>
        <p class="sub-text">Update your account credentials or manage system database backups.</p>
    </div>

    <div class="settings-card">
        <div class="profile-hex"><i class="fa fa-user-shield fa-lg text-danger"></i></div>
        <form method="POST">
            <div class="mb-2">
                <label>Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-user fa-xs"></i></span>
                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                </div>
            </div>
            <div class="mb-2">
                <label>Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-envelope fa-xs"></i></span>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                </div>
            </div>
            <hr class="my-3 border-secondary" style="opacity: 0.2;">
            <div class="mb-2">
                <label>New Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-lock fa-xs"></i></span>
                    <input type="password" name="password" id="pass" class="form-control" placeholder="Leave blank to keep current">
                    <span class="input-group-text" onclick="togglePass('pass')"><i class="fa fa-eye"></i></span>
                </div>
            </div>
            <div class="mb-3">
                <label>Confirm New Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa fa-shield-check fa-xs"></i></span>
                    <input type="password" name="confirm_password" id="confirm_pass" class="form-control" placeholder="Re-type new password">
                    <span class="input-group-text" onclick="togglePass('confirm_pass')"><i class="fa fa-eye"></i></span>
                </div>
            </div>
            <button type="submit" name="update_profile" class="btn btn-danger w-100 fw-bold mb-2">SAVE CHANGES</button>
        </form>

        <?php if($user_role == 'admin'): ?>
            <div class="mt-4 pt-2 border-top border-secondary text-center">
                <a href="backup_db.php" class="btn-backup-group fw-bold"><i class="fa fa-shield-halved me-2"></i> GENERATE BACKUP</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    <?php echo $status_script; ?>
    
    function togglePass(id) {
        const input = document.getElementById(id);
        input.type = (input.type === "password") ? "text" : "password";
    }

   
</script>
</body>
</html>
















