<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $cat_id = $_GET['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$cat_id]);
        header("Location: index.php?success=Category deleted successfully");
    } catch (PDOException $e) {
        header("Location: index.php?error=Error deleting category: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
}
exit();
?>
