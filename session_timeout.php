<?php
// Set timeout duration in seconds (900 seconds = 15 minutes)
$timeout_duration = 900;

if (isset($_SESSION['last_activity'])) {
    // Calculate how long the user has been "idle"
    $elapsed_time = time() - $_SESSION['last_activity'];
    
    if ($elapsed_time > $timeout_duration) {
        // Time is up! Clear session and kick to login
        session_unset();
        session_destroy();
        header("Location: login.php?reason=timeout");
        exit();
    }
}

// Update "last activity" timestamp to the current time
$_SESSION['last_activity'] = time();
?>






