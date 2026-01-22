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

// Fetch users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users - EduHub Admin</title>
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
      <div class="nav-item active"><a href="index.php">Users</a></div>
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
    <header class="page-header">
      <h1 class="page-title">Manage Users</h1>
      <p class="page-subtitle">Total Users: <?php echo count($users); ?></p>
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
        <div>Name</div>
        <div>Email</div>
        <div>Role</div>
        <div>Status</div>
        <div>Joined Date</div>
        <div>Actions</div>
      </div>

      <?php foreach ($users as $user): ?>
      <div class="table-row">
        <div><?php echo htmlspecialchars($user['name']); ?></div>
        <div class="link"><?php echo htmlspecialchars($user['email']); ?></div>
        <div><span class="pill"><?php echo ucfirst($user['role']); ?></span></div>
        <div><span class="pill <?php echo $user['status'] == 'active' ? 'active' : ($user['status'] == 'pending' ? 'pending' : 'inactive'); ?>"><?php echo ucfirst($user['status']); ?></span></div>
        <div><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></div>
        <div class="actions" style="display: flex; gap: 10px;">
            <?php if ($user['status'] == 'active'): ?>
                <a href="toggle_status.php?id=<?php echo $user['id']; ?>&status=suspended" style="color: #f59e0b; font-weight: 500;">Suspend</a>
            <?php else: ?>
                <a href="toggle_status.php?id=<?php echo $user['id']; ?>&status=active" style="color: #10b981; font-weight: 500;">Activate</a>
            <?php endif; ?>
            <a href="delete_user.php?id=<?php echo $user['id']; ?>" style="color: #ef4444; font-weight: 500;" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
        </div>
      </div>
      <?php endforeach; ?>
    </section>
  </main>
</div>
</body>
</html>
