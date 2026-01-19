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
$is_enrolled = (bool)$stmt_enrolled->fetch();

// Fetch course details
$stmt_course = $pdo->prepare("SELECT c.*, u.name as instructor_name FROM courses c JOIN users u ON c.instructor_id = u.id WHERE c.id = ?");
$stmt_course->execute([$course_id]);
$course = $stmt_course->fetch();

if (!$course) {
    header("Location: ../Dashboard/index.php");
    exit();
}

// Fetch all items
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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../Dashboard/styles/styles.css">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #f8fafc; }
        .course-header {
            background: linear-gradient(135deg, #2094f3 0%, #1778c2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .course-meta { margin-top: 10px; opacity: 0.9; }
        .progress-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            width: 300px;
            color: #1e293b;
        }
        .progress-label { display: flex; justify-content: space-between; margin-bottom: 10px; font-weight: 600; }
        .progress-bar { height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; }
        .progress-fill { height: 100%; background: #10b981; border-radius: 4px; }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 50px;
        }

        .content-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .section-icon { font-size: 1.5rem; }
        .section-title { font-size: 1.25rem; font-weight: 700; color: #1e293b; }

        .item-list { list-style: none; padding: 0; }
        .item-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            margin-bottom: 12px;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
        }
        .item-card:hover {
            border-color: #2094f3;
            background: #f0f9ff;
            transform: translateY(-2px);
        }
        .item-main { display: flex; align-items: center; gap: 15px; }
        .item-icon-circle {
            width: 40px;
            height: 40px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .item-title { font-weight: 600; color: #334155; }
        .item-badge {
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 12px;
            background: #e2e8f0;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
        }
        .status-check { color: #10b981; font-weight: bold; }
        
        .sidebar-widget {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .widget-title { font-size: 1rem; font-weight: 700; margin-bottom: 15px; color: #1e293b; }
        .instructor-box { display: flex; align-items: center; gap: 12px; }
        .instructor-avatar { width: 48px; height: 48px; border-radius: 50%; background: #2094f3; color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        
        .empty-state { text-align: center; padding: 20px; color: #94a3b8; }

        @media (max-width: 992px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .header-content { flex-direction: column; align-items: flex-start; gap: 20px; }
            .progress-card { width: 100%; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <header class="course-header">
        <div class="container">
            <div class="header-content">
                <div class="course-info-main">
                    <h1 style="font-size: 2.5rem;"><?php echo htmlspecialchars($course['title']); ?></h1>
                    <div class="course-meta">
                        <span>Instructor: <strong><?php echo htmlspecialchars($course['instructor_name']); ?></strong></span>
                    </div>
                </div>
                <?php if ($is_enrolled): ?>
                    <div class="progress-card">
                        <div class="progress-label">
                            <span>Overall Progress</span>
                            <span><?php echo $progress_percent; ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="progress-card" style="text-align: center;">
                        <span style="display: block; margin-bottom: 15px; font-weight: 600; color: #64748b;">Not Enrolled</span>
                        <a href="../enrollment summary/index.php?id=<?php echo $course_id; ?>" class="btn-primary" style="background: #2094f3; color: white; text-decoration: none; padding: 10px 20px; border-radius: 8px; display: inline-block; font-weight: 700;">Enroll for $<?php echo number_format($course['price'], 2); ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container">
        <div class="dashboard-grid">
            <div class="main-content-column">
                <!-- Materials Section -->
                <section class="content-section">
                    <div class="section-header">
                        <span class="section-icon">📚</span>
                        <h2 class="section-title">Course Materials</h2>
                    </div>
                    <div class="item-list">
                        <?php if (empty($materials)): ?>
                            <p class="empty-state">No materials uploaded yet.</p>
                        <?php else: ?>
                            <?php foreach ($materials as $m): ?>
                                <a href="<?php echo $is_enrolled ? 'view.php?id='.$course_id.'&item_type=material&item_id='.$m['id'] : '#'; ?>" class="item-card" <?php echo !$is_enrolled ? 'style="opacity: 0.6; cursor: not-allowed;" onclick="alert(\'Please enroll to access this material.\'); return false;"' : ''; ?>>
                                    <div class="item-main">
                                        <div class="item-icon-circle">📄</div>
                                        <div>
                                            <div class="item-title"><?php echo htmlspecialchars($m['title']); ?></div>
                                            <span class="item-badge"><?php echo $m['content_type']; ?></span>
                                        </div>
                                    </div>
                                    <div class="item-status">
                                        <?php if (isset($completed_items['material_' . $m['id']])): ?>
                                            <span class="status-check">✓ Completed</span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8;">Not started</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Quizzes Section -->
                <section class="content-section">
                    <div class="section-header">
                        <span class="section-icon">📝</span>
                        <h2 class="section-title">Quizzes</h2>
                    </div>
                    <div class="item-list">
                        <?php if (empty($quizzes)): ?>
                            <p class="empty-state">No quizzes available.</p>
                        <?php else: ?>
                            <?php foreach ($quizzes as $q): ?>
                                <a href="<?php echo $is_enrolled ? 'view.php?id='.$course_id.'&item_type=quiz&item_id='.$q['id'] : '#'; ?>" class="item-card" <?php echo !$is_enrolled ? 'style="opacity: 0.6; cursor: not-allowed;" onclick="alert(\'Please enroll to take this quiz.\'); return false;"' : ''; ?>>
                                    <div class="item-main">
                                        <div class="item-icon-circle">❓</div>
                                        <div>
                                            <div class="item-title"><?php echo htmlspecialchars($q['title']); ?></div>
                                            <span class="item-badge">Quiz</span>
                                        </div>
                                    </div>
                                    <div class="item-status">
                                        <?php if (isset($completed_items['quiz_' . $q['id']])): ?>
                                            <span class="status-check">✓ Passed</span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8;">Pending</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Assignments Section -->
                <section class="content-section">
                    <div class="section-header">
                        <span class="section-icon">🎯</span>
                        <h2 class="section-title">Assignments</h2>
                    </div>
                    <div class="item-list">
                        <?php if (empty($assignments)): ?>
                            <p class="empty-state">No assignments assigned.</p>
                        <?php else: ?>
                            <?php foreach ($assignments as $a): ?>
                                <a href="<?php echo $is_enrolled ? 'view.php?id='.$course_id.'&item_type=assignment&item_id='.$a['id'] : '#'; ?>" class="item-card" <?php echo !$is_enrolled ? 'style="opacity: 0.6; cursor: not-allowed;" onclick="alert(\'Please enroll to submit assignments.\'); return false;"' : ''; ?>>
                                    <div class="item-main">
                                        <div class="item-icon-circle">📤</div>
                                        <div>
                                            <div class="item-title"><?php echo htmlspecialchars($a['title']); ?></div>
                                            <span class="item-badge">Due: <?php echo date('M d', strtotime($a['due_date'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="item-status">
                                        <?php if (isset($completed_items['assignment_' . $a['id']])): ?>
                                            <span class="status-check">✓ Submitted</span>
                                        <?php else: ?>
                                            <span style="color: #94a3b8;">Not submitted</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <div class="sidebar-column">
                <div class="sidebar-widget">
                    <h3 class="widget-title">Course Instructor</h3>
                    <div class="instructor-box">
                        <div class="instructor-avatar">
                            <?php echo strtoupper(substr($course['instructor_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($course['instructor_name']); ?></div>
                            <div style="font-size: 0.85rem; color: #64748b;">Course Expert</div>
                        </div>
                    </div>
                </div>

                <div class="sidebar-widget">
                    <h3 class="widget-title">About this Course</h3>
                    <p style="font-size: 0.95rem; line-height: 1.6; color: #475569;">
                        <?php echo nl2br(htmlspecialchars($course['description'])); ?>
                    </p>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Simple animation for item cards
        document.querySelectorAll('.item-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(10px)';
            setTimeout(() => {
                card.style.transition = 'all 0.3s ease-out';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100 * index);
        });
    </script>
</body>
</html>
