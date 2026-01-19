<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['user_id'];
    $quiz_id = $_POST['quiz_id'];
    $course_id = $_POST['course_id'];

    // In a real app, we would loop through $_POST keys starting with 'q' 
    // to check answers and calculate a score. 
    // For now, we record completion for the course environment progress.

    $stmt_check = $pdo->prepare("SELECT id FROM student_progress WHERE student_id = ? AND course_id = ? AND item_type = 'quiz' AND item_id = ?");
    $stmt_check->execute([$student_id, $course_id, $quiz_id]);

    if (!$stmt_check->fetch()) {
        $stmt_ins = $pdo->prepare("INSERT INTO student_progress (student_id, course_id, item_type, item_id) VALUES (?, ?, 'quiz', ?)");
        $stmt_ins->execute([$student_id, $course_id, $quiz_id]);
    }

    // Redirect back to course environment
    header("Location: ../courses/view.php?id=$course_id&item_type=quiz&item_id=$quiz_id&msg=quiz_completed");
    exit();
}

header("Location: ../Dashboard/index.php");
exit();
