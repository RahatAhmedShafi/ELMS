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
    $assignment_id = $_POST['assignment_id'];
    
    // Fetch course_id for progress tracking
    $stmt_c = $pdo->prepare("SELECT course_id FROM assignments WHERE id = ?");
    $stmt_c->execute([$assignment_id]);
    $course_id = $stmt_c->fetchColumn();

    if ($course_id) {
        // Handle file upload
        $upload_dir = '../uploads/submissions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_name = time() . '_' . basename($_FILES['submission_file']['name']);
        $target_path = $upload_dir . $file_name;
        $db_path = 'uploads/submissions/' . $file_name;

        if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $target_path)) {
            // Record submission
            $stmt_sub = $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, file_path, feedback) VALUES (?, ?, ?, ?)");
            $stmt_sub->execute([$assignment_id, $student_id, $db_path, $_POST['comments'] ?? '']);

            // Update student progress
            $stmt_check = $pdo->prepare("SELECT id FROM student_progress WHERE student_id = ? AND course_id = ? AND item_type = 'assignment' AND item_id = ?");
            $stmt_check->execute([$student_id, $course_id, $assignment_id]);

            if (!$stmt_check->fetch()) {
                $stmt_ins = $pdo->prepare("INSERT INTO student_progress (student_id, course_id, item_type, item_id) VALUES (?, ?, 'assignment', ?)");
                $stmt_ins->execute([$student_id, $course_id, $assignment_id]);
            }

            header("Location: ../courses/view.php?id=$course_id&item_type=assignment&item_id=$assignment_id&msg=assignment_submitted");
            exit();
        } else {
            die("Error uploading file.");
        }
    }
}

header("Location: ../Dashboard/index.php");
exit();
