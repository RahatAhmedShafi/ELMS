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
// Fetch templates
$stmt = $pdo->query("SELECT * FROM certificate_templates ORDER BY updated_at DESC");
$templates = $stmt->fetchAll();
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
      <a href="add_template.php" class="btn btn-light" style="text-decoration: none; display: inline-block; padding: 10px 20px;">New Template</a>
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

    <section class="templates-section">
      <h2 class="section-title">Templates</h2>

      <div class="table-box">
        <div class="table-header">
          <div>Name</div>
          <div>Status</div>
          <div>Last Updated</div>
          <div>Actions</div>
        </div>

        <?php foreach ($templates as $template): ?>
        <div class="table-row">
          <div><?php echo htmlspecialchars($template['name']); ?></div>
          <div><span class="pill <?php echo $template['status'] == 'active' ? 'active' : 'inactive'; ?>"><?php echo ucfirst($template['status']); ?></span></div>
          <div><?php echo date('Y-m-d', strtotime($template['updated_at'])); ?></div>
          <div class="actions">
            <a href="edit_template.php?id=<?php echo $template['id']; ?>" style="color: #6366f1; margin-right: 10px;">Edit</a>
            <a href="delete_template.php?id=<?php echo $template['id']; ?>" style="color: #ef4444;" onclick="return confirm('Are you sure you want to delete this template?');">Delete</a>
          </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($templates)): ?>
            <div class="table-row" style="grid-column: 1 / -1; justify-content: center; padding: 40px;">
                No templates found.
            </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
</div>
</body>
</html>
