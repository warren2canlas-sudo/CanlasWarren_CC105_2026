<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    method VARCHAR(50) NOT NULL,
    details TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($connection, "ALTER TABLE payments ADD COLUMN IF NOT EXISTS details TEXT");

if(isset($_POST['mark_paid'])){
    $order_id = intval($_POST['order_id']);
    mysqli_query($connection, "UPDATE payments SET status='Paid' WHERE order_id=$order_id");
    
    // Notify the user
    $user_query = mysqli_query($connection, "SELECT user_id FROM orders WHERE id = $order_id");
    $user_data = mysqli_fetch_assoc($user_query);
    $user_id = $user_data['user_id'];
    $message = "Payment for your order #$order_id has been confirmed as paid.";
    mysqli_query($connection, "INSERT INTO notifications (user_id, order_id, message) VALUES ($user_id, $order_id, '$message')");
    
    header("Location: manage_payments.php");
    exit();
}

if(isset($_POST['delete_payment'])){
    $order_id = intval($_POST['order_id']);
    mysqli_query($connection, "DELETE FROM payments WHERE order_id=$order_id");
    header("Location: manage_payments.php");
    exit();
}

$status_filter = $_GET['status'] ?? 'pending';
if(!in_array($status_filter, ['all', 'pending', 'paid'], true)){
    $status_filter = 'pending';
}

$sql = "SELECT o.id, o.user_id, o.total, o.created_at, p.method, p.details, COALESCE(p.status, 'Pending') AS payment_status FROM orders o JOIN payments p ON p.order_id=o.id";
if($status_filter === 'pending'){
    $sql .= " WHERE p.status = 'Pending'";
} elseif($status_filter === 'paid'){
    $sql .= " WHERE p.status = 'Paid'";
}
$sql .= " ORDER BY o.created_at DESC";

$payments = mysqli_query($connection, $sql);

if (!$payments) {
    die("Database query failed: " . mysqli_error($connection));
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Payments</title>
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
        .delete-btn {
            background: #f44336;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 14px;
            cursor: pointer;
        }
        .delete-btn:hover {
            background: #d32f2f;
        }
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
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">Admin • Manage Payments</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <h1>Manage Payments</h1>
    <p class="note">Track order payments and mark them as received.</p>
    <div class="filter-bar">
        <a class="filter-link <?= $status_filter === 'pending' ? 'active' : '' ?>" href="manage_payments.php?status=pending">Pending Payments</a>
        <a class="filter-link <?= $status_filter === 'paid' ? 'active' : '' ?>" href="manage_payments.php?status=paid">Paid Orders</a>
        <a class="filter-link <?= $status_filter === 'all' ? 'active' : '' ?>" href="manage_payments.php?status=all">All Payments</a>
    </div>
    <?php if(mysqli_num_rows($payments) > 0): ?>
    <table>
        <tr>
            <th>Order ID</th>
            <th>User ID</th>
            <th>Amount</th>
            <th>Payment Method</th>
            <th>Payment Status</th>
            <th>Order Date</th>
            <th>Action</th>
        </tr>
        <?php while($payment = mysqli_fetch_assoc($payments)): ?>
        <tr>
            <td>#<?= htmlspecialchars($payment['id']) ?></td>
            <td><?= htmlspecialchars($payment['user_id']) ?></td>
            <td>₱<?= number_format((float)$payment['total'], 2) ?></td>
            <td><?= htmlspecialchars($payment['method'] ?: 'N/A') ?></td>
            <td>
                <?php if($payment['payment_status'] !== 'Paid'): ?>
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="order_id" value="<?= intval($payment['id']) ?>">
                        <button type="submit" name="mark_paid" class="action-btn">Mark as Paid</button>
                    </form>
                <?php else: ?>
                    Paid
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($payment['created_at']) ?></td>
            <td>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="order_id" value="<?= intval($payment['id']) ?>">
                    <button type="submit" name="delete_payment" class="delete-btn" onclick="return confirm('Are you sure you want to delete this payment?')">Delete</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <p>No payment records found.</p>
    <?php endif; ?>
</div>
</body>
</html>