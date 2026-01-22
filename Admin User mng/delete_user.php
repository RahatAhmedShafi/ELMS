<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $user_id = $_GET['id'];

    // Prevent deleting your own account
    if ($user_id == $_SESSION['user_id']) {
         // Redirect with error
         header("Location: index.php?error=Cannot delete your own account");
         exit();
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        header("Location: index.php?success=User deleted successfully");
    } catch (PDOException $e) {
        header("Location: index.php?error=Error deleting user: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
}
exit();
?>
