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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $name = $_POST['name'] ?? '';
    $bio = $_POST['bio'] ?? '';

    try {
        $pdo->beginTransaction();

        // Update user's name in users table
        $stmt_user = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $stmt_user->execute([$name, $user_id]);
        
        // Update session name
        $_SESSION['user_name'] = $name;

        // Check if profile exists
        $stmt_check = $pdo->prepare("SELECT user_id FROM user_profiles WHERE user_id = ?");
        $stmt_check->execute([$user_id]);
        
        if ($stmt_check->fetch()) {
            // Update bio in user_profiles table
            $stmt_profile = $pdo->prepare("UPDATE user_profiles SET bio = ? WHERE user_id = ?");
            $stmt_profile->execute([$bio, $user_id]);
        } else {
            // Insert new profile record
            $stmt_profile = $pdo->prepare("INSERT INTO user_profiles (user_id, bio) VALUES (?, ?)");
            $stmt_profile->execute([$user_id, $bio]);
        }

        $pdo->commit();
        
        // Redirect back to profile page with success message
        header("Location: index.php?status=success");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        // Redirect back with error
        header("Location: index.php?status=error");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>
