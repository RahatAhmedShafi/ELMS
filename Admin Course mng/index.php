<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in and is an admin
if (!isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch courses
$stmt = $pdo->query("SELECT c.*, cat.name as category_name, u.name as instructor_name 
                    FROM courses c 
                    LEFT JOIN categories cat ON c.category_id = cat.id 
                    LEFT JOIN users u ON c.instructor_id = u.id");
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Courses - EduHub Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo">EduHub Admin</div>

    <nav class="nav-list">
      <div class="nav-item"><a href="../Admin Dashboard/index.php">Dashboard</a></div>
      <div class="nav-item active"><a href="index.php">Courses</a></div>
      <div class="nav-item"><a href="../Admin User mng/index.php">Users</a></div>
      <div class="nav-item"><a href="../Admin Instructor Applications/index.php">Instructors</a></div>
      <div class="nav-item"><a href="../Admin Certificate Templates/index.php">Certificates</a></div>
      <div class="nav-item"><a href="../Admin Course Categories/index.php">Categories</a></div>
      <div class="nav-item logout"><a href="../logout.php">Logout</a></div>
    </nav>

    <div class="side-footer">
      <button class="link-btn">Help and Support</button>
    </div>
  </aside>

  <!-- Main -->
  <main class="main">
    <header class="main-header">
      <h1 class="page-title">Manage Courses</h1>
      <button class="btn btn-light" onclick="alert('Please use an Instructor account to create new courses.')">New Course</button>
    </header>
    
    <?php if (isset($_GET['success'])): ?>
        <div style="padding: 10px; background-color: #d1fae5; color: #065f46; border-radius: 4px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div style="padding: 10px; background-color: #fee2e2; color: #991b1b; border-radius: 4px; margin-bottom: 20px;">
            <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Table -->
    <section class="table-box">
      <div class="table-header">
        <div>Course Name</div>
        <div>Category</div>
        <div>Instructor</div>
        <div>Status</div>
        <div>Actions</div>
      </div>

      <?php foreach ($courses as $course): ?>
      <div class="table-row">
        <div><?php echo htmlspecialchars($course['title']); ?></div>
        <div class="link"><?php echo htmlspecialchars($course['category_name'] ?? 'Uncategorized'); ?></div>
        <div class="link"><?php echo htmlspecialchars($course['instructor_name'] ?? 'Unknown'); ?></div>
        <div><span class="pill <?php echo $course['status'] == 'published' ? 'active' : 'inactive'; ?>"><?php echo ucfirst($course['status']); ?></span></div>
        <div class="actions" style="display: flex; gap: 10px;">
            <?php if ($course['status'] == 'published'): ?>
                <a href="toggle_status.php?id=<?php echo $course['id']; ?>&status=draft" style="color: #f59e0b; font-weight: 500;">Unpublish</a>
            <?php else: ?>
                <a href="toggle_status.php?id=<?php echo $course['id']; ?>&status=published" style="color: #10b981; font-weight: 500;">Publish</a>
            <?php endif; ?>
            <a href="delete_course.php?id=<?php echo $course['id']; ?>" style="color: #ef4444; font-weight: 500;" onclick="return confirm('Are you sure you want to delete this course?');">Delete</a>
        </div>
      </div>
      <?php endforeach; ?>

      <?php if (empty($courses)): ?>
          <div class="table-row" style="grid-column: 1 / -1; justify-content: center; padding: 40px;">
              No courses found.
          </div>
      <?php endif; ?>
    </section>
  </main>
</div>
</body>
</html>
