<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in and is a teacher
if (!isLoggedIn() || $_SESSION['user_role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['user_name'];

$message = "";
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_assignment'])) {
    $course_id = $_POST['course_id'];
    $title = $_POST['title'];
    $due_date = $_POST['due_date'];
    $description = $_POST['description'];
    
    $file_path = null;
    $upload_ok = true;

    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../courses/materials/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = time() . "_assign_" . basename($_FILES['assignment_file']['name']);
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], $target_path)) {
            $file_path = "courses/materials/" . $file_name;
        } else {
            $message = "Failed to upload assignment file.";
            $status = "error";
            $upload_ok = false;
        }
    }

    if ($upload_ok) {
        try {
            $pdo->beginTransaction();

            // 1. Insert into assignments
            $stmt = $pdo->prepare("INSERT INTO assignments (course_id, title, description, due_date, file_path) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, $description, $due_date, $file_path]);

            // 2. Fetch course title for notification
            $stmt_course = $pdo->prepare("SELECT title FROM courses WHERE id = ?");
            $stmt_course->execute([$course_id]);
            $course_name = $stmt_course->fetchColumn();

            // 3. Notify all enrolled students
            $stmt_students = $pdo->prepare("SELECT student_id FROM enrollments WHERE course_id = ?");
            $stmt_students->execute([$course_id]);
            $students = $stmt_students->fetchAll(PDO::FETCH_COLUMN);

            $notif_msg = "New assignment in " . $course_name . ": " . $title . " (Due: " . $due_date . ")";
            $notif_link = "courses/course_dashboard.php?id=" . $course_id;

            $stmt_notif = $pdo->prepare("INSERT INTO dynamic_notifications (user_id, message, link) VALUES (?, ?, ?)");
            foreach ($students as $student_id) {
                $stmt_notif->execute([$student_id, $notif_msg, $notif_link]);
            }

            $pdo->commit();
            $message = "Assignment created and students notified!";
            $status = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
            $status = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Assignment - EduHub Teacher</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="teacher-box">
      <div class="teacher-avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
      <div class="teacher-meta">
        <div class="name"><?php echo htmlspecialchars($teacher_name); ?></div>
        <div class="role">Teacher</div>
      </div>
    </div>

    <nav class="nav-list">
      <div class="nav-item"><a href="../Teacher Dashboard/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Dashboard</a></div>
      <div class="nav-item"><a href="../Teacher Course Content Management/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Courses</a></div>
      <div class="nav-item">Calendar</div>
      <div class="nav-item">Messages</div>
      <div class="nav-item"><a href="../Teacher Create Quiz/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Quiz</a></div>
      <div class="nav-item selected"><a href="index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Assignment</a></div>
      <div class="nav-item"><a href="../Teacher Submission Grading/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Grading</a></div>
      <div class="nav-item logout"><a href="../logout.php" style="color: #ef4444;text-decoration: none; font-weight: bold;">Logout</a></div>
    </nav>
  </aside>

  <!-- Main -->
  <main class="main">
    <h1 class="page-title">Create New Assignment</h1>

    <?php if ($message): ?>
      <div class="alert <?php echo $status === 'success' ? 'alert-success' : 'alert-danger'; ?>" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; <?php echo $status === 'success' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
        <?php echo $message; ?>
      </div>
    <?php endif; ?>

    <?php
    $stmt_courses = $pdo->prepare("SELECT id, title FROM courses WHERE instructor_id = ?");
    $stmt_courses->execute([$teacher_id]);
    $teacher_courses = $stmt_courses->fetchAll();
    ?>

    <?php if (empty($teacher_courses)): ?>
        <div class="setup-hint" style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 25px; border-radius: 12px; text-align: center; margin-bottom: 30px;">
            <h3 style="color: #1e40af; margin-bottom: 10px;">No Courses Found</h3>
            <p style="color: #1d4ed8; margin-bottom: 20px;">You haven't assigned any courses to yourself yet. Would you like to set up the <strong>Web Development with PHP</strong> demo course?</p>
            <a href="../setup_demo_course.php" class="btn btn-primary" style="display: inline-block; text-decoration: none;">Set Up Demo Course</a>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <section class="section">
          <h2 class="section-title">Assignment Details</h2>
          <div class="form-group">
            <label for="courseId">Select Course</label>
            <select name="course_id" id="courseId" class="input" style="width: 100%; border-radius: 8px;" required>
              <option value="">-- Choose Course --</option>
              <?php foreach ($teacher_courses as $row): ?>
                  <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="assignTitle">Assignment Title</label>
            <input name="title" id="assignTitle" class="input" type="text" placeholder="Enter assignment title" required>
          </div>
          <div class="form-group">
            <label for="dueDate">Due Date</label>
            <input name="due_date" id="dueDate" class="input" type="date" style="width: 200px;" required>
          </div>
          <div class="form-group">
            <label for="assignDescription">Assignment Description</label>
            <textarea name="description" id="assignDescription" class="textarea" placeholder="Instructions for students..." required></textarea>
          </div>
          <div class="form-group">
            <label for="assignFile">Attach File (Optional)</label>
            <input type="file" name="assignment_file" id="assignFile" class="input" style="padding: 10px;">
            <small style="color: #666;">Provide resources, worksheets, or detailed instructions.</small>
          </div>
        </section>

        <div class="page-actions">
          <button type="submit" name="create_assignment" class="btn btn-primary">Create Assignment</button>
        </div>
    </form>
  </main>
</div>
</body>
</html>
