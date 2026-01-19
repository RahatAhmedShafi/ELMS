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

$student_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    header("Location: ../Dashboard/index.php");
    exit();
}

// Check if student is enrolled in this course
$stmt_enrolled = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt_enrolled->execute([$student_id, $course_id]);
if (!$stmt_enrolled->fetch()) {
    header("Location: course_dashboard.php?id=" . $course_id);
    exit();
}

// Fetch course details
$stmt_course = $pdo->prepare("SELECT c.*, u.name as instructor_name FROM courses c JOIN users u ON c.instructor_id = u.id WHERE c.id = ?");
$stmt_course->execute([$course_id]);
$course = $stmt_course->fetch();

// Fetch items
// 1. Materials
$stmt_materials = $pdo->prepare("SELECT * FROM course_materials WHERE course_id = ? ORDER BY created_at ASC");
$stmt_materials->execute([$course_id]);
$materials = $stmt_materials->fetchAll();

// 2. Quizzes
$stmt_quizzes = $pdo->prepare("SELECT * FROM quizzes WHERE course_id = ? ORDER BY created_at ASC");
$stmt_quizzes->execute([$course_id]);
$quizzes = $stmt_quizzes->fetchAll();

// 3. Assignments
$stmt_assignments = $pdo->prepare("SELECT * FROM assignments WHERE course_id = ? ORDER BY created_at ASC");
$stmt_assignments->execute([$course_id]);
$assignments = $stmt_assignments->fetchAll();

// Fetch progress
$stmt_progress = $pdo->prepare("SELECT item_type, item_id FROM student_progress WHERE student_id = ? AND course_id = ?");
$stmt_progress->execute([$student_id, $course_id]);
$p_data = $stmt_progress->fetchAll();
$completed_items = [];
foreach ($p_data as $p) {
    $completed_items[$p['item_type'] . '_' . $p['item_id']] = true;
}

// Calculate progress percentage
$total_items = count($materials) + count($quizzes) + count($assignments);
$completed_count = count($completed_items);
$progress_percent = $total_items > 0 ? round(($completed_count / $total_items) * 100) : 0;

// Current active item
$active_type = $_GET['item_type'] ?? 'overview';
$active_id = $_GET['item_id'] ?? null;
$active_item = null;

// Build simple flat list for Next/Prev
$nav_list = [['type' => 'overview', 'id' => null, 'title' => 'Introduction']];
foreach ($materials as $m) $nav_list[] = ['type' => 'material', 'id' => $m['id'], 'title' => $m['title']];
foreach ($quizzes as $q) $nav_list[] = ['type' => 'quiz', 'id' => $q['id'], 'title' => $q['title']];
foreach ($assignments as $a) $nav_list[] = ['type' => 'assignment', 'id' => $a['id'], 'title' => $a['title']];

$current_index = 0;
foreach ($nav_list as $index => $nav) {
    if ($nav['type'] === $active_type && ($nav['id'] == $active_id || $nav['id'] === null)) {
        $current_index = $index;
        break;
    }
}

$prev_item = $nav_list[$current_index - 1] ?? null;
$next_item = $nav_list[$current_index + 1] ?? null;

if ($active_type === 'material' && $active_id) {
    foreach ($materials as $m) if ($m['id'] == $active_id) { $active_item = $m; break; }
} elseif ($active_type === 'quiz' && $active_id) {
    foreach ($quizzes as $q) if ($q['id'] == $active_id) { $active_item = $q; break; }
} elseif ($active_type === 'assignment' && $active_id) {
    foreach ($assignments as $a) if ($a['id'] == $active_id) { $active_item = $a; break; }
}

// Handle progress completion
if (isset($_POST['complete_item'])) {
    $c_type = $_POST['c_type'];
    $c_id = $_POST['c_id'];
    
    $stmt_check = $pdo->prepare("SELECT id FROM student_progress WHERE student_id = ? AND course_id = ? AND item_type = ? AND item_id = ?");
    $stmt_check->execute([$student_id, $course_id, $c_type, $c_id]);
    
    if (!$stmt_check->fetch()) {
        $stmt_ins = $pdo->prepare("INSERT INTO student_progress (student_id, course_id, item_type, item_id) VALUES (?, ?, ?, ?)");
        $stmt_ins->execute([$student_id, $course_id, $c_type, $c_id]);
        
        // Refresh to show updated progress
        header("Location: view.php?id=$course_id&item_type=$c_type&item_id=$c_id&status=completed");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - Course Environment</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../Dashboard/styles/styles.css">
    <link rel="stylesheet" href="./styles/course_view.css">
    <style>
        .nav-footer { margin-top: 40px; display: flex; justify-content: space-between; border-top: 1px solid var(--border); padding-top: 20px; }
        .nav-link-btn { text-decoration: none; display: flex; flex-direction: column; max-width: 45%; }
        .nav-link-btn.prev { align-items: flex-start; }
        .nav-link-btn.next { align-items: flex-end; text-align: right; }
        .nav-label { font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 5px; }
        .nav-title { font-size: 0.95rem; font-weight: 600; color: var(--primary); }
        .certificate-banner { background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); color: white; padding: 25px; border-radius: 12px; margin-bottom: 30px; display: flex; align-items: center; justify-content: space-between; }
        .certificate-banner h4 { margin: 0; font-size: 1.2rem; }
        .btn-cert { background: white; color: #6366f1; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; cursor: pointer; text-decoration: none; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="course-env">
        <!-- Sidebar -->
        <aside class="course-sidebar">
            <div class="sidebar-header">
                <div class="progress-info">
                    <span>Course Progress</span>
                    <span><?php echo $progress_percent; ?>%</span>
                </div>
                <div class="course-progress-container">
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                    </div>
                </div>
            </div>

            <ul class="curriculum-list">
                <li class="curriculum-section">Getting Started</li>
                <a href="view.php?id=<?php echo $course_id; ?>&item_type=overview" style="text-decoration: none; color: inherit;">
                    <li class="curriculum-item <?php echo $active_type === 'overview' ? 'active' : ''; ?>">
                        <div class="item-icon">🏠</div>
                        <div class="item-info">
                            <div class="item-title">Course Overview</div>
                        </div>
                    </li>
                </a>

                <?php if (!empty($materials)): ?>
                <li class="curriculum-section">Course Materials</li>
                <?php foreach ($materials as $m): ?>
                <a href="view.php?id=<?php echo $course_id; ?>&item_type=material&item_id=<?php echo $m['id']; ?>" style="text-decoration: none; color: inherit;">
                    <li class="curriculum-item <?php echo ($active_type === 'material' && $active_id == $m['id']) ? 'active' : ''; ?>">
                        <div class="item-icon">📄</div>
                        <div class="item-info">
                            <div class="item-title"><?php echo htmlspecialchars($m['title']); ?></div>
                            <div class="item-meta"><?php echo ucfirst($m['content_type']); ?></div>
                        </div>
                        <div class="item-status <?php echo isset($completed_items['material_' . $m['id']]) ? 'completed' : ''; ?>"></div>
                    </li>
                </a>
                <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($quizzes)): ?>
                <li class="curriculum-section">Quizzes</li>
                <?php foreach ($quizzes as $q): ?>
                <a href="view.php?id=<?php echo $course_id; ?>&item_type=quiz&item_id=<?php echo $q['id']; ?>" style="text-decoration: none; color: inherit;">
                    <li class="curriculum-item <?php echo ($active_type === 'quiz' && $active_id == $q['id']) ? 'active' : ''; ?>">
                        <div class="item-icon">❓</div>
                        <div class="item-info">
                            <div class="item-title"><?php echo htmlspecialchars($q['title']); ?></div>
                            <div class="item-meta">Knowledge Check</div>
                        </div>
                        <div class="item-status <?php echo isset($completed_items['quiz_' . $q['id']]) ? 'completed' : ''; ?>"></div>
                    </li>
                </a>
                <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($assignments)): ?>
                <li class="curriculum-section">Assignments</li>
                <?php foreach ($assignments as $a): ?>
                <a href="view.php?id=<?php echo $course_id; ?>&item_type=assignment&item_id=<?php echo $a['id']; ?>" style="text-decoration: none; color: inherit;">
                    <li class="curriculum-item <?php echo ($active_type === 'assignment' && $active_id == $a['id']) ? 'active' : ''; ?>">
                        <div class="item-icon">📝</div>
                        <div class="item-info">
                            <div class="item-title"><?php echo htmlspecialchars($a['title']); ?></div>
                            <div class="item-meta">Practical Task</div>
                        </div>
                        <div class="item-status <?php echo isset($completed_items['assignment_' . $a['id']]) ? 'completed' : ''; ?>"></div>
                    </li>
                </a>
                <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </aside>

        <!-- Main Content Area -->
        <main class="course-main">
            <div class="content-viewer">
                <?php if ($progress_percent === 100): ?>
                    <div class="certificate-banner">
                        <div>
                            <h4>Congratulations!</h4>
                            <p style="margin: 5px 0 0; opacity: 0.9;">You have completed all requirements for this course.</p>
                        </div>
                        <a href="#" class="btn-cert">Get Certificate</a>
                    </div>
                <?php endif; ?>

                <?php if ($active_type === 'overview' || !$active_item): ?>
                    <div class="content-header">
                        <div class="content-type-badge">Course Introduction</div>
                        <h1 class="content-title"><?php echo htmlspecialchars($course['title']); ?></h1>
                    </div>
                    <div class="content-body">
                        <h3>About this course</h3>
                        <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                        <p><strong>Instructor:</strong> <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                        <hr>
                        <h4>Getting Started</h4>
                        <p>Welcome to the course environment! Use the sidebar on the left to navigate through lessons, quizzes, and assignments. Your progress will be tracked as you complete each item.</p>
                    </div>

                <?php elseif ($active_type === 'material'): ?>
                    <div class="content-header">
                        <div class="content-type-badge"><?php echo ucfirst($active_item['content_type']); ?> Material</div>
                        <h1 class="content-title"><?php echo htmlspecialchars($active_item['title']); ?></h1>
                    </div>
                    <div class="content-body">
                        <?php if ($active_item['content_type'] === 'video'): ?>
                            <div class="video-container" style="background: #000; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
                                <video controls style="width: 100%; display: block; aspect-ratio: 16/9;">
                                    <source src="../<?php echo htmlspecialchars($active_item['file_path']); ?>" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        <?php elseif ($active_item['content_type'] === 'pdf'): ?>
                            <div class="pdf-container" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; height: 600px; background: #f8fafc;">
                                <iframe src="../<?php echo htmlspecialchars($active_item['file_path']); ?>#toolbar=0" width="100%" height="100%" style="border: none;"></iframe>
                            </div>
                            <div style="margin-top: 15px; text-align: right;">
                                <a href="../<?php echo htmlspecialchars($active_item['file_path']); ?>" target="_blank" class="btn-cert" style="font-size: 0.85rem; padding: 8px 16px;">Open in New Tab</a>
                            </div>
                        <?php else: ?>
                            <div style="padding: 60px 40px; border: 2px dashed #e2e8f0; border-radius: 12px; text-align: center; background: #fff;">
                                <div style="font-size: 3rem; margin-bottom: 20px;">📄</div>
                                <h3 style="margin-bottom: 10px;">Ready to learn?</h3>
                                <p style="color: #64748b; margin-bottom: 25px;">This is a <?php echo $active_item['content_type']; ?> file. Click below to view the content.</p>
                                <a href="../<?php echo htmlspecialchars($active_item['file_path'] ?? '#'); ?>" target="_blank" class="btn-complete" style="text-decoration: none; display: inline-block; padding: 12px 30px;">Open Material</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="content-actions">
                        <form method="POST">
                            <input type="hidden" name="c_type" value="material">
                            <input type="hidden" name="c_id" value="<?php echo $active_item['id']; ?>">
                            <button type="submit" name="complete_item" class="btn-complete" <?php echo isset($completed_items['material_' . $active_item['id']]) ? 'disabled' : ''; ?>>
                                <?php echo isset($completed_items['material_' . $active_item['id']]) ? 'Completed ✓' : 'Mark as Completed'; ?>
                            </button>
                        </form>
                    </div>

                <?php elseif ($active_type === 'quiz'): ?>
                    <div class="content-header">
                        <div class="content-type-badge">Quiz</div>
                        <h1 class="content-title"><?php echo htmlspecialchars($active_item['title']); ?></h1>
                    </div>
                    <div class="content-body">
                        <p><?php echo nl2br(htmlspecialchars($active_item['description'])); ?></p>
                        <div style="margin-top: 30px; text-align: center;">
                            <a href="../quiz/index.php?id=<?php echo $active_item['id']; ?>" class="btn-complete" style="text-decoration: none; display: inline-block; background: #6366f1;">Start Quiz</a>
                        </div>
                    </div>
                    <div class="content-actions">
                        <?php if (!isset($completed_items['quiz_' . $active_item['id']])): ?>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Completing the quiz will automatically mark this task as done.</p>
                        <?php else: ?>
                            <button class="btn-complete" disabled>Completed ✓</button>
                        <?php endif; ?>
                    </div>

                <?php elseif ($active_type === 'assignment'): ?>
                    <div class="content-header">
                        <div class="content-type-badge">Assignment</div>
                        <h1 class="content-title"><?php echo htmlspecialchars($active_item['title']); ?></h1>
                    </div>
                    <div class="content-body">
                        <p><?php echo nl2br(htmlspecialchars($active_item['description'])); ?></p>
                        
                        <?php if (!empty($active_item['file_path'])): ?>
                            <div style="margin: 20px 0; padding: 15px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc; display: flex; align-items: center; gap: 15px;">
                                <div style="font-size: 24px;">📎</div>
                                <div>
                                    <div style="font-weight: 600; color: #334155;">Attached File</div>
                                    <a href="../<?php echo htmlspecialchars($active_item['file_path']); ?>" download style="color: #6366f1; text-decoration: none; font-size: 0.9rem;">Download Attachment</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <p><strong>Due Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($active_item['due_date'])); ?></p>
                        <div style="margin-top: 30px; text-align: center;">
                            <a href="../Assignment Submission/index.php?id=<?php echo $active_item['id']; ?>" class="btn-complete" style="text-decoration: none; display: inline-block; background: #6366f1;">Go to Submission</a>
                        </div>
                    </div>
                    <div class="content-actions">
                        <?php if (!isset($completed_items['assignment_' . $active_item['id']])): ?>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Submitting your assignment will automatically mark this task as done.</p>
                        <?php else: ?>
                            <button class="btn-complete" disabled>Completed ✓</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Next/Prev Navigation -->
                <footer class="nav-footer">
                    <?php if ($prev_item): ?>
                        <a href="view.php?id=<?php echo $course_id; ?>&item_type=<?php echo $prev_item['type']; ?><?php echo $prev_item['id'] ? '&item_id=' . $prev_item['id'] : ''; ?>" class="nav-link-btn prev">
                            <span class="nav-label">Previous</span>
                            <span class="nav-title">← <?php echo htmlspecialchars($prev_item['title']); ?></span>
                        </a>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>

                    <?php if ($next_item): ?>
                        <a href="view.php?id=<?php echo $course_id; ?>&item_type=<?php echo $next_item['type']; ?><?php echo $next_item['id'] ? '&item_id=' . $next_item['id'] : ''; ?>" class="nav-link-btn next">
                            <span class="nav-label">Next</span>
                            <span class="nav-title"><?php echo htmlspecialchars($next_item['title']); ?> →</span>
                        </a>
                    <?php endif; ?>
                </footer>
            </div>
        </main>
    </div>
</body>
</html>
