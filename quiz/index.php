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

// Get quiz ID from URL if available
$quiz_id = $_GET['id'] ?? null;
$quiz = null;
$questions = [];

if ($quiz_id) {
    // Fetch quiz details
    $stmt = $pdo->prepare("SELECT q.*, c.title as course_title FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE q.id = ?");
    $stmt->execute([$quiz_id]);
    $quiz = $stmt->fetch();

    if ($quiz) {
        // Fetch questions
        $stmt_q = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
        $stmt_q->execute([$quiz_id]);
        $questions = $stmt_q->fetchAll();

        // Fetch options for each question
        foreach ($questions as &$q) {
            $stmt_o = $pdo->prepare("SELECT * FROM quiz_options WHERE question_id = ?");
            $stmt_o->execute([$q['id']]);
            $q['options'] = $stmt_o->fetchAll();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta charset="utf-8" />
  <title>Quiz - EduHub</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./styles/styles.css" />
  <style>
    body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; }
    .quiz-container { max-width: 800px; margin: 40px auto; background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); }
    .question-box { margin-bottom: 30px; border-bottom: 1px solid #e2e8f0; padding-bottom: 20px; }
    .question-text { font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: #1e293b; }
    .option-label { display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; cursor: pointer; transition: background 0.2s; }
    .option-label:hover { background-color: #f1f5f9; }
    .option-label input { accent-color: #6366f1; width: 18px; height: 18px; }
    .quiz-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #6366f1; padding-bottom: 15px; }
    .back-btn { text-decoration: none; color: #64748b; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; }
    .submit-btn { background-color: #6366f1; color: white; border: none; padding: 12px 30px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: transform 0.2s; }
    .submit-btn:hover { transform: translateY(-2px); background-color: #4f46e5; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>

  <div class="quiz-container">
    <?php if ($quiz): ?>
        <div class="quiz-header">
            <div>
                <h1 style="margin: 0; font-size: 1.5rem;"><?php echo htmlspecialchars($quiz['title']); ?></h1>
                <p style="margin: 5px 0 0; color: #64748b; font-size: 0.9rem;">Course: <?php echo htmlspecialchars($quiz['course_title']); ?></p>
            </div>
            <a href="../courses/view.php?id=<?php echo $quiz['course_id']; ?>" class="back-btn">← Back to Course</a>
        </div>

        <form action="submit_quiz.php" method="POST">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
            <input type="hidden" name="course_id" value="<?php echo $quiz['course_id']; ?>">
            
            <?php foreach ($questions as $index => $q): ?>
                <div class="question-box">
                    <div class="question-text"><?php echo ($index + 1) . '. ' . htmlspecialchars($q['question_text']); ?></div>
                    
                    <?php if ($q['question_type'] === 'multiple_choice'): ?>
                        <?php foreach ($q['options'] as $opt): ?>
                            <label class="option-label">
                                <input type="radio" name="q<?php echo $q['id']; ?>" value="<?php echo $opt['id']; ?>" required>
                                <span><?php echo htmlspecialchars($opt['option_text']); ?></span>
                            </label>
                        <?php endforeach; ?>
                    <?php elseif ($q['question_type'] === 'short_answer'): ?>
                        <textarea name="q<?php echo $q['id']; ?>" style="width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; min-height: 100px;" placeholder="Type your answer here..." required></textarea>
                    <?php elseif ($q['question_type'] === 'true_false'): ?>
                        <label class="option-label">
                            <input type="radio" name="q<?php echo $q['id']; ?>" value="true" required>
                            <span>True</span>
                        </label>
                        <label class="option-label">
                            <input type="radio" name="q<?php echo $q['id']; ?>" value="false" required>
                            <span>False</span>
                        </label>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (empty($questions)): ?>
                <p style="text-align: center; color: #64748b; padding: 40px;">This quiz has no questions yet.</p>
            <?php else: ?>
                <div style="text-align: right; margin-top: 30px;">
                    <button type="submit" class="submit-btn">Submit Quiz</button>
                </div>
            <?php endif; ?>
        </form>
    <?php else: ?>
        <div style="text-align: center; padding: 60px;">
            <h2>Quiz not found</h2>
            <p><a href="../Dashboard/index.php">Return to Dashboard</a></p>
        </div>
    <?php endif; ?>
  </div>
</body>
</html>
