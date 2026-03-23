<?php
session_start();
include 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $ip = $_SERVER['REMOTE_ADDR'];

    // RECORD THE LOGOUT (Wrapped in a simple check)
    if ($conn) {
        $stmt = $conn->prepare("INSERT INTO staff_logs (user_id, action, ip_address) VALUES (?, 'logout', ?)");
        $stmt->bind_param("is", $user_id, $ip);
        $stmt->execute();
    }
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Clear the session
session_unset();
session_destroy();

// Always send back to login
header("Location: login.php?status=logged_out");
exit();
?>






