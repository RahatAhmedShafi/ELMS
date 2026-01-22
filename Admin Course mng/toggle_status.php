<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $course_id = $_GET['id'];
    $new_status = $_GET['status']; // 'published', 'draft'

    // Validate status
    $allowed_statuses = ['published', 'draft', 'archived'];
    if (!in_array($new_status, $allowed_statuses)) {
        header("Location: index.php?error=Invalid status");
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE courses SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $course_id]);
        header("Location: index.php?success=Course status updated");
    } catch (PDOException $e) {
        header("Location: index.php?error=Error updating status");
    }
} else {
    header("Location: index.php");
}
exit();
?>
