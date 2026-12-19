<?php
session_start();

// Identify whether the person logging out is a student
$isStudent = isset($_SESSION["student_id"]) ||
             (($_SESSION["student_role"] ?? "") === "Student");

// Clear all session information
$_SESSION = [];

// Remove the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Prevent browser caching of private dashboard pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Redirect to the correct login page
if ($isStudent) {
    header("Location: student_login.php");
} else {
    header("Location: staff_login.php");
}

exit;
?>