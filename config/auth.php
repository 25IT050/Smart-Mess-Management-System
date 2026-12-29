
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    return isLoggedIn() &&
           isset($_SESSION['role']) &&
           $_SESSION['role'] === $role;
}

// Protect pages based on role
function requireRole($role) {
    if (!hasRole($role)) {
        header("Location: ../index.php");
        exit;
    }
}

?>
