<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $user_id = $_GET['id'];
    $new_status = $_GET['status']; // 'active' or 'suspended' (or 'inactive')

    // Validate status
    $allowed_statuses = ['active', 'suspended', 'inactive'];
    if (!in_array($new_status, $allowed_statuses)) {
        header("Location: index.php?error=Invalid status");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $user_id]);
        header("Location: index.php?success=User status updated");
    } catch (PDOException $e) {
        header("Location: index.php?error=Error updating status");
    }
} else {
    header("Location: index.php");
}
exit();
?>
