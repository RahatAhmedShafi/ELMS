<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// Fetch existing data
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    header("Location: index.php?error=Category not found");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $description, $id]);
            header("Location: index.php?success=Category updated successfully");
            exit();
        } catch (PDOException $e) {
            $error = "Error updating category: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Category - EduHub Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <style>
      .form-box {
          background: #1e293b;
          padding: 2rem;
          border-radius: 12px;
          max-width: 500px;
          margin: 2rem auto;
      }
      .form-group { margin-bottom: 1.5rem; }
      label { display: block; margin-bottom: 0.5rem; color: #94a3b8; }
      input, textarea {
          width: 100%; padding: 0.8rem;
          background: #0f172a; border: 1px solid #334155;
          border-radius: 8px; color: white;
      }
      .btn-primary {
          background: #6366f1; color: white; padding: 0.8rem 1.5rem;
          border: none; border-radius: 8px; cursor: pointer;
          font-weight: 600;
      }
  </style>
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="logo">EduHub Admin</div>
    <nav class="nav-list">
      <div class="nav-item"><a href="../Admin Dashboard/index.php">Dashboard</a></div>
      <div class="nav-item active"><a href="index.php">Back to Categories</a></div>
    </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1 class="page-title">Edit Category</h1>
    </header>
    
    <div class="form-box">
        <?php if ($error): ?><div style="color: #ef4444; margin-bottom: 1rem;"><?php echo $error; ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4"><?php echo htmlspecialchars($category['description']); ?></textarea>
            </div>
            <button type="submit" class="btn-primary">Update Category</button>
        </form>
    </div>
  </main>
</div>
</body>
</html>
