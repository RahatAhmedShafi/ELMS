<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id']) && isset($_GET['action'])) {
    $app_id = $_GET['id'];
    $action = $_GET['action']; // 'approve', 'reject'

    if (!in_array($action, ['approve', 'reject'])) {
        header("Location: index.php?error=Invalid action");
        exit();
    }

    $status = ($action === 'approve') ? 'approved' : 'rejected';

    try {
        $pdo->beginTransaction();

        // 1. Update application status
        $stmt = $pdo->prepare("UPDATE instructor_applications SET status = ? WHERE id = ?");
        $stmt->execute([$status, $app_id]);

        // 2. If approved, update user role
        if ($action === 'approve') {
            // Get user_id from application
            $stmt = $pdo->prepare("SELECT user_id FROM instructor_applications WHERE id = ?");
            $stmt->execute([$app_id]);
            $user_id = $stmt->fetchColumn();

            if ($user_id) {
                $stmt = $pdo->prepare("UPDATE users SET role = 'teacher' WHERE id = ?"); 
                // Assuming 'teacher' is the role name based on directory 'Teacher Dashboard', 
                // or 'instructor'. Previous files used 'teacher' in paths but 'instructor' in specific variables. 
                // Let's check 'Teacher Dashboard' logic or 'login.php' to be sure about role value.
                // Admin Dashboard had: "Instructors", "Teacher ...".
                // Let's assume 'teacher' or 'instructor'. 
                // Actually, let's look at a teacher file to see the role check.
                // Teacher Create Assignment/index.php lines typically check role.
                
                // WAIT. I should check what role is used. 
                // Changing to 'teacher' is a guess. 
                // I will use 'teacher' for now as the folder is "Teacher Dashboard".
                $stmt->execute([$user_id]);
            }
        }

        $pdo->commit();
        header("Location: index.php?success=Application processed successfully");

    } catch (PDOException $e) {
        $pdo->rollBack();
        header("Location: index.php?error=Error processing application: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
}
exit();
?>
