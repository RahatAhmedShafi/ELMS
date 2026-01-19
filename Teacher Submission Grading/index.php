<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in and is a teacher
if (!isLoggedIn() || $_SESSION['user_role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['user_name'];

$message = "";
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_grade'])) {
    $submission_id = $_POST['submission_id'];
    $grade = $_POST['grade'];
    $feedback = $_POST['feedback'];

    try {
        $pdo->beginTransaction();

        // 1. Update submission
        $stmt = $pdo->prepare("UPDATE submissions SET grade = ?, feedback = ? WHERE id = ?");
        $stmt->execute([$grade, $feedback, $submission_id]);

        // 2. Fetch assignment title and student id for notification
        $stmt_info = $pdo->prepare("SELECT s.student_id, a.title FROM submissions s JOIN assignments a ON s.assignment_id = a.id WHERE s.id = ?");
        $stmt_info->execute([$submission_id]);
        $info = $stmt_info->fetch();

        if ($info) {
            $notif_msg = "Your submission for '" . $info['title'] . "' has been graded. Grade: " . $grade;
            $notif_link = "courses/course_dashboard.php"; // Link to dash for now

            $stmt_notif = $pdo->prepare("INSERT INTO dynamic_notifications (user_id, message, link) VALUES (?, ?, ?)");
            $stmt_notif->execute([$info['student_id'], $notif_msg, $notif_link]);
        }

        $pdo->commit();
        $message = "Grade submitted and student notified!";
        $status = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
        $status = "error";
    }
}

// Fetch submissions for this teacher's courses
$stmt_subs = $pdo->prepare("SELECT s.id, u.name as student_name, a.title as assignment_title 
                            FROM submissions s 
                            JOIN assignments a ON s.assignment_id = a.id 
                            JOIN users u ON s.student_id = u.id 
                            JOIN courses c ON a.course_id = c.id 
                            WHERE c.instructor_id = ? AND s.grade IS NULL");
$stmt_subs->execute([$teacher_id]);
$pending_submissions = $stmt_subs->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Submission Grading - EduHub Teacher</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-left">
    <div class="logo">EduHub Teacher</div>
  </div>
  <nav class="topbar-menu">
    <a href="../Teacher Dashboard/index.php">Dashboard</a>
    <a href="../Teacher Course Content Management/index.php">Courses</a>
    <a href="#">Calendar</a>
    <a href="#">Messages</a>
    <a href="../logout.php" style="color: #ef4444; font-weight: bold;">Logout</a>
  </nav>
  <div class="topbar-right">
    <div class="user-info" style="display: flex; align-items: center; gap: 10px;">
        <span><?php echo htmlspecialchars($teacher_name); ?></span>
        <div class="avatar" style="width: 32px; height: 32px; background: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
            <?php echo strtoupper(substr($teacher_name, 0, 1)); ?>
        </div>
    </div>
  </div>
</header>

<main class="main">
    <?php
    $stmt_courses = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ?");
    $stmt_courses->execute([$teacher_id]);
    $has_courses = $stmt_courses->fetchColumn() > 0;
    ?>

    <?php if (!$has_courses): ?>
        <div class="setup-hint" style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 25px; border-radius: 12px; text-align: center; margin-bottom: 30px; width: 100%;">
            <h3 style="color: #1e40af; margin-bottom: 10px;">No Courses Found</h3>
            <p style="color: #1d4ed8; margin-bottom: 20px;">You haven't assigned any courses to yourself yet. Would you like to set up the <strong>Web Development with PHP</strong> demo course?</p>
            <a href="../setup_demo_course.php" class="btn btn-primary" style="display: inline-block; text-decoration: none; background: #2094f3; color: white; padding: 10px 20px; border-radius: 8px;">Set Up Demo Course</a>
        </div>
    <?php endif; ?>

    <!-- Left side: grading form -->
    <section class="grading-panel">
      <h1 class="page-title">Submission Grading</h1>
      <p class="page-subtitle">
        Review student submissions and provide feedback.
      </p>

      <?php if ($message): ?>
        <div class="alert <?php echo $status === 'success' ? 'alert-success' : 'alert-danger'; ?>" style="padding: 15px; margin-top: 20px; border-radius: 8px; <?php echo $status === 'success' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
          <?php echo $message; ?>
        </div>
      <?php endif; ?>

      <form method="POST">
          <div class="form-group" style="margin-top: 20px;">
            <label for="submission">Select Submission</label>
            <select name="submission_id" id="submission" class="input" style="width: 100%; border-radius: 8px;" required>
                <option value="">-- Choose Submission --</option>
                <?php foreach ($pending_submissions as $sub): ?>
                    <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['student_name'] . ' - ' . $sub['assignment_title']); ?></option>
                <?php endforeach; ?>
                <?php if (empty($pending_submissions)): ?>
                    <option value="" disabled>No pending submissions</option>
                <?php endif; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="grade">Grade (Score)</label>
            <input name="grade" id="grade" class="input" type="text" placeholder="e.g. 95/100" required>
          </div>

          <div class="form-group">
            <label for="feedback">Feedback</label>
            <textarea name="feedback" id="feedback" class="textarea" placeholder="Provide constructive feedback..." required></textarea>
          </div>

          <button type="submit" name="submit_grade" class="btn btn-primary submit-btn">Submit Grade</button>
      </form>
    </section>

    <!-- Right side: chat -->
    <section class="chat-panel">
      <h3 class="chat-title">Direct Message</h3>
      <p class="chat-name">Alex Turner</p>

      <div class="chat-bubble-row">
        <div class="chat-avatar" style="background: #34d399;">A</div>
        <div class="chat-bubble">
          <p>
            Hi Professor, I've submitted my final project. Could you please let me
            know if there are any issues?
          </p>
        </div>
      </div>

      <div class="chat-input-row" style="margin-top: auto;">
        <div class="chat-avatar small" style="background: #6366f1; color: white;"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
        <div class="chat-input-wrap">
          <input class="chat-input" type="text" placeholder="Type your message..." />
        </div>
      </div>
    </section>
  </div>
</main>
</body>
</html>
