<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if the user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Perform login and set session variables
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

/**
 * Redirect user based on their role
 */
function redirectByRole($role) {
    switch ($role) {
        case 'admin':
            header("Location: Admin Dashboard/index.php");
            break;
        case 'teacher':
            header("Location: Teacher Dashboard/index.php");
            break;
        case 'student':
        default:
            header("Location: Dashboard/index.php");
            break;
    }
    exit();
}

/**
 * Logout the user
 */
function logoutUser() {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
