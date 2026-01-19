<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=login_required");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $course_id = $_POST['course_id'] ?? null;

    if ($course_id) {
        // Check if already enrolled
        $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
        $stmt->execute([$user_id, $course_id]);
        if ($stmt->fetch()) {
            header("Location: Dashboard/index.php?msg=already_enrolled");
            exit;
        }

        // Enroll
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
        if ($stmt->execute([$user_id, $course_id])) {
            header("Location: Dashboard/index.php?msg=enrolled");
            exit;
        }
    }
}

header("Location: courses/index.php");
exit;
?>
