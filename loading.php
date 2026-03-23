<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Destination logic based on role
$destination = ($_SESSION['role'] == 'admin') ? 'admin_dashboard.php' : 'staff_dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
<link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>Warming Up | RK Rental</title>
    <style>
        body {
            margin: 0;
            background: #0a0a0a none; /* Carbon fiber texture */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Orbitron', sans-serif;
            color: #fff;
            overflow: hidden;
        }

        .loader-wrap { text-align: center; }

        .logo-load {
            width: 200px;
            margin-bottom: 30px;
            /* Pulsing glow using the RK red */
            filter: drop-shadow(0 0 15px rgba(217, 83, 79, 0.6));
            animation: pulse 1.5s infinite ease-in-out;
        }

        /* Tachometer loading bar */
        .tacho-bar {
            width: 280px;
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            margin: 0 auto;
            position: relative;
            border: 1px solid #333;
            overflow: hidden;
        }

        .tacho-fill {
            height: 100%;
            width: 0%;
            background: #d9534f; /* Matches "RK" red */
            box-shadow: 0 0 20px #d9534f;
            animation: revUp 2.5s forwards cubic-bezier(0.7, 0, 0.3, 1);
        }

        .rev-text {
            margin-top: 20px;
            font-size: 0.8rem;
            letter-spacing: 5px;
            text-transform: uppercase;
            color: #888;
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }

        /* Class to trigger when engine is ready */
        .text-ready {
            color: #fff !important;
            text-shadow: 0 0 10px #d9534f;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); filter: drop-shadow(0 0 15px rgba(217, 83, 79, 0.6)); }
            50% { transform: scale(1.05); filter: drop-shadow(0 0 35px rgba(217, 83, 79, 0.9)); }
        }

        @keyframes revUp {
            0% { width: 0%; }
            100% { width: 100%; }
        }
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

<div class="loader-wrap">
    <img src="rk rental logo.jpg" class="logo-load" alt="RK Logo">
    
    <div class="tacho-bar">
        <div class="tacho-fill"></div>
    </div>
    
    <div id="statusText" class="rev-text">Warming up engines...</div>
</div>

<script>
    // Change text after 2.2 seconds (just before the 2.8s redirect)
    setTimeout(() => {
        const textElement = document.getElementById('statusText');
        textElement.innerText = "Engine Ready!";
        textElement.classList.add('text-ready');
    }, 2200);

    // Final redirect to the dashboard
    setTimeout(() => {
        window.location.href = "<?php echo $destination; ?>";
    }, 2800);
</script>

</body>
</html>












