<?php
session_start();
require_once '../config/db.php';

// Fetch categories for filter
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

// Fetch courses (optionally filtered by category or search)
$category_filter = $_GET['category'] ?? 'All';
$search_query = $_GET['search'] ?? '';

$sql = "SELECT c.*, cat.name as category_name, u.name as instructor_name 
        FROM courses c 
        JOIN categories cat ON c.category_id = cat.id 
        JOIN users u ON c.instructor_id = u.id";

$params = [];
$where = [];

if ($category_filter !== 'All') {
    $where[] = "cat.name = ?";
    $params[] = $category_filter;
}

if ($search_query !== '') {
    $where[] = "c.title LIKE ?";
    $params[] = "%$search_query%";
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>eLMS - Course Overview</title>
    <link rel="stylesheet" href="./styles/styles.css">
  </head>
  <body>
<?php include '../includes/header.php'; ?>

    <main>
      <h2>Course overview</h2>

      <div class="filters">
        <form method="GET" action="index.php" style="display: flex; gap: 10px; width: 100%; align-items: center;">
            <select name="category" class="filter-dropdown" onchange="this.form.submit()">
              <option value="All">All Categories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat['name']); ?>" <?php echo $category_filter === $cat['name'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>

            <input type="text" name="search" class="search-input" placeholder="Search" value="<?php echo htmlspecialchars($search_query); ?>" />

            <button type="submit" style="padding: 10px; background: #2094f3; color: white; border: none; border-radius: 4px; cursor: pointer;">Filter</button>
        </form>
      </div>

      <div class="course-grid">
        <?php if (empty($courses)): ?>
            <p>No courses found.</p>
        <?php else: ?>
            <?php foreach ($courses as $course): ?>
                <a href="course_dashboard.php?id=<?php echo $course['id']; ?>" class="course-card" style="text-decoration: none; color: inherit;">
                  <div class="course-image <?php echo ['green', 'cyan', 'orange', 'yellow'][rand(0, 3)]; ?>">
                    <span class="dept-badge"><?php echo htmlspecialchars($course['category_name']); ?></span>
                  </div>
                  <div class="course-content">
                    <div class="course-title"><?php echo htmlspecialchars($course['title']); ?></div>
                    <div style="font-size: 0.8em; color: #666;">By <?php echo htmlspecialchars($course['instructor_name']); ?></div>
                    <button class="info-btn" aria-label="Course info">i</button>
                  </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>

    <button class="help-btn" aria-label="Help">?</button>
  </body>
</html>
