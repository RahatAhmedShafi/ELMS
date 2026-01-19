<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in
if (!isLoggedIn() || $_SESSION['user_role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_name = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Assignment Saved - EduHub Teacher</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <style> body { font-family: 'Outfit', sans-serif; } </style>
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="teacher-box">
      <div class="teacher-avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
      <div class="teacher-meta">
        <div class="name"><?php echo htmlspecialchars($teacher_name); ?></div>
        <div class="role">Teacher</div>
      </div>
    </div>
    <nav class="nav-list">
      <div class="nav-item"><a href="../Teacher Dashboard/index.php" style="color: black; text-decoration: none;">Dashboard</a></div>
      <div class="nav-item"><a href="../Teacher Course Content Management/index.php" style="color: black; text-decoration: none;">Courses</a></div>
      <div class="nav-item logout"><a href="../logout.php" style="color: #ef4444; text-decoration: none; font-weight: bold;">Logout</a></div>
    </nav>
  </aside>

  <main class="center-page">
    <h1 class="center-title">Assignment Changes Saved</h1>
    <p class="center-subtitle">
      Your changes to the assignment have been successfully saved.
    </p>
    <a href="../Teacher Dashboard/index.php" class="btn btn-primary" style="text-decoration: none; display: inline-block;">Return to Dashboard</a>
  </main>
</div>
</body>
</html>
