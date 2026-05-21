<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user']['id']);

if(isset($_POST['confirm_received'])){
    $delivery_id = intval($_POST['delivery_id']);
    $order_id = intval($_POST['order_id']);

    mysqli_query($connection, "UPDATE deliveries SET status='Delivered' WHERE id=$delivery_id");
    mysqli_query($connection, "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");

    $message = "User " . mysqli_real_escape_string($connection, $_SESSION['user']['name']) . " confirmed receipt for Order #$order_id.";
    mysqli_query($connection, "INSERT INTO notifications (user_id, order_id, message) VALUES ($user_id, $order_id, '$message')");

    header("Location: my_orders.php?success=1");
    exit();
}

$orders = mysqli_query($connection, "SELECT o.*, d.status AS delivery_status, d.id AS delivery_id FROM orders o LEFT JOIN deliveries d ON d.order_id=o.id WHERE o.user_id=$user_id ORDER BY o.id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #fff8e1; color: #333; }
        .page-header { background: #ff7043; color: white; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .page-title { margin: 0; font-size: 24px; font-weight: bold; }
        .btn { display: inline-block; padding: 10px 16px; border-radius: 5px; border: none; cursor: pointer; font-weight: bold; text-decoration: none; transition: all 0.3s ease; }
        .btn-secondary { background: rgba(255,255,255,0.2); color: white; }
        .btn-secondary:hover { background: rgba(255,255,255,0.3); }
        .main { max-width: 1000px; margin: 0 auto; padding: 30px 20px; }
        .message { background: #dcedc8; color: #33691e; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { padding: 14px 12px; border-bottom: 1px solid #ddd; text-align: left; }
        .table th { background: #ffab91; color: #333; }
        .status-pill { display: inline-block; padding: 6px 12px; border-radius: 12px; font-size: 13px; font-weight: bold; }
        .pending { background: #ffe082; color: #5d4037; }
        .preparing { background: #ffcc80; color: #5d4037; }
        .on-the-way { background: #81c784; color: #1b5e20; }
        .delivered { background: #4caf50; color: white; }
        .action-btn { background: #4caf50; color: white; border: none; border-radius: 8px; padding: 10px 14px; cursor: pointer; }
        .action-btn:hover { background: #43a047; }
        .empty { padding: 30px; background: white; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.08); text-align: center; }
    </style>
</head>
<body>
<header class="page-header">
    <div>
        <h1 class="page-title">My Orders</h1>
        <p>Track your orders and confirm receipt once they arrive.</p>
    </div>
    <div>
        <a href="customer.php" class="btn btn-secondary">← Back to Menu</a>
        <a href="logout.php" class="btn btn-secondary">Logout</a>
    </div>
</header>
<div class="main">
    <?php if(isset($_GET['success'])): ?>
        <div class="message">Thank you! Your order receipt has been confirmed and the admin has been notified.</div>
    <?php endif; ?>

    <?php if(mysqli_num_rows($orders) > 0): ?>
        <table class="table">
            <tr>
                <th>Order ID</th>
                <th>Total</th>
                <th>Delivery Status</th>
                <th>Action</th>
            </tr>
            <?php while($order = mysqli_fetch_assoc($orders)): ?>
                <tr>
                    <td>#<?= htmlspecialchars($order['id']) ?></td>
                    <td>₱<?= number_format((float)$order['total'], 2) ?></td>
                    <td>
                        <?php
                            $status = $order['delivery_status'] ?: 'Pending';
                            $statusClass = str_replace(' ', '-', strtolower($status));
                        ?>
                        <span class="status-pill <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($status) ?></span>
                    </td>
                    <td>
                        <?php if($order['delivery_id'] && $order['delivery_status'] === 'On the way'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="delivery_id" value="<?= intval($order['delivery_id']) ?>">
                                <input type="hidden" name="order_id" value="<?= intval($order['id']) ?>">
                                <button type="submit" name="confirm_received" class="action-btn">Confirm Received</button>
                            </form>
                        <?php elseif($order['delivery_status'] === 'Delivered'): ?>
                            <span class="status-pill delivered">Received</span>
                        <?php elseif($order['delivery_id']): ?>
                            <span>Waiting for delivery</span>
                        <?php else: ?>
                            <span>No delivery created yet</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <div class="empty">
            <p>You have no orders yet.</p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>