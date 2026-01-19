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

// Get assignment ID from URL if available
$assignment_id = $_GET['id'] ?? null;
$assignment = null;

if ($assignment_id) {
    $stmt = $pdo->prepare("SELECT a.*, c.title as course_title FROM assignments a JOIN courses c ON a.course_id = c.id WHERE a.id = ?");
    $stmt->execute([$assignment_id]);
    $assignment = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title>Assignment Submission - EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./styles/styles.css" />
  <style>
    body { font-family: 'Outfit', sans-serif; }
  </style>
</head>
<body>
  <div class="submit-assignmnet">
    <div class="depth-frame">
      <div class="div">
        <?php include '../includes/header.php'; ?>

        <div class="depth-frame-wrapper">
          <div class="depth-frame-7">
            <div class="depth-frame-8">
              <div class="depth-frame-9">
                <div class="div-wrapper">
                  <div class="text-wrapper-3">Assignment Submission</div>
                </div>
                <div class="depth-frame-10">
                  <div class="text-wrapper-4">Course: <?php echo htmlspecialchars($assignment['course_title'] ?? 'Select Course'); ?></div>
                </div>
                <div style="margin-left: auto;">
                  <a href="../courses/view.php?id=<?php echo $assignment['course_id']; ?>" style="text-decoration: none; background: #f1f5f9; padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; color: #1e293b;">← Back to Course</a>
                </div>
              </div>
            </div>
            
            <?php if ($assignment): ?>
            <div class="depth-frame-11">
              <div class="text-wrapper-5">Instructions: <?php echo htmlspecialchars($assignment['title']); ?></div>
            </div>
            <div class="depth-frame-12">
              <p class="p">
                <?php echo nl2br(htmlspecialchars($assignment['description'] ?? 'Please submit your assignment by the deadline.')); ?>
              </p>
            </div>
            
            <form action="submit.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" value="<?php echo $assignment_id; ?>">
                
                <div class="depth-frame-13">
                  <div class="text-wrapper-5">Upload Files</div>
                </div>
                <div class="depth-frame-14">
                  <div class="depth-frame-15">
                    <div class="depth-frame-16">
                      <div class="depth-frame-17">
                        <p class="text-wrapper-6">Select your submission file</p>
                      </div>
                      <input type="file" name="submission_file" required style="margin-top: 10px;">
                    </div>
                  </div>
                </div>

                <div class="depth-frame-11">
                  <div class="text-wrapper-5">Comments</div>
                </div>
                <div class="depth-frame-21">
                  <div class="depth-frame-22">
                    <textarea name="comments" class="depth-frame-23" placeholder="Add your comments here..."></textarea>
                  </div>
                </div>

                <div class="depth-frame-24">
                  <div class="depth-frame-25">
                    <button type="submit" class="depth-frame-20" style="width: 100%; border: none; background-color: #6366f1; color: white; border-radius: 8px; padding: 12px; cursor: pointer; font-weight: 600;">
                      Submit Assignment
                    </button>
                  </div>
                </div>
            </form>
            <?php else: ?>
                <div class="depth-frame-12">
                    <p class="p">No assignment selected. Please go to your <a href="../Dashboard/index.php">Dashboard</a> to select an assignment.</p>
                </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
