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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Certificate Templates - EduHub Admin</title>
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
      <div class="nav-item"><a href="../Admin Course mng/index.php">Courses</a></div>
      <div class="nav-item"><a href="../Admin User mng/index.php">Users</a></div>
      <div class="nav-item"><a href="../Admin Instructor Applications/index.php">Instructors</a></div>
      <div class="nav-item active"><a href="index.php">Certificates</a></div>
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
      <h1 class="page-title">Certificate Templates</h1>
      <button class="btn btn-light">New Template</button>
    </header>

    <section class="templates-section">
      <h2 class="section-title">Templates</h2>

      <div class="table-box">
        <div class="table-header">
          <div>Name</div>
          <div>Status</div>
          <div>Last Updated</div>
          <div>Actions</div>
        </div>

        <div class="table-row">
          <div>Certificate of Completion</div>
          <div><span class="pill active">Active</span></div>
          <div>2026-01-19</div>
          <div class="actions"><a href="#">Edit</a></div>
        </div>

        <div class="table-row">
          <div>Certificate of Achievement</div>
          <div><span class="pill inactive">Inactive</span></div>
          <div>2026-01-18</div>
          <div class="actions"><a href="#">Edit</a></div>
        </div>
      </div>
    </section>
  </main>
</div>
</body>
</html>
