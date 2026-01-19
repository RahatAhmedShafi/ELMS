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

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch enrollment stats
$stmt_enrolled = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ?");
$stmt_enrolled->execute([$user_id]);
$enrolled_count = $stmt_enrolled->fetchColumn();

// Fetch upcoming assignments
$stmt_assign = $pdo->prepare("SELECT a.*, c.title as course_title 
                              FROM assignments a 
                              JOIN courses c ON a.course_id = c.id 
                              JOIN enrollments e ON c.id = e.course_id 
                              WHERE e.student_id = ? AND a.due_date > NOW() 
                              ORDER BY a.due_date ASC LIMIT 3");
$stmt_assign->execute([$user_id]);
$upcoming_assignments = $stmt_assign->fetchAll();

// Fetch active course (most recent enrollment)
$stmt_active = $pdo->prepare("SELECT c.* FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE e.student_id = ? ORDER BY e.enrolled_at DESC LIMIT 1");
$stmt_active->execute([$user_id]);
$active_course = $stmt_active->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title>Learning Progress - EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./styles/styles.css" />
  <style>
    body { font-family: 'Outfit', sans-serif; }
    .nav-item-link { text-decoration: none; color: inherit; display: flex; align-items: center; width: 100%; }
  </style>
</head>
<body>
  <div class="progress-bar">
    <div class="depth-frame">
      <div class="div-wrapper">
        <div class="div">
          <div class="depth-frame-wrapper">
            <div class="depth-frame-2">
              <div class="depth-frame-3">
                <div class="depth-frame-4">
                  <div class="avatar-circle" style="width: 40px; height: 40px; background: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                  </div>
                  <div class="depth-frame-5">
                    <div class="text-wrapper"><?php echo htmlspecialchars($user_name); ?></div>
                  </div>
                </div>
                <div class="depth-frame-6">
                  <div class="depth-frame-7">
                    <a href="../Student Profile/index.php" class="nav-item-link">
                      <div class="depth-frame-8"><div class="text-wrapper-2">Profile</div></div>
                    </a>
                  </div>
                  <div class="depth-frame-7">
                    <a href="../Dashboard/index.php" class="nav-item-link">
                      <div class="depth-frame-8"><div class="text-wrapper-2">Dashboard</div></div>
                    </a>
                  </div>
                  <div class="depth-frame-9">
                    <a href="../courses/index.php" class="nav-item-link">
                      <div class="depth-frame-8"><div class="text-wrapper-2">Courses</div></div>
                    </a>
                  </div>
                  <div class="depth-frame-9">
                    <a href="../logout.php" class="nav-item-link" style="color: #ef4444; font-weight: bold;">
                      <div class="depth-frame-8"><div class="text-wrapper-2">Logout</div></div>
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="depth-frame-11">
            <div class="depth-frame-12">
              <div class="depth-frame-13">
                <div class="text-wrapper-4">My Learning Path</div>
              </div>
            </div>
            
            <?php if ($active_course): ?>
            <div class="depth-frame-14">
              <div class="text-wrapper-5">In Progress</div>
            </div>
            <div class="depth-frame-15">
              <div class="depth-frame-16">
                <div class="depth-frame-17">
                  <div class="depth-frame-18">
                    <div class="div-wrapper">
                      <div class="text-wrapper-7"><?php echo htmlspecialchars($active_course['title']); ?></div>
                    </div>
                    <div class="div-wrapper">
                      <p class="text-wrapper-6"><?php echo htmlspecialchars(substr($active_course['description'], 0, 100)) . '...'; ?></p>
                    </div>
                  </div>
                  <div class="depth-frame-19">
                    <a href="../courses/view.php?id=<?php echo $active_course['id']; ?>" style="text-decoration: none;">
                      <div class="depth-frame-20">
                        <div class="text-wrapper-8">Continue</div>
                      </div>
                    </a>
                  </div>
                </div>
              </div>
            </div>

            <div class="depth-frame-22">
              <div class="depth-frame-23">
                <div class="depth-frame-8">
                  <div class="text-wrapper-9">Course Progress</div>
                </div>
                <div class="depth-frame-24">
                  <div class="text-wrapper-10">45%</div>
                </div>
              </div>
              <div class="depth-frame-25">
                <div class="depth-frame-26" style="width: 45%;"></div>
              </div>
            </div>
            <?php else: ?>
                <div class="depth-frame-15">
                    <p style="padding: 20px;">No courses in progress. Explore our <a href="../courses/index.php">Catalog</a>.</p>
                </div>
            <?php endif; ?>

            <div class="depth-frame-14">
              <div class="text-wrapper-5">Upcoming Deadlines</div>
            </div>
            <?php foreach ($upcoming_assignments as $assign): ?>
            <div class="depth-frame-27">
              <div class="depth-frame-29">
                <div class="depth-frame-8">
                  <div class="text-wrapper-9"><?php echo htmlspecialchars($assign['title']); ?></div>
                </div>
                <div class="depth-frame-30">
                  <div class="text-wrapper-6">Due <?php echo date('M d', strtotime($assign['due_date'])); ?> (<?php echo htmlspecialchars($assign['course_title']); ?>)</div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($upcoming_assignments)): ?>
                <div style="padding: 10px 20px; color: #666;">No upcoming deadlines.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
