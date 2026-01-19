<?php
session_start();
require_once '../config/db.php';

$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    header("Location: ../courses/index.php");
    exit;
}

// Fetch course details
$stmt = $pdo->prepare("SELECT c.*, cat.name as category_name, u.name as instructor_name 
                       FROM courses c 
                       JOIN categories cat ON c.category_id = cat.id 
                       JOIN users u ON c.instructor_id = u.id 
                       WHERE c.id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header("Location: ../courses/index.php");
    exit;
}

// Check if already enrolled
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    if ($stmt->fetch()) {
        header("Location: ../courses/course_dashboard.php?id=" . $course_id);
        exit();
    }
}
$is_enrolled = false;
?>
<!DOCTYPE html>
<html>
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title>Enrollment Summary</title>
    <link rel="stylesheet" href="./styles/styles.css" />
  </head>
  <body>
    <div class="enrollment-summary">
      <div class="depth-frame">
        <div class="div">
          <?php include '../includes/header.php'; ?>

          <div class="depth-frame-wrapper">
            <div class="depth-frame-7">
              <div class="depth-frame-8">
                <div class="depth-frame-9"><div class="text-wrapper-3">Enrollment Summary</div></div>
              </div>
              <div class="depth-frame-10"><div class="text-wrapper-4">Selected Course</div></div>
              
              <div class="depth-frame-11">
                <div class="depth-frame-3">
                  <div class="depth-frame-12"></div>
                  <div class="depth-frame-13">
                    <div class="div-wrapper"><div class="text-wrapper-5"><?php echo htmlspecialchars($course['title']); ?></div></div>
                    <div class="depth-frame-14"><div class="text-wrapper-6">Instructor: <?php echo htmlspecialchars($course['instructor_name']); ?></div></div>
                  </div>
                </div>
                <div class="div-wrapper">
                  <div class="element-wrapper">
                    <p class="element"><span class="span">৳</span> <span class="text-wrapper-7"><?php echo number_format($course['price'], 0); ?></span></p>
                  </div>
                </div>
              </div>

              <div class="depth-frame-19"><div class="text-wrapper-4">Total</div></div>
              <div class="depth-frame-20">
                <div class="depth-frame-21"><div class="text-wrapper-8">Subtotal</div></div>
                <div class="div-wrapper">
                  <div class="element-wrapper">
                    <p class="element"><span class="span">৳</span> <span class="text-wrapper-7"><?php echo number_format($course['price'], 0); ?></span></p>
                  </div>
                </div>
              </div>

              <div class="depth-frame-22">
                <?php if (false): // Already handled by redirect ?>
                    <button disabled class="depth-frame-23" style="width: 100%; border: none; cursor: default; background-color: #4CAF50; border-radius: 8px;">
                      <div class="depth-frame-24">
                        <div class="text-wrapper-9" style="color: white; text-align: center; padding: 12px;">Enrolled Successfully</div>
                      </div>
                    </button>
                <?php else: ?>
                    <form action="../enroll.php" method="POST">
                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                        <button type="submit" class="depth-frame-23" style="width: 100%; border: none; cursor: pointer; background-color: #2094f3; border-radius: 8px;">
                          <div class="depth-frame-24">
                            <div class="text-wrapper-9" style="color: white; text-align: center; padding: 12px;">Proceed to Enroll</div>
                          </div>
                        </button>
                    </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
