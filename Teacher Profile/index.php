<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

// For this page, we might want to view a specific teacher's profile or the logged-in teacher's profile
$teacher_id = $_GET['id'] ?? ($_SESSION['user_role'] === 'teacher' ? $_SESSION['user_id'] : null);

if (!$teacher_id) {
    header("Location: ../Dashboard/index.php");
    exit();
}

// Fetch teacher info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    die("Teacher not found.");
}

// Fetch professional info from user_profiles if available
$stmt_profile = $pdo->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
$stmt_profile->execute([$teacher_id]);
$profile = $stmt_profile->fetch();

// Fetch courses taught
$stmt_courses = $pdo->prepare("SELECT * FROM courses WHERE instructor_id = ?");
$stmt_courses->execute([$teacher_id]);
$courses = $stmt_courses->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($teacher['name']); ?> - Profile | EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <style>
    body { font-family: 'Outfit', sans-serif; }
    .topbar-menu a { text-decoration: none; color: inherit; margin-right: 15px; }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="topbar-left">
      <div class="logo">EduHub</div>
      <nav class="topbar-menu">
        <a href="../<?php echo $_SESSION['user_role'] === 'teacher' ? 'Teacher Dashboard' : 'Dashboard'; ?>/index.php">Dashboard</a>
        <a href="../courses/index.php">Courses</a>
      </nav>
    </div>
    <div class="topbar-right">
      <div class="user-display" style="display: flex; align-items: center; gap: 10px;">
          <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
          <div class="avatar" style="width: 32px; height: 32px; background: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
          </div>
      </div>
    </div>
  </header>

  <main class="profile-main">
    <section class="profile-header">
      <div class="avatar-big" style="width: 100px; height: 100px; background: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: bold;">
        <?php echo strtoupper(substr($teacher['name'], 0, 1)); ?>
      </div>
      <div class="profile-meta">
        <h2><?php echo htmlspecialchars($teacher['name']); ?></h2>
        <p class="profile-role"><?php echo htmlspecialchars($profile['bio'] ?? 'Professor at EduHub'); ?></p>
        <p class="profile-joined">Joined <?php echo date('Y', strtotime($teacher['created_at'])); ?></p>
      </div>
      <?php if ($teacher_id == $_SESSION['user_id']): ?>
      <div class="profile-edit-wrap">
        <button class="btn btn-light full">Edit Profile</button>
      </div>
      <?php endif; ?>
    </section>

    <nav class="profile-tabs">
      <a href="#" class="tab active">About</a>
      <a href="#" class="tab">Courses</a>
      <a href="#" class="tab">Reviews</a>
    </nav>

    <hr class="divider">

    <section class="profile-section">
      <h3>Biography</h3>
      <p>
        <?php echo nl2br(htmlspecialchars($profile['bio'] ?? 'Dedicated professor with a passion for teaching and sharing knowledge with students at EduHub.')); ?>
      </p>
    </section>

    <section class="profile-section">
      <h3>Courses Taught</h3>
      <div class="courses-row" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <?php foreach ($courses as $course): ?>
        <a href="../courses/view.php?id=<?php echo $course['id']; ?>" class="course-chip" style="text-decoration: none; color: inherit; padding: 10px 15px; background: #f3f4f6; border-radius: 20px; display: flex; align-items: center; gap: 8px;">
          <span class="course-icon" style="width: 10px; height: 10px; background: #6366f1; border-radius: 50%;"></span>
          <?php echo htmlspecialchars($course['title']); ?>
        </a>
        <?php endforeach; ?>
        <?php if (empty($courses)): ?>
            <p>No courses listed yet.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="profile-section">
      <h3>Student Feedback</h3>
      <div class="rating-row">
        <div class="rating-main">
          <div class="rating-score">4.9</div>
          <div class="rating-stars">★★★★★</div>
          <div class="rating-count">Based on your teaching excellence</div>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
