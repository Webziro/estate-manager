<?php
if (!isset($_SESSION)) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to landing page
header('Location: /web/estate-app/index.php');
exit();
?> 