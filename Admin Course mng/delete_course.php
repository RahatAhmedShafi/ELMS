<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $course_id = $_GET['id'];

    try {
        // You might need to delete related data (enrollments, lessons, etc.) first 
        // depending on foreign key constraints. 
        // Assuming ON DELETE CASCADE is set or we just delete the course.
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        header("Location: index.php?success=Course deleted successfully");
    } catch (PDOException $e) {
        header("Location: index.php?error=Error deleting course: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
}
exit();
?>
