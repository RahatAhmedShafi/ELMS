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

// Fetch dynamic stats
$user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$course_count = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$enrollment_count = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();

// Fetch latest users
$stmt = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$latest_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-left">
    <div class="logo">EduHub Admin</div>
  </div>

  <nav class="topbar-menu">
    <div class="nav-item active"><a href="index.php">Dashboard</a></div>
    <div class="nav-item"><a href="../Admin Course mng/index.php">Courses</a></div>
    <div class="nav-item"><a href="../Admin User mng/index.php">Users</a></div>
    <div class="nav-item"><a href="../Admin Instructor Applications/index.php">Instructors</a></div>
    <div class="nav-item"><a href="../Admin Certificate Templates/index.php">Certificates</a></div>
    <div class="nav-item"><a href="../Admin Course Categories/index.php">Categories</a></div>
    <div class="nav-item logout"><a href="../logout.php">Logout</a></div>
  </nav>

  <div class="topbar-right">
    <div class="user-info">
        <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        <div class="avatar"></div>
    </div>
  </div>
</header>

<main class="main">
  <section class="page-header">
    <h1 class="page-title">Admin Dashboard Overview</h1>
    <p class="page-subtitle">
      Logged in as: <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
    </p>
  </section>

  <section class="summary-row">
    <div class="summary-card">
      <p class="summary-label">Active Users</p>
      <p class="summary-value"><?php echo $user_count; ?></p>
    </div>
    <div class="summary-card">
      <p class="summary-label">Total Courses</p>
      <p class="summary-value"><?php echo $course_count; ?></p>
    </div>
    <div class="summary-card">
      <p class="summary-label">Total Enrollments</p>
      <p class="summary-value"><?php echo $enrollment_count; ?></p>
    </div>
  </section>

  <section class="pending-section">
    <h2 class="section-title">Latest Registered Users</h2>
    <div class="table-box">
      <div class="table-header">
        <div>Name</div>
        <div>Email</div>
        <div>Role</div>
        <div>Status</div>
        <div>Actions</div>
      </div>

      <?php foreach ($latest_users as $user): ?>
      <div class="table-row">
        <div><?php echo htmlspecialchars($user['name']); ?></div>
        <div class="email"><?php echo htmlspecialchars($user['email']); ?></div>
        <div><span class="pill"><?php echo ucfirst($user['role']); ?></span></div>
        <div><span class="pill <?php echo $user['status'] == 'active' ? 'light' : 'suspended'; ?>"><?php echo ucfirst($user['status']); ?></span></div>
        <div><a href="../Admin User mng/index.php" class="link">Manage</a></div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
</body>
</html>

