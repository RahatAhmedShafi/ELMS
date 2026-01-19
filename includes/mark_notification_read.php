<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

$notif_id = $_GET['id'] ?? null;
$redirect = $_GET['redirect'] ?? '../Dashboard/index.php';

if ($notif_id) {
    $stmt = $pdo->prepare("UPDATE dynamic_notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$notif_id, $_SESSION['user_id']]);
}

header("Location: " . $redirect);
exit();
?>
