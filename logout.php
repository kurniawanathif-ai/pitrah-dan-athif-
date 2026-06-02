<?php
// ==========================================
// LOGOUT.PHP - TERMINASI SESI PENGGUNA
// ==========================================
require_once 'config.php';

// Unset all session variables
$_SESSION = array();

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect to home portal
header("Location: index.php");
exit;
?>
