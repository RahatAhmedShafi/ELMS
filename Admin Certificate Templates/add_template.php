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
    
    // File upload handling
    if (isset($_FILES['template_file']) && $_FILES['template_file']['error'] === 0) {
        $upload_dir = '../uploads/certificates/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_name = time() . '_' . basename($_FILES['template_file']['name']);
        $target_file = $upload_dir . $file_name;
        $db_path = 'uploads/certificates/' . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Allow certain file formats
        $allowed = ['jpg', 'png', 'jpeg', 'gif'];
        if (in_array($imageFileType, $allowed)) {
            if (move_uploaded_file($_FILES['template_file']['tmp_name'], $target_file)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO certificate_templates (name, content, status) VALUES (?, ?, 'active')");
                    $stmt->execute([$name, $db_path]);
                    header("Location: index.php?success=Template added successfully");
                    exit();
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        } else {
            $error = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
        }
    } else {
        $error = "Please upload a template image.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Template - EduHub Admin</title>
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
      input[type="text"], input[type="file"] {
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
      <div class="nav-item active"><a href="index.php">Back to Certificates</a></div>
    </nav>
  </aside>
  <main class="main">
    <header class="main-header">
      <h1 class="page-title">Add New Template</h1>
    </header>
    
    <div class="form-box">
        <?php if ($error): ?><div style="color: #ef4444; margin-bottom: 1rem;"><?php echo $error; ?></div><?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Template Name</label>
                <input type="text" name="name" required placeholder="e.g., Certificate of Excellence">
            </div>
            <div class="form-group">
                <label>Background Image</label>
                <input type="file" name="template_file" required>
                <small style="color: #64748b; display: block; margin-top: 5px;">Upload a clean background image (JPG, PNG).</small>
            </div>
            <button type="submit" class="btn-primary">Add Template</button>
        </form>
    </div>
  </main>
</div>
</body>
</html>
