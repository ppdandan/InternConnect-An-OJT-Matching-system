<?php
// Start the session so it's available wherever this file is included
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect if user is not logged in, optionally check for role
 */
function redirectIfNotLoggedIn($role = null) {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }

    if ($role !== null && $_SESSION['role'] !== $role) {
        header("Location: unauthorized.php");
        exit();
    }
}

/**
 * Sanitize any input to avoid XSS
 */
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function setFlash($message) {
    $_SESSION['flash_message'] = $message;
}

/* Retrieve and clear the flash message */
function getFlash() {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

/**
 * Log out the current user and destroy the session
 */
function logout() {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
