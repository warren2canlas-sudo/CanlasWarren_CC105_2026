<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

if(isset($_POST['mark_delivered'])){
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
    
    // Notify the user
    $user_query = mysqli_query($connection, "SELECT user_id FROM orders WHERE id = $order_id");
    $user_data = mysqli_fetch_assoc($user_query);
    $user_id = $user_data['user_id'];
    $message = "Your order #$order_id has been delivered.";
    mysqli_query($connection, "INSERT INTO notifications (user_id, order_id, message) VALUES ($user_id, $order_id, '$message')");
    
    header("Location: manage_orders.php");
    exit();
}

$status_filter = $_GET['status'] ?? 'all';
if(!in_array($status_filter, ['all', 'pending', 'delivered'], true)){
    $status_filter = 'all';
}

$sql = "SELECT o.*, d.status AS delivery_status, d.id AS delivery_id FROM orders o LEFT JOIN deliveries d ON d.order_id=o.id";
if($status_filter === 'pending'){
    $sql .= " WHERE COALESCE(TRIM(d.status), '') != 'Delivered'";
} elseif($status_filter === 'delivered'){
    $sql .= " WHERE TRIM(d.status) = 'Delivered'";
}
$sql .= " ORDER BY o.id DESC";

$orders = mysqli_query($connection, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Orders</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #121212; color: #f1f1f1; }
        .topbar { background: #c62828; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 20px; font-weight: bold; }
        .logout, .back-link { background: #f44336; color: white; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-weight: bold; }
        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        h1 { color: #ffe0b2; }
        table { width: 100%; border-collapse: collapse; color: #eee; margin-top: 20px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #333; text-align: left; }
        th { background: #2b2b2b; color: #ffab91; }
        tr:hover { background: rgba(255,255,255,0.04); }
        .note { color: #ffcc80; margin-top: 10px; }
        .filter-bar { margin: 22px 0; display: flex; gap: 10px; flex-wrap: wrap; }
        .filter-link {
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            color: #f1f1f1;
            background: #333;
            border: 1px solid transparent;
        }
        .filter-link.active,
        .filter-link:hover {
            background: #ff7043;
            border-color: #ff8a65;
        }
        .action-btn {
            background: #4caf50;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 14px;
            cursor: pointer;
        }
        .action-btn:hover {
            background: #43a047;
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">Admin • Manage Orders</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <h1>Manage Orders</h1>
    <p class="note">This page shows recent orders. Use the action button to mark delivery as received when customer gets the order.</p>
    <div class="filter-bar">
        <a class="filter-link <?= $status_filter === 'all' ? 'active' : '' ?>" href="manage_orders.php?status=all">All Orders</a>
        <a class="filter-link <?= $status_filter === 'pending' ? 'active' : '' ?>" href="manage_orders.php?status=pending">Pending Deliveries</a>
        <a class="filter-link <?= $status_filter === 'delivered' ? 'active' : '' ?>" href="manage_orders.php?status=delivered">Delivered Orders</a>
    </div>
    <?php if(mysqli_num_rows($orders) > 0): ?>
    <table>
        <tr>
            <th>Order ID</th>
            <th>User ID</th>
            <th>Total</th>
            <th>Delivery Status</th>
            <th>Action</th>
        </tr>
        <?php while($order = mysqli_fetch_assoc($orders)): ?>
            <tr>
                <td><?= htmlspecialchars((string)$order['id']) ?></td>
                <td><?= htmlspecialchars((string)$order['user_id']) ?></td>
                <td>₱<?= number_format((float)$order['total'], 2) ?></td>
                <td><?= htmlspecialchars($order['delivery_status'] ?: 'Pending') ?></td>
                <td>
                    <?php if($order['delivery_id'] && $order['delivery_status'] !== 'Delivered'): ?>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="delivery_id" value="<?= intval($order['delivery_id']) ?>">
                            <input type="hidden" name="order_id" value="<?= intval($order['id']) ?>">
                            <button type="submit" name="mark_delivered" class="action-btn">Mark Delivered</button>
                        </form>
                    <?php elseif($order['delivery_status'] === 'Delivered'): ?>
                        Delivered
                    <?php else: ?>
                        No delivery record
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <p>No orders found.</p>
    <?php endif; ?>
</div>
</body>
</html>