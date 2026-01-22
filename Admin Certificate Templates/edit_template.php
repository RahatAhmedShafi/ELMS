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

// Fetch existing
$stmt = $pdo->prepare("SELECT * FROM certificate_templates WHERE id = ?");
$stmt->execute([$id]);
$template = $stmt->fetch();

if (!$template) {
    header("Location: index.php?error=Template not found");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $status = $_POST['status'];
    
    // Validate status
    if (!in_array($status, ['active', 'inactive'])) {
        $error = "Invalid status selected.";
    } else {
        $db_path = $template['content'];

        // Handle file upload if provided
        if (isset($_FILES['template_file']) && $_FILES['template_file']['error'] === 0) {
            $upload_dir = '../uploads/certificates/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_name = time() . '_' . basename($_FILES['template_file']['name']);
            $target_file = $upload_dir . $file_name;
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            $allowed = ['jpg', 'png', 'jpeg', 'gif'];
            if (in_array($imageFileType, $allowed)) {
                if (move_uploaded_file($_FILES['template_file']['tmp_name'], $target_file)) {
                    // Delete old file
                    if (!empty($template['content']) && file_exists("../" . $template['content'])) {
                        unlink("../" . $template['content']);
                    }
                    $db_path = 'uploads/certificates/' . $file_name;
                } else {
                    $error = "Error uploading file.";
                }
            } else {
                $error = "Invalid file type.";
            }
        }

        if (!$error) {
            try {
                $stmt = $pdo->prepare("UPDATE certificate_templates SET name = ?, status = ?, content = ? WHERE id = ?");
                $stmt->execute([$name, $status, $db_path, $id]);
                header("Location: index.php?success=Template updated successfully");
                exit();
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Template - EduHub Admin</title>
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
      input[type="text"], input[type="file"], select {
          width: 100%; padding: 0.8rem;
          background: #0f172a; border: 1px solid #334155;
          border-radius: 8px; color: white;
      }
      .btn-primary {
          background: #6366f1; color: white; padding: 0.8rem 1.5rem;
          border: none; border-radius: 8px; cursor: pointer;
          font-weight: 600;
      }
      .preview-image {
          max-width: 100%;
          border-radius: 8px;
          margin-top: 10px;
          border: 1px solid #334155;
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
      <h1 class="page-title">Edit Template</h1>
    </header>
    
    <div class="form-box">
        <?php if ($error): ?><div style="color: #ef4444; margin-bottom: 1rem;"><?php echo $error; ?></div><?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Template Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($template['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="active" <?php echo $template['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $template['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>

            <div class="form-group">
                <label>Current Image</label>
                <?php if (!empty($template['content'])): ?>
                    <img src="../<?php echo htmlspecialchars($template['content']); ?>" class="preview-image" alt="Template Preview">
                <?php else: ?>
                    <p style="color: #64748b;">No image uploaded.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>Replace Image (Optional)</label>
                <input type="file" name="template_file">
                <small style="color: #64748b;">Leave empty to keep current image.</small>
            </div>
            
            <button type="submit" class="btn-primary">Update Template</button>
        </form>
    </div>
  </main>
</div>
</body>
</html>
