<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header('Location: login.php');
    exit();
}

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

if(isset($_GET['mark_read']) && $_GET['mark_read'] === 'all'){
    mysqli_query($connection, "UPDATE notifications SET is_read=1 WHERE is_read=0");
    header('Location: notifications.php');
    exit();
}

$notifications = mysqli_query($connection, "SELECT * FROM notifications ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Notifications</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #121212; color: #f1f1f1; }
        .topbar { background: #c62828; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 20px; font-weight: bold; }
        .logout, .back-link, .action-link { background: #f44336; color: white; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-weight: bold; margin-left: 8px; }
        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .section { background: #1b1b1b; border: 1px solid #2c2c2c; border-radius: 14px; padding: 24px; }
        h1, h2 { color: #ffe0b2; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; color: #eee; margin-top: 20px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #333; text-align: left; }
        th { background: #2b2b2b; color: #ffab91; }
        tr:hover { background: rgba(255,255,255,0.04); }
        .unread { background: rgba(255, 182, 56, 0.08); }
        .notice { display: inline-block; margin-top: 15px; color: #ffab91; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">Admin • Notifications</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="notifications.php?mark_read=all" class="action-link">Mark all read</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <div class="section">
        <h1>Notifications</h1>
        <?php if(mysqli_num_rows($notifications) > 0): ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Order</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Time</th>
                </tr>
                <?php while($notification = mysqli_fetch_assoc($notifications)): ?>
                    <tr class="<?= $notification['is_read'] ? '' : 'unread' ?>">
                        <td><?= htmlspecialchars($notification['id']) ?></td>
                        <td>#<?= htmlspecialchars($notification['order_id']) ?></td>
                        <td><?= htmlspecialchars($notification['message']) ?></td>
                        <td><?= $notification['is_read'] ? 'Read' : 'Unread' ?></td>
                        <td><?= htmlspecialchars($notification['created_at']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="notice">No notifications yet.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>