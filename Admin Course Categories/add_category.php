<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $description]);
            header("Location: index.php?success=Category added successfully");
            exit();
        } catch (PDOException $e) {
            $error = "Error adding category: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Category - EduHub Admin</title>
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
      <h1 class="page-title">Add New Category</h1>
    </header>
    
    <div class="form-box">
        <?php if ($error): ?><div style="color: #ef4444; margin-bottom: 1rem;"><?php echo $error; ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4"></textarea>
            </div>
            <button type="submit" class="btn-primary">Add Category</button>
        </form>
    </div>
  </main>
</div>
</body>
</html>
