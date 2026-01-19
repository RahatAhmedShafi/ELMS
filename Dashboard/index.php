<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// If not logged in, redirect to login page
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

// Redirect if not a student (Admin and Teachers have their own dashboards)
if ($_SESSION['user_role'] === 'admin') {
    header("Location: ../Admin Dashboard/index.php");
    exit();
} elseif ($_SESSION['user_role'] === 'teacher') {
    header("Location: ../Teacher Dashboard/index.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch enrolled courses
$stmt = $pdo->prepare("SELECT c.*, cat.name as category_name, u.name as instructor_name 
                       FROM enrollments e 
                       JOIN courses c ON e.course_id = c.id 
                       LEFT JOIN categories cat ON c.category_id = cat.id 
                       JOIN users u ON c.instructor_id = u.id 
                       WHERE e.student_id = ?");
$stmt->execute([$student_id]);
$enrolled_courses = $stmt->fetchAll();

// Fetch upcoming assignments
$stmt_assign = $pdo->prepare("SELECT a.*, c.title as course_title 
                              FROM assignments a 
                              JOIN courses c ON a.course_id = c.id 
                              JOIN enrollments e ON c.id = e.course_id 
                              WHERE e.student_id = ? AND a.due_date > NOW() 
                              ORDER BY a.due_date ASC LIMIT 5");
$stmt_assign->execute([$student_id]);
$upcoming_assignments = $stmt_assign->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Dashboard - EduHub</title>
  <link rel="stylesheet" href="./styles/styles.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Outfit', sans-serif; }
  </style>
</head>
<body>
  <div class="dashboard">
<?php include '../includes/header.php'; ?>

    <main class="main-content">
      <div class="container">
        <section class="welcome-section fade-in">
          <h2 class="welcome-title">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h2>
          <p class="welcome-text">
            Here's a summary of your learning progress and upcoming tasks.
          </p>
        </section>

        <section class="section">
          <h2 class="section-title fade-in" style="animation-delay: 0.2s">
            My Enrolled Courses
          </h2>

          <div class="courses-grid">
            <?php foreach ($enrolled_courses as $course): ?>
            <a href="../courses/course_dashboard.php?id=<?php echo $course['id']; ?>" class="course-card fade-in" style="text-decoration: none; color: inherit;">
              <div class="course-image" style="background-image: url('../courses/thumbnails/<?php echo $course['thumbnail'] ?? 'default.png'; ?>');"></div>
              <div class="course-info">
                <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                <p class="course-instructor">Instructor: <?php echo htmlspecialchars($course['instructor_name']); ?></p>
              </div>
            </a>
            <?php endforeach; ?>

            <?php if (empty($enrolled_courses)): ?>
                <div class="course-card">
                  <div class="course-info">
                    <h3>No enrollments yet</h3>
                    <p>Browser our <a href="../courses/index.php">course catalog</a> to get started!</p>
                  </div>
                </div>
            <?php endif; ?>
          </div>
        </section>

        <section class="section">
          <h2 class="section-title fade-in" style="animation-delay: 1.4s">
            Upcoming Assignments
          </h2>

          <div class="assignments-table fade-in" style="animation-delay: 1.6s">
            <table>
              <thead>
                <tr>
                  <th>Assignment</th>
                  <th>Course</th>
                  <th>Due Date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($upcoming_assignments as $assign): ?>
                <tr>
                  <td><a href="../Assignment Submission/index.php?id=<?php echo $assign['id']; ?>" style="color: inherit;"><?php echo htmlspecialchars($assign['title']); ?></a></td>
                  <td class="text-muted"><?php echo htmlspecialchars($assign['course_title']); ?></td>
                  <td class="text-muted"><?php echo date('M d, Y', strtotime($assign['due_date'])); ?></td>
                  <td>
                    <span class="status-badge">Pending</span>
                  </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($upcoming_assignments)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 20px;">No upcoming assignments.</td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>
  </div>
</body>
</html>

