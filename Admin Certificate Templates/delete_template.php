<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Optional: Delete the associated file if it exists
        $stmt = $pdo->prepare("SELECT content FROM certificate_templates WHERE id = ?");
        $stmt->execute([$id]);
        $template = $stmt->fetch();

        if ($template && !empty($template['content'])) {
            $file_path = "../" . $template['content']; // Assuming content stores relative path like 'uploads/certificates/file.png'
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        $stmt = $pdo->prepare("DELETE FROM certificate_templates WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: index.php?success=Template deleted successfully");
    } catch (PDOException $e) {
        header("Location: index.php?error=Error deleting template: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
}
exit();
?>
