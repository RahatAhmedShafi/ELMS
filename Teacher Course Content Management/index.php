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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_materials'])) {
    $course_id = $_POST['course_id'];
    $content_type = $_POST['content_type'];
    $title = $_POST['title'];
    
    $file_path = "";
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "../courses/materials/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . "_" . basename($_FILES['material_file']['name']);
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['material_file']['tmp_name'], $target_path)) {
            $file_path = "courses/materials/" . $file_name;
        } else {
            $message = "Failed to move uploaded file.";
            $status = "error";
        }
    } else {
        $message = "Please select a file to upload.";
        $status = "error";
    }

    if ($file_path && $status !== "error") {
        try {
            $pdo->beginTransaction();

            // 1. Insert into course_materials
            $stmt = $pdo->prepare("INSERT INTO course_materials (course_id, title, content_type, file_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, $content_type, $file_path]);

            // 2. Fetch course title for notification
            $stmt_course = $pdo->prepare("SELECT title FROM courses WHERE id = ?");
            $stmt_course->execute([$course_id]);
            $course_name = $stmt_course->fetchColumn();

            // 3. Notify all enrolled students
            $stmt_students = $pdo->prepare("SELECT student_id FROM enrollments WHERE course_id = ?");
            $stmt_students->execute([$course_id]);
            $students = $stmt_students->fetchAll(PDO::FETCH_COLUMN);

            $notif_msg = "New material added to " . $course_name . ": " . $title;
            // link path relative to root
            $notif_link = "courses/course_dashboard.php?id=" . $course_id;

            $stmt_notif = $pdo->prepare("INSERT INTO dynamic_notifications (user_id, message, link) VALUES (?, ?, ?)");
            foreach ($students as $student_id) {
                $stmt_notif->execute([$student_id, $notif_msg, $notif_link]);
            }

            $pdo->commit();
            $message = "Material uploaded successfully and students notified!";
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
  <title>Course Content Management - EduHub Teacher</title>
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
      <div class="nav-item active selected"><a href="index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Courses</a></div>
      <div class="nav-item">Calendar</div>
      <div class="nav-item">Messages</div>
      <div class="nav-item"><a href="../Teacher Create Quiz/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Quiz</a></div>
      <div class="nav-item"><a href="../Teacher Create Assignment/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Assignment</a></div>
      <div class="nav-item"><a href="../Teacher Submission Grading/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Grading</a></div>
      <div class="nav-item logout"><a href="../logout.php" style="color: #ef4444;text-decoration: none; font-weight: bold;">Logout</a></div>
    </nav>
  </aside>

  <!-- Main -->
  <main class="main">
    <h1 class="page-title">Course Content Management</h1>
    <p class="page-subtitle">
      Manage and upload course materials for your students.
    </p>

    <?php if ($message): ?>
      <div class="alert <?php echo $status === 'success' ? 'alert-success' : 'alert-danger'; ?>" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; <?php echo $status === 'success' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
        <?php echo $message; ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'demo_setup'): ?>
      <div class="alert alert-success" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; background: #dcfce7; color: #166534;">
        Demo course "Web Development with PHP" has been set up for you with sample content!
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
        <h2 class="section-title">Upload New Materials</h2>

        <div class="form-group">
          <label for="courseTitle">Select Course</label>
          <select name="course_id" id="courseTitle" class="input" style="width: 100%; border-radius: 8px;" required>
            <option value="">-- Choose Course --</option>
            <?php foreach ($teacher_courses as $row): ?>
                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="title">Material Title</label>
          <input name="title" id="title" class="input" type="text" placeholder="e.g. Intro to PHP" required />
        </div>

        <div class="form-group">
          <label for="contentType">Content Type</label>
          <select name="content_type" id="contentType" class="input" style="width: 100%; border-radius: 8px;" required>
            <option value="pdf">PDF Document</option>
            <option value="video">Video</option>
            <option value="link">External Link</option>
            <option value="notes">Lecture Notes</option>
          </select>
        </div>

        <!-- Upload area -->
        <section class="upload-area">
          <div class="upload-inner">
            <p class="upload-main">Click to select file</p>
            <input type="file" name="material_file" id="material_file" class="input" style="margin-top: 10px;" required />
            <p class="upload-sub">
              Max file size: 500MB.
            </p>
          </div>
        </section>

        <!-- Save button -->
        <div class="page-actions">
          <button type="submit" name="save_materials" class="btn btn-primary">Upload & Notify Students</button>
        </div>
    </form>
  </main>
</div>
</body>
</html>
