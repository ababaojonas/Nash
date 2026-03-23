<?php
session_start();
// --- CONFIGURATION ---
$VAULT_PASSWORD = "admin123"; // CHANGE THIS PASSWORD
$backup_dir = "backups/";

if (isset($_GET['lock'])) {
    unset($_SESSION['vault_auth']);
    header("Location: profile_settings.php");
    exit();
}

$error = "";
if (isset($_POST['vault_pass'])) {
    if ($_POST['vault_pass'] === $VAULT_PASSWORD) {
        $_SESSION['vault_auth'] = true;
    } else {
        $error = "INVALID SECURITY KEY";
    }
}

if (isset($_GET['download']) && isset($_SESSION['vault_auth'])) {
    $file = $backup_dir . basename($_GET['download']);
    if (file_exists($file)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($file).'"');
        readfile($file);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Security | Backup Vault</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #050505; color: white; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; }
        .vault-card { background: rgba(255,255,255,0.05); border: 1px solid #333; padding: 40px; border-radius: 20px; width: 400px; backdrop-filter: blur(10px); box-shadow: 0 0 30px rgba(255, 77, 77, 0.2); }
        .vault-header { font-family: 'Orbitron'; color: #ff4d4d; text-align: center; margin-bottom: 25px; letter-spacing: 2px; }
        .form-control { background: #000; border: 1px solid #444; color: #fff; }
        .btn-danger { background: #ff4d4d; border: none; font-family: 'Orbitron'; font-size: 0.8rem; }
        .file-list { max-height: 250px; overflow-y: auto; background: #000; border-radius: 10px; padding: 10px; margin-bottom: 20px; }
        .file-row { display: flex; justify-content: space-between; align-items: center; padding: 8px; border-bottom: 1px solid #222; font-size: 0.75rem; }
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
<div class="vault-card">
    <h4 class="vault-header">SECURE VAULT</h4>
    <?php if (!isset($_SESSION['vault_auth'])): ?>
        <form method="POST">
            <input type="password" name="vault_pass" class="form-control text-center mb-3" placeholder="VAULT PASSWORD" required autofocus>
            <?php if($error) echo "<p class='text-danger small text-center'>$error</p>"; ?>
            <button type="submit" class="btn btn-danger w-100">UNLOCK ACCESS</button>
        </form>
    <?php else: ?>
        <div class="file-list">
            <?php
            $files = array_reverse(glob($backup_dir . "*.sql"));
            if (empty($files)) echo "<p class='text-center text-muted py-3'>Vault is empty.</p>";
            foreach ($files as $file): $fname = basename($file); ?>
                <div class="file-row">
                    <span><?php echo $fname; ?></span>
                    <a href="?download=<?php echo $fname; ?>" class="text-success text-decoration-none fw-bold">DL</a>
                </div>
            <?php endforeach; ?>
        </div>
        <a href="?lock=true" class="btn btn-outline-secondary btn-sm w-100 mb-2">LOCK VAULT</a>
    <?php endif; ?>
    <div class="text-center mt-3"><a href="profile_settings.php" class="text-muted small text-decoration-none">Back to Settings</a></div>
</div>
</body>
</html>












