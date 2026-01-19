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

// Fetch courses taught by this teacher
$stmt = $pdo->prepare("SELECT c.*, cat.name as category_name FROM courses c 
                       LEFT JOIN categories cat ON c.category_id = cat.id 
                       WHERE c.instructor_id = ?");
$stmt->execute([$teacher_id]);
$courses = $stmt->fetchAll();

// Fetch some stats (simplified for now)
$enrollment_count = $pdo->prepare("SELECT COUNT(*) FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.instructor_id = ?");
$enrollment_count->execute([$teacher_id]);
$total_students = $enrollment_count->fetchColumn();

// Mock statistics
$stats = [
    'avg_quiz' => '85%',
    'assign_comp' => '92%',
    'total_students' => $total_students
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Teacher Dashboard - EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div id="app">

    <!-- Top Navbar -->
    <header id="topbar">
      <div class="logo">EduHub Teacher</div>
      <nav class="top-nav">
        <a href="index.php" class="active">Dashboard</a>
        <a href="../Teacher Course Content Management/index.php">Courses</a>
        <a href="#">Calendar</a>
        <a href="#">Messages</a>
      </nav>
      <div class="top-right">
        <div class="user-display">
            <span><?php echo htmlspecialchars($teacher_name); ?></span>
            <div class="avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
        </div>
      </div>
    </header>

    <div id="layout">
      <!-- Sidebar -->
      <aside id="sidebar">
        <nav class="side-nav">
          <a href="index.php" class="side-link active">Dashboard</a>
          <a href="../Teacher Course Content Management/index.php" class="side-link">Manage Courses</a>
          <a href="../Teacher Create Quiz/index.php" class="side-link">Create Quiz</a>
          <a href="../Teacher Create Assignment/index.php" class="side-link">Create Assignment</a>
          <a href="../Teacher Submission Grading/index.php" class="side-link">Grading</a>
          <a href="../Teacher Profile/index.php" class="side-link">My Profile</a>
          <a href="../logout.php" class="side-link logout-link">Log Out</a>
        </nav>
      </aside>

      <!-- Main Content -->
      <main id="main">
        <section class="section">
          <h1>Teacher Dashboard</h1>
          <p class="subtitle">Welcome back, Prof. <?php echo htmlspecialchars($teacher_name); ?></p>
        </section>

        <!-- Quick Summary -->
        <section class="section">
          <div class="stats-overview">
            <div class="stat-box">
                <span class="stat-label">Total Students</span>
                <span class="stat-value"><?php echo $stats['total_students']; ?></span>
            </div>
          </div>

          <h2>Your Courses</h2>
          <div class="card-row">
            <?php foreach ($courses as $course): ?>
            <div class="course-card">
              <div class="course-text">
                <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                <p>Category: <?php echo htmlspecialchars($course['category_name'] ?? 'Uncategorized'); ?></p>
                <button class="btn">Manage Content</button>
              </div>
              <div class="course-image" style="background-image: url('../courses/thumbnails/<?php echo $course['thumbnail'] ?? 'default.png'; ?>');"></div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($courses)): ?>
                <div class="course-card">
                  <div class="course-text">
                    <h3>No Courses Yet</h3>
                    <p>Start by creating your first course content.</p>
                    <a href="../Teacher Course Content Management/index.php" class="btn" style="text-decoration: none; display: inline-block;">Create Course</a>
                  </div>
                </div>
            <?php endif; ?>
          </div>
        </section>

        <!-- Calendar (Simplified) -->
        <section class="section">
          <h2>Upcoming Deadlines</h2>
          <div class="calendar-placeholder">
             <p>Calendar visualization integration coming soon.</p>
          </div>
        </section>
      </main>
    </div>
  </div>
</body>
</html>

