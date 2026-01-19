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

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Course Categories - EduHub Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <!-- Left sidebar -->
  <aside class="sidebar">
    <div class="logo">EduHub Admin</div>

    <nav class="nav-list">
      <div class="nav-item"><a href="../Admin Dashboard/index.php">Dashboard</a></div>
      <div class="nav-item"><a href="../Admin Course mng/index.php">Courses</a></div>
      <div class="nav-item"><a href="../Admin User mng/index.php">Users</a></div>
      <div class="nav-item"><a href="../Admin Instructor Applications/index.php">Instructors</a></div>
      <div class="nav-item"><a href="../Admin Certificate Templates/index.php">Certificates</a></div>
      <div class="nav-item active"><a href="index.php">Categories</a></div>
      <div class="nav-item logout"><a href="../logout.php">Logout</a></div>
    </nav>

    <div class="side-footer">
      <button class="link-btn">Help and Support</button>
    </div>
  </aside>

  <!-- Main content -->
  <main class="main">
    <header class="main-header">
      <h1 class="page-title">Course Categories</h1>
      <button class="btn btn-light">Add Category</button>
    </header>

    <section class="table-box">
      <div class="table-header">
        <div>Category Name</div>
        <div>Description</div>
        <div>Actions</div>
      </div>

      <?php foreach ($categories as $cat): ?>
      <div class="table-row">
        <div><?php echo htmlspecialchars($cat['name']); ?></div>
        <div><?php echo htmlspecialchars($cat['description'] ?? 'No description'); ?></div>
        <div class="actions"><a href="#">Edit</a> | <a href="#">Delete</a></div>
      </div>
      <?php endforeach; ?>

      <?php if (empty($categories)): ?>
          <div class="table-row" style="grid-column: 1 / -1; justify-content: center; padding: 40px;">
              No categories found.
          </div>
      <?php endif; ?>
    </section>
  </main>
</div>
</body>
</html>
