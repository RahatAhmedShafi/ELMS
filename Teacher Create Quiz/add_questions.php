<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

// Check if user is logged in using email session as per login.php
// But header.php checks isLoggedIn() which uses user_id
if (!isLoggedIn() || $_SESSION['user_role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['user_name'];
$quiz_id = $_GET['quiz_id'] ?? null;

if (!$quiz_id) {
    header("Location: index.php");
    exit();
}

// Fetch quiz details
$stmt_quiz = $pdo->prepare("SELECT q.*, c.title as course_title FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.id = ?");
$stmt_quiz->execute([$quiz_id]);
$quiz = $stmt_quiz->fetch();

if (!$quiz) {
    die("Quiz not found.");
}

$message = "";
$status = "";

// Handle Question Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $question_text = $_POST['question_text'];
    $question_type = 'multiple_choice'; // Defaulting for now as per schema
    $points = $_POST['points'];
    
    // Options
    $option1 = $_POST['option1'];
    $option2 = $_POST['option2'];
    $option3 = $_POST['option3'];
    $option4 = $_POST['option4'];
    $correct_option = $_POST['correct_option']; // 1, 2, 3, or 4

    try {
        $pdo->beginTransaction();

        // Insert Question
        $stmt_q = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, points) VALUES (?, ?, ?, ?)");
        $stmt_q->execute([$quiz_id, $question_text, $question_type, $points]);
        $question_id = $pdo->lastInsertId();

        // Insert Options
        $options = [$option1, $option2, $option3, $option4];
        $stmt_opt = $pdo->prepare("INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
        
        foreach ($options as $index => $opt_text) {
            $is_correct = ($index + 1) == $correct_option ? 1 : 0;
            $stmt_opt->execute([$question_id, $opt_text, $is_correct]);
        }

        $pdo->commit();
        $message = "Question added successfully!";
        $status = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error adding question: " . $e->getMessage();
        $status = "error";
    }
}

// Fetch existing questions
$stmt_questions = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
$stmt_questions->execute([$quiz_id]);
$questions = $stmt_questions->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Questions - <?php echo htmlspecialchars($quiz['title']); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css"> 
  <style>
      .question-card { background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 20px; }
      .q-header { display: flex; justify-content: space-between; font-weight: 600; margin-bottom: 10px; }
      .option-list { list-style: none; padding: 0; margin: 0; }
      .option-item { padding: 5px 0; color: #64748b; }
      .option-item.correct { color: #16a34a; font-weight: 500; }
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
      <div class="nav-item"><a href="../Teacher Dashboard/index.php" style="color: black;text-decoration: none;">Dashboard</a></div>
      <div class="nav-item"><a href="../Teacher Course Content Management/index.php" style="color: black;text-decoration: none;">Courses</a></div>
      <div class="nav-item selected"><a href="index.php" style="color: black;text-decoration: none;">Quiz</a></div>
      <div class="nav-item"><a href="../Teacher Create Assignment/index.php" style="color: black;text-decoration: none;">Assignment</a></div>
    </nav>
  </aside>

  <main class="main">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-title">Add Questions to "<?php echo htmlspecialchars($quiz['title']); ?>"</h1>
        <a href="index.php" class="btn btn-primary" style="background: #64748b;">Done / Back</a>
    </div>

    <?php if ($message): ?>
      <div class="alert <?php echo $status === 'success' ? 'alert-success' : 'alert-danger'; ?>" style="padding: 15px; margin-bottom: 20px; border-radius: 8px; <?php echo $status === 'success' ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
        <?php echo $message; ?>
      </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        <!-- Form Column -->
        <div>
            <form method="POST" style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 20px;">New Question</h3>
                
                <div class="form-group">
                    <label>Question Text</label>
                    <textarea name="question_text" class="textarea" required style="height: 80px;"></textarea>
                </div>

                <div class="form-group">
                    <label>Points</label>
                    <input type="number" name="points" class="input" value="1" min="1" required>
                </div>

                <h4 style="margin: 20px 0 10px;">Options</h4>
                
                <div class="form-group">
                    <label>Option 1</label>
                    <input type="text" name="option1" class="input" required>
                    <label><input type="radio" name="correct_option" value="1" required> Correct</label>
                </div>
                <div class="form-group">
                    <label>Option 2</label>
                    <input type="text" name="option2" class="input" required>
                    <label><input type="radio" name="correct_option" value="2"> Correct</label>
                </div>
                <div class="form-group">
                    <label>Option 3</label>
                    <input type="text" name="option3" class="input" required>
                    <label><input type="radio" name="correct_option" value="3"> Correct</label>
                </div>
                <div class="form-group">
                    <label>Option 4</label>
                    <input type="text" name="option4" class="input" required>
                    <label><input type="radio" name="correct_option" value="4"> Correct</label>
                </div>

                <div class="page-actions" style="margin-top: 20px;">
                    <button type="submit" name="add_question" class="btn btn-primary" style="width: 100%;">Add Question</button>
                </div>
            </form>
        </div>

        <!-- List Column -->
        <div>
            <h3 style="margin-bottom: 20px;">Existing Questions (<?php echo count($questions); ?>)</h3>
            <?php if (empty($questions)): ?>
                <p style="color: #94a3b8;">No questions added yet.</p>
            <?php else: ?>
                <?php foreach ($questions as $q): ?>
                    <div class="question-card">
                        <div class="q-header">
                            <span><?php echo htmlspecialchars($q['question_text']); ?></span>
                            <span style="font-size: 0.85rem; background: #e2e8f0; padding: 2px 8px; border-radius: 12px; height: fit-content;"><?php echo $q['points']; ?> pts</span>
                        </div>
                        <!-- Fetch options for display -->
                        <?php 
                        $stmt_o = $pdo->prepare("SELECT * FROM quiz_options WHERE question_id = ?");
                        $stmt_o->execute([$q['id']]);
                        $opts = $stmt_o->fetchAll();
                        ?>
                        <ul class="option-list">
                            <?php foreach ($opts as $o): ?>
                                <li class="option-item <?php echo $o['is_correct'] ? 'correct' : ''; ?>">
                                    <?php echo $o['is_correct'] ? '✓ ' : '○ '; ?>
                                    <?php echo htmlspecialchars($o['option_text']); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

  </main>
</div>
</body>
</html>
