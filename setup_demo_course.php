<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/auth_functions.php';

if (!isLoggedIn() || $_SESSION['user_role'] !== 'teacher') {
    die("Access denied. Please log in as a teacher.");
}

$teacher_id = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // 0. Ensure dynamic_notifications table exists (Hotfix for missing table)
    $pdo->exec("CREATE TABLE IF NOT EXISTS dynamic_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        message TEXT NOT NULL,
        link VARCHAR(255),
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 1. Ensure a category exists
    $stmt_cat = $pdo->query("SELECT id FROM categories LIMIT 1");
    $category_id = $stmt_cat->fetchColumn();
    if (!$category_id) {
        $pdo->exec("INSERT INTO categories (name, description) VALUES ('Web Development', 'Courses about building websites')");
        $category_id = $pdo->lastInsertId();
    }

    // 2. Check if course exists or create it
    $course_title = 'Web Development with PHP';
    $stmt_course = $pdo->prepare("SELECT id FROM courses WHERE title = ?");
    $stmt_course->execute([$course_title]);
    $course_id = $stmt_course->fetchColumn();

    if ($course_id) {
        // Update existing course to this teacher
        $stmt_upd = $pdo->prepare("UPDATE courses SET instructor_id = ?, status = 'published' WHERE id = ?");
        $stmt_upd->execute([$teacher_id, $course_id]);
    } else {
        // Create new course
        $stmt_ins = $pdo->prepare("INSERT INTO courses (title, description, category_id, instructor_id, price, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_ins->execute([
            $course_title,
            'Learn how to build dynamic websites using PHP and MySQL.',
            $category_id,
            $teacher_id,
            49.99,
            'published'
        ]);
        $course_id = $pdo->lastInsertId();
    }

    // 3. Add Some Content (if none exists)
    $stmt_check_mat = $pdo->prepare("SELECT COUNT(*) FROM course_materials WHERE course_id = ?");
    $stmt_check_mat->execute([$course_id]);
    if ($stmt_check_mat->fetchColumn() == 0) {
        // Add PDF
        $pdo->prepare("INSERT INTO course_materials (course_id, title, content_type, file_path) VALUES (?, ?, ?, ?)")
            ->execute([$course_id, 'Introduction to PHP', 'pdf', 'courses/materials/sample.pdf']);
        // Add Video (placeholder)
        $pdo->prepare("INSERT INTO course_materials (course_id, title, content_type, file_path) VALUES (?, ?, ?, ?)")
            ->execute([$course_id, 'PHP Basics Video', 'video', 'courses/materials/sample.mp4']);
    }

    // 4. Add a Quiz
    $stmt_check_quiz = $pdo->prepare("SELECT COUNT(*) FROM quizzes WHERE course_id = ?");
    $stmt_check_quiz->execute([$course_id]);
    if ($stmt_check_quiz->fetchColumn() == 0) {
        $pdo->prepare("INSERT INTO quizzes (course_id, title, description) VALUES (?, ?, ?)")
            ->execute([$course_id, 'PHP Basics Quiz', 'Test your knowledge on PHP syntax.']);
    }

    // 5. Add an Assignment
    $stmt_check_assign = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE course_id = ?");
    $stmt_check_assign->execute([$course_id]);
    $assignment_id = null;
    if ($stmt_check_assign->fetchColumn() == 0) {
        $stmt_ins_a = $pdo->prepare("INSERT INTO assignments (course_id, title, description, due_date) VALUES (?, ?, ?, ?)");
        $stmt_ins_a->execute([$course_id, 'First PHP Script', 'Create a "Hello World" script in PHP.', date('Y-m-d H:i:s', strtotime('+7 days'))]);
        $assignment_id = $pdo->lastInsertId();
    } else {
        $stmt_get_a = $pdo->prepare("SELECT id FROM assignments WHERE course_id = ? LIMIT 1");
        $stmt_get_a->execute([$course_id]);
        $assignment_id = $stmt_get_a->fetchColumn();
    }

    // 6. Enroll a student (Alice Student, ID 4) to test notifications and grading
    $student_id = 4; // Based on schema seed data
    $stmt_check_enroll = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
    $stmt_check_enroll->execute([$student_id, $course_id]);
    if (!$stmt_check_enroll->fetch()) {
        $pdo->prepare("INSERT INTO enrollments (student_id, course_id, status) VALUES (?, ?, 'enrolled')")
            ->execute([$student_id, $course_id]);
    }

    // 7. Create a mock submission for Alice so the teacher can test Grading
    if ($assignment_id) {
        $stmt_check_sub = $pdo->prepare("SELECT id FROM submissions WHERE assignment_id = ? AND student_id = ?");
        $stmt_check_sub->execute([$assignment_id, $student_id]);
        if (!$stmt_check_sub->fetch()) {
            $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, file_path) VALUES (?, ?, ?)")
                ->execute([$assignment_id, $student_id, 'submissions/sample_alice.zip']);
        }
    }

    $pdo->commit();
    header("Location: Teacher Course Content Management/index.php?status=demo_setup");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Error setting up demo course: " . $e->getMessage());
}
?>
