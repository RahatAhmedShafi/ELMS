<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : 'Guest';
$user_id = $_SESSION['user_id'] ?? null;
$unread_count = 0;
$notifications = [];

if ($is_logged_in) {
    try {
        // Fetch notifications
        $stmt = $pdo->prepare("SELECT * FROM dynamic_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll();
        
        // Unread count
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM dynamic_notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt_count->execute([$user_id]);
        $unread_count = $stmt_count->fetchColumn();
    } catch (PDOException $e) {
        // Table probably doesn't exist yet, handle gracefully
        $notifications = [];
        $unread_count = 0;
    }
}
?>
<style>
  .notification-bell { position: relative; cursor: pointer; }
  .notif-badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center; font-weight: bold; }
  .notif-dropdown { display: none; position: absolute; top: 40px; right: 0; width: 300px; background: white; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); z-index: 1000; padding: 10px 0; }
  .notification-bell:hover .notif-dropdown { display: block; }
  .notif-item { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; display: block; text-decoration: none; color: #1e293b; font-size: 0.85rem; }
  .notif-item:last-child { border-bottom: none; }
  .notif-item:hover { background: #f8fafc; }
  .notif-item.unread { border-left: 3px solid #6366f1; background: #f5f3ff; }
  .notif-time { font-size: 0.7rem; color: #94a3b8; margin-top: 4px; display: block; }
  .notif-header { padding: 10px 16px; font-weight: bold; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
  .empty-notif { padding: 20px; text-align: center; color: #94a3b8; font-size: 0.85rem; }
</style>
<header class="header">
  <div class="header-left">
    <div class="logo-section">
      <img src="../Dashboard/images/icons/Depth 5, Frame 0.png" alt="EduHub Logo" class="logo-icon" />
      <h1 class="logo-text">EduHub</h1>
    </div>

    <nav class="nav">
      <a href="../Dashboard/index.php" class="nav-link">Dashboard</a>
      <a href="../courses/index.php" class="nav-link">Courses</a>
      <a href="#" class="nav-link">Calendar</a>
      <a href="#" class="nav-link">Messages</a>
    </nav>
  </div>

  <div class="header-right">
    <div class="search-box">
      <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="2">
        <circle cx="11" cy="11" r="8"></circle>
        <path d="m21 21-4.35-4.35"></path>
      </svg>
      <input type="text" placeholder="Search" class="search-input" />
    </div>

    <?php if ($is_logged_in): ?>
    <div class="notification-bell icon-button" style="margin-right: 15px; background: none; border: none; padding: 8px;">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path>
        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>
      </svg>
      <?php if ($unread_count > 0): ?>
        <span class="notif-badge"><?php echo $unread_count; ?></span>
      <?php endif; ?>
      
      <div class="notif-dropdown">
        <div class="notif-header">
          <span>Notifications</span>
          <?php if ($unread_count > 0): ?>
            <span style="font-size: 0.7rem; color: #6366f1;">New (<?php echo $unread_count; ?>)</span>
          <?php endif; ?>
        </div>
        <?php if (empty($notifications)): ?>
          <div class="empty-notif">No notifications yet.</div>
        <?php else: ?>
          <?php foreach ($notifications as $n): ?>
            <a href="../includes/mark_notification_read.php?id=<?php echo $n['id']; ?>&redirect=../<?php echo $n['link'] ?? 'Dashboard/index.php'; ?>" class="notif-item <?php echo !$n['is_read'] ? 'unread' : ''; ?>">
              <div><?php echo htmlspecialchars($n['message']); ?></div>
              <span class="notif-time"><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($is_logged_in): ?>
        <a href="../logout.php" style="margin-right: 15px; color: #ef4444; text-decoration: none; font-weight: 600;">Logout</a>
        <a href="../Student Profile/index.php">
          <div class="avatar-circle" style="width: 32px; height: 32px; background: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.8rem;"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
        </a>
    <?php else: ?>
        <a href="../login.php" style="color: #6366f1; text-decoration: none; font-weight: 600; margin-right: 15px;">Login</a>
        <a href="../register.php" style="background: #6366f1; color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-weight: 600;">Sign Up</a>
    <?php endif; ?>
  </div>
</header>
