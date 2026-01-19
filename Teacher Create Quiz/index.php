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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_quiz'])) {
    $course_id = $_POST['course_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    // Questions array from form
    $questions_data = $_POST['questions'] ?? [];

    if (empty($questions_data)) {
         $message = "Please add at least one question to the quiz.";
         $status = "error";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insert into quizzes
            $stmt = $pdo->prepare("INSERT INTO quizzes (course_id, title, description) VALUES (?, ?, ?)");
            $stmt->execute([$course_id, $title, $description]);
            $quiz_id = $pdo->lastInsertId();

            // 2. Insert Questions and Options
            $stmt_q = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, points) VALUES (?, ?, ?, ?)");
            $stmt_opt = $pdo->prepare("INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");

            foreach ($questions_data as $q_idx => $q) {
                $q_text = $q['text'];
                $q_points = $q['points'] ?? 1;
                $q_type = 'multiple_choice';

                $stmt_q->execute([$quiz_id, $q_text, $q_type, $q_points]);
                $question_id = $pdo->lastInsertId();

                // Options
                if (isset($q['options']) && is_array($q['options'])) {
                    $correct_val = $q['correct_option'] ?? 0; // index of correct option (0-3)
                    foreach ($q['options'] as $o_idx => $o_text) {
                        $is_correct = ($o_idx == $correct_val) ? 1 : 0;
                        $stmt_opt->execute([$question_id, $o_text, $is_correct]);
                    }
                }
            }

            // 3. Fetch course title for notification
            $stmt_course = $pdo->prepare("SELECT title FROM courses WHERE id = ?");
            $stmt_course->execute([$course_id]);
            $course_name = $stmt_course->fetchColumn();

            // 4. Notify all enrolled students
            $stmt_students = $pdo->prepare("SELECT student_id FROM enrollments WHERE course_id = ?");
            $stmt_students->execute([$course_id]);
            $students = $stmt_students->fetchAll(PDO::FETCH_COLUMN);

            $notif_msg = "New quiz available in " . $course_name . ": " . $title;
            $notif_link = "courses/course_dashboard.php?id=" . $course_id;

            $stmt_notif = $pdo->prepare("INSERT INTO dynamic_notifications (user_id, message, link) VALUES (?, ?, ?)");
            foreach ($students as $student_id) {
                $stmt_notif->execute([$student_id, $notif_msg, $notif_link]);
            }

            $pdo->commit();
            $message = "Quiz created successfully with " . count($questions_data) . " questions!";
            $status = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
            $status = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Quiz - EduHub Teacher</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <style>
    .question-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        position: relative;
    }
    .remove-q-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #fee2e2;
        color: #ef4444;
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .option-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }
    .add-q-btn {
        background: #fff;
        border: 2px dashed #cbd5e1;
        color: #64748b;
        width: 100%;
        padding: 15px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.2s;
    }
    .add-q-btn:hover {
        border-color: #94a3b8;
        color: #475569;
        background: #f1f5f9;
    }
  </style>
</head>
<body>
<div class="app">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="teacher-box">
      <div class="teacher-avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
      <div class="teacher-meta">
        <div class="name"><?php echo htmlspecialchars($teacher_name); ?></div>
        <div class="role">Teacher</div>
      </div>
    </div>

    <nav class="nav-list">
      <div class="nav-item"><a href="../Teacher Dashboard/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Dashboard</a></div>
      <div class="nav-item"><a href="../Teacher Course Content Management/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Courses</a></div>
      <div class="nav-item">Calendar</div>
      <div class="nav-item">Messages</div>
      <div class="nav-item selected"><a href="index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Quiz</a></div>
      <div class="nav-item"><a href="../Teacher Create Assignment/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Assignment</a></div>
      <div class="nav-item"><a href="../Teacher Submission Grading/index.php" style="color: rgb(0, 0, 0);text-decoration: none;">Grading</a></div>
      <div class="nav-item logout"><a href="../logout.php" style="color: #ef4444;text-decoration: none; font-weight: bold;">Logout</a></div>
    </nav>
  </aside>

  <!-- Main content -->
  <main class="main">
    <h1 class="page-title">Create New Quiz</h1>

    <?php if ($message): ?>
      <div class="alert <?php echo $status === 'success' ? 'alert-success' : 'alert-danger'; ?>" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; <?php echo $status === 'success' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
        <?php echo $message; ?>
      </div>
    <?php endif; ?>

    <?php
    $stmt_courses = $pdo->prepare("SELECT id, title FROM courses WHERE instructor_id = ?");
    $stmt_courses->execute([$teacher_id]);
    $teacher_courses = $stmt_courses->fetchAll();
    ?>

    <form method="POST" id="quizForm">
        <section class="section">
          <h2 class="section-title">Quiz Details</h2>
          <div class="form-group">
            <label for="courseId">Select Course</label>
            <select name="course_id" id="courseId" class="input" style="width: 100%; border-radius: 8px;" required>
              <option value="">-- Choose Course --</option>
              <?php foreach ($teacher_courses as $row): ?>
                  <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="quizTitle">Quiz Title</label>
            <input name="title" id="quizTitle" class="input" type="text" placeholder="Enter quiz title" required>
          </div>
          <div class="form-group">
            <label for="quizDescription">Quiz Description</label>
            <textarea name="description" id="quizDescription" class="textarea" placeholder="Explain what this quiz covers..." required></textarea>
          </div>
        </section>

        <!-- Dynamic Questions Section -->
        <section class="section">
          <h2 class="section-title">Questions</h2>
          <div id="questionsContainer">
              <!-- Questions will be added here by JS -->
          </div>
          
          <button type="button" class="add-q-btn" onclick="addQuestion()">+ Add New Question</button>

          <div class="page-actions" style="margin-top: 30px;">
            <button type="submit" name="create_quiz" class="btn btn-primary">Save Quiz & Notify Students</button>
          </div>
        </section>
    </form>
  </main>
</div>

<script>
    let questionCount = 0;

    function addQuestion() {
        const container = document.getElementById('questionsContainer');
        const index = questionCount;
        
        const html = `
            <div class="question-box" id="q_box_${index}">
                <button type="button" class="remove-q-btn" onclick="removeQuestion(${index})">×</button>
                <div class="form-group">
                    <label>Question ${index + 1} Text</label>
                    <textarea name="questions[${index}][text]" class="textarea" required style="height: 60px; margin-bottom: 10px;" placeholder="Type your question here..."></textarea>
                </div>
                <div class="form-group">
                    <label>Points</label>
                    <input type="number" name="questions[${index}][points]" class="input" value="1" min="1" style="width: 100px;">
                </div>
                <div>
                    <label style="display:block; margin-bottom: 8px; font-weight:600; font-size: 0.9rem;">Options (Select the correct answer)</label>
                    <div class="option-row">
                        <input type="radio" name="questions[${index}][correct_option]" value="0" required checked>
                        <input type="text" name="questions[${index}][options][0]" class="input" placeholder="Option 1" required>
                    </div>
                    <div class="option-row">
                        <input type="radio" name="questions[${index}][correct_option]" value="1" required>
                        <input type="text" name="questions[${index}][options][1]" class="input" placeholder="Option 2" required>
                    </div>
                    <div class="option-row">
                        <input type="radio" name="questions[${index}][correct_option]" value="2" required>
                        <input type="text" name="questions[${index}][options][2]" class="input" placeholder="Option 3" required>
                    </div>
                    <div class="option-row">
                        <input type="radio" name="questions[${index}][correct_option]" value="3" required>
                        <input type="text" name="questions[${index}][options][3]" class="input" placeholder="Option 4" required>
                    </div>
                </div>
            </div>
        `;
        
        // Append HTML
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html;
        container.appendChild(wrapper.firstElementChild);
        
        questionCount++;
    }

    function removeQuestion(index) {
        const box = document.getElementById('q_box_' + index);
        if (box) box.remove();
    }

    // Add one question by default
    document.addEventListener('DOMContentLoaded', () => {
        addQuestion();
    });
</script>
</body>
</html>
