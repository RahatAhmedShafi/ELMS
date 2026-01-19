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
$user_role = $_SESSION['user_role'];
$user_email = $_SESSION['user_email'];

// Fetch profile info
$stmt = $pdo->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
$stmt->execute([$user_id]);
$profile = $stmt->fetch();

// Fetch course history (enrollments)
$stmt_courses = $pdo->prepare("SELECT c.title, u.name as instructor_name, e.status, e.enrolled_at 
                               FROM enrollments e 
                               JOIN courses c ON e.course_id = c.id 
                               JOIN users u ON c.instructor_id = u.id 
                               WHERE e.student_id = ?");
$stmt_courses->execute([$user_id]);
$course_history = $stmt_courses->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title>My Profile - EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./styles/styles.css" />
  <style>
    body { font-family: 'Outfit', sans-serif; }
    .logout-btn { color: #ef4444 !important; font-weight: bold; }
  </style>
</head>
<body>
  <div class="student-profile">
    <div class="depth-frame">
      <div class="div">
        <div class="depth-frame-2">
          <div class="depth-frame-3">
            <div class="depth-frame-6">
              <div class="depth-frame-9">
                <div class="depth-frame-8">
                  <div class="text-wrapper-2"><a href="../<?php echo $user_role == 'admin' ? 'Admin Dashboard' : ($user_role == 'teacher' ? 'Teacher Dashboard' : 'Dashboard'); ?>/index.php" style="color: black;" >Dashboard</a></div>
                </div>
              </div>
              <div class="depth-frame-10">
                <div class="depth-frame-8">
                  <div class="text-wrapper-2"><a href="../courses/index.php"style="color: black;">Courses</a></div>
                </div>
              </div>
              <div class="depth-frame-10">
                <div class="depth-frame-8">
                  <div class="text-wrapper-4"><a href="../logout.php" class="logout-btn">Log out</a></div>
                </div>
              </div>
            </div>
          </div>
          <div class="depth-frame-11">
            <div class="depth-frame-12">
              <div class="depth-frame-13">
                <div class="depth-frame-14">
                  <div class="text-wrapper-5">Profile Settings</div>
                </div>
                <div class="depth-frame-8">
                  <p class="p">Manage your account settings and personal information</p>
                </div>
              </div>
            </div>
            <div class="depth-frame-15">
              <div class="depth-frame-16">
                <div class="depth-frame-17">
                  <div class="avatar-big" style="width: 80px; height: 80px; background: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: bold;">
                    <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                  </div>
                  <div class="depth-frame-18">
                    <div class="depth-frame-19">
                      <div class="text-wrapper-6"><?php echo htmlspecialchars($user_name); ?></div>
                    </div>
                    <div class="depth-frame-20">
                      <div class="text-wrapper-7"><?php echo ucfirst($user_role); ?></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <?php if (isset($_GET['status'])): ?>
                <div class="status-msg" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; <?php echo $_GET['status'] === 'success' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
                    <?php echo $_GET['status'] === 'success' ? 'Profile updated successfully!' : 'Error updating profile. Please try again.'; ?>
                </div>
            <?php endif; ?>

            <div class="depth-frame-23">
              <div class="text-wrapper-6">Personal Information</div>
            </div>
            
            <form action="update_profile.php" method="POST">
                <div class="depth-frame-24">
                  <div class="depth-frame-25">
                    <div class="depth-frame-26"><div class="text-wrapper-10">Full Name</div></div>
                    <div class="depth-frame-27">
                      <input type="text" name="name" class="input-field" value="<?php echo htmlspecialchars($user_name); ?>" required />
                    </div>
                  </div>
                </div>
                <div class="depth-frame-24">
                  <div class="depth-frame-25">
                    <div class="depth-frame-26"><div class="text-wrapper-10">Email</div></div>
                    <div class="depth-frame-27">
                      <input type="email" name="email" class="input-field" value="<?php echo htmlspecialchars($user_email); ?>" readonly />
                    </div>
                  </div>
                </div>
                <div class="depth-frame-24">
                  <div class="depth-frame-25">
                    <div class="depth-frame-26"><div class="text-wrapper-10">Bio</div></div>
                    <div class="depth-frame-27">
                      <textarea name="bio" class="input-field" style="height: 80px;"><?php echo htmlspecialchars($profile['bio'] ?? ''); ?></textarea>
                    </div>
                  </div>
                </div>
                <div class="depth-frame-48">
                  <button type="submit" class="depth-frame-22" style="border: none; background: #6366f1; color: white; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600;">
                    Save Profile
                  </button>
                </div>
            </form>

            <div class="depth-frame-23">
              <div class="text-wrapper-6">Course History</div>
            </div>
            <div class="depth-frame-28">
              <div class="depth-frame-29">
                <div class="depth-frame-30">
                  <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid #eee;">
                            <th style="padding: 10px;">Course</th>
                            <th style="padding: 10px;">Instructor</th>
                            <th style="padding: 10px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($course_history as $row): ?>
                        <tr style="border-bottom: 1px solid #f9f9f9;">
                            <td style="padding: 10px;"><?php echo htmlspecialchars($row['title']); ?></td>
                            <td style="padding: 10px;"><?php echo htmlspecialchars($row['instructor_name']); ?></td>
                            <td style="padding: 10px;"><span class="status-badge"><?php echo ucfirst($row['status']); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($course_history)): ?>
                        <tr><td colspan="3" style="text-align: center; padding: 20px;">No course history found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
