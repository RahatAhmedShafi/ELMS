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
  <title>Submission Graded - EduHub Teacher</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <header class="topbar">
    <div class="topbar-left"><div class="logo">EduHub</div></div>
    <nav class="topbar-menu">
        <a href="../Teacher Dashboard/index.php" style="text-decoration: none; color: inherit; margin-right: 15px;">Dashboard</a>
        <a href="../Teacher Submission Grading/index.php" style="text-decoration: none; color: inherit;">Return to Grading</a>
    </nav>
  </header>

  <main class="main" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 70vh; text-align: center; padding: 20px;">
    <div style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);">
        <h1 style="color: #6366f1; margin-bottom: 20px;">Grading Successful!</h1>
        <p style="color: #6b7280; font-size: 1.1rem; margin-bottom: 30px;">
          The student's submission has been graded and feedback has been sent.
        </p>
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="../Teacher Submission Grading/index.php" class="btn btn-primary" style="background: #6366f1; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600;">Grade More</a>
            <a href="../Teacher Dashboard/index.php" class="btn btn-light" style="background: #f3f4f6; color: #374151; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600;">Go Home</a>
        </div>
    </div>
  </main>
</div>
</body>
</html>
