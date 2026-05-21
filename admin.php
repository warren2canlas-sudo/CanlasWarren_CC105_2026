<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    die("Access denied");
}

if(isset($_GET['mark_notifications_read'])){
    mysqli_query($connection, "UPDATE notifications SET is_read=1 WHERE is_read=0");
    header("Location: admin.php");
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

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    category VARCHAR(50) NOT NULL DEFAULT 'Food'
)");

$notificationsQuery = mysqli_query($connection, "SELECT * FROM notifications WHERE is_read=0 ORDER BY created_at DESC LIMIT 5");
$notificationsCount = mysqli_num_rows($notificationsQuery);

$totalProductsQuery = mysqli_query($connection, "SELECT COUNT(*) AS total FROM foods");
$totalProductsData = mysqli_fetch_assoc($totalProductsQuery);
$totalProducts = $totalProductsData['total'] ?? 0;

$totalSalesQuery = mysqli_query($connection, "SELECT SUM(total) AS total_sales FROM orders");
$totalSalesData = mysqli_fetch_assoc($totalSalesQuery);
$totalSales = $totalSalesData['total_sales'] ?? 0;

$totalOrdersQuery = mysqli_query($connection, "SELECT COUNT(*) AS total_orders FROM orders");
$totalOrdersData = mysqli_fetch_assoc($totalOrdersQuery);
$totalOrders = $totalOrdersData['total_orders'] ?? 0;

$pendingOrdersQuery = mysqli_query($connection, "SELECT COUNT(*) AS pending FROM deliveries WHERE COALESCE(TRIM(status), '') != 'Delivered'");
$pendingOrdersData = mysqli_fetch_assoc($pendingOrdersQuery);
$pendingOrders = $pendingOrdersData['pending'] ?? 0;

$foods = mysqli_query($connection, "SELECT * FROM foods ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Carinderia Admin</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #121212;
            color: #f1f1f1;
        }

        .topbar {
            background: #c62828;
            padding: 18px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .topbar-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .logout,
        .btn-warning {
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: bold;
            display: inline-block;
        }

        .logout {
            background: #f44336;
        }

        .btn-warning {
            background: #ffb300;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .button-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .action-card {
            background: #1f1f1f;
            border: 1px solid #333;
            border-radius: 14px;
            padding: 22px;
            color: #fff;
            text-decoration: none;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .action-card:hover {
            transform: translateY(-2px);
            border-color: #ff8a65;
        }

        .action-card h3 {
            margin: 0 0 10px;
            font-size: 16px;
            color: #ffb74d;
        }

        .action-card p {
            margin: 0;
            color: #ddd;
        }

        .card {
            background: #1f1f1f;
            border: 1px solid #333;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
        }

        .card h3 {
            margin: 0 0 12px;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #ffb74d;
        }

        .card p {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
            color: #ffffff;
        }

        .section {
            background: #1b1b1b;
            border: 1px solid #2c2c2c;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 30px;
        }

        .section h2 {
            margin-top: 0;
            color: #ffe0b2;
        }

        .grid {
            display: grid;
            gap: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            color: #eee;
        }

        table th, table td {
            padding: 14px 12px;
            border-bottom: 1px solid #333;
            text-align: left;
        }

        table th {
            background: #2b2b2b;
            color: #ffab91;
        }

        table tr:hover {
            background: rgba(255,255,255,0.04);
        }

        .form-row {
            display: grid;
            gap: 15px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #333;
            background: #121212;
            color: #f1f1f1;
        }

        button {
            background: #d32f2f;
            color: white;
            border: none;
            padding: 14px 24px;
            border-radius: 9px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        button:hover {
            background: #ff3d00;
        }

        .footer-link {
            display: inline-block;
            margin-top: 16px;
            color: #ff8a65;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="brand">Carinderia Hub Admin</div>
    <div class="topbar-actions">
        <a href="forgot_password.php" class="btn-warning">🔐 Forgot Password</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="container">
    <div class="cards">
        <div class="card">
            <h3>Total Products</h3>
            <p><?= $totalProducts ?></p>
        </div>
        <div class="card">
            <h3>Total Orders</h3>
            <p><?= $totalOrders ?></p>
        </div>
        <div class="card">
            <h3>Total Sales</h3>
            <p>₱<?= number_format($totalSales, 2) ?></p>
        </div>
        <div class="card">
            <h3>Pending Deliveries</h3>
            <p><?= $pendingOrders ?></p>
        </div>
        <div class="card">
            <h3>New Notifications</h3>
            <p><?= $notificationsCount ?></p>
        </div>
    </div>

    <?php if($notificationsCount > 0): ?>
    <div class="section">
        <h2>Notifications</h2>
        <table>
            <tr>
                <th>Order</th>
                <th>Message</th>
                <th>Time</th>
            </tr>
            <?php while($notification = mysqli_fetch_assoc($notificationsQuery)): ?>
            <tr>
                <td>#<?= htmlspecialchars($notification['order_id']) ?></td>
                <td><?= htmlspecialchars($notification['message']) ?></td>
                <td><?= htmlspecialchars($notification['created_at']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <a href="admin.php?mark_notifications_read=1" class="footer-link">Mark all notifications as read</a>
    </div>
    <?php endif; ?>

    <div class="section">
        <h2>Admin Control Center</h2>
        <div class="button-grid">
            <a class="action-card" href="manage_users.php">
                <h3>Manage Users</h3>
                <p>View customers, riders, and admins in one place.</p>
            </a>
            <a class="action-card" href="manage_foods.php">
                <h3>Manage Foods</h3>
                <p>Edit menu items, pricing, and availability.</p>
            </a>
            <a class="action-card" href="manage_orders.php">
                <h3>Manage Orders</h3>
                <p>Track orders, status, and order details.</p>
            </a>
            <a class="action-card" href="manage_payments.php">
                <h3>Manage Payments</h3>
                <p>Review transactions and verify payments.</p>
            </a>
            <a class="action-card" href="manage_deliveries.php">
                <h3>Manage Deliveries</h3>
                <p>Assign riders and update delivery status.</p>
            </a>
            <a class="action-card" href="notifications.php">
                <h3>Notifications</h3>
                <p>View user confirmations and admin alerts.</p>
            </a>
            <a class="action-card" href="reports.php">
                <h3>Reports & Analytics</h3>
                <p>View sales, users, and delivery analytics.</p>
            </a>
        </div>
    </div>

    <div class="section">
        <h2>Inventory</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Food</th>
                <th>Category</th>
                <th>Price</th>
                <th>Image</th>
            </tr>
            <?php while($f = mysqli_fetch_assoc($foods)): ?>
            <tr>
                <td>#<?= $f['id'] ?></td>
                <td><?= htmlspecialchars($f['name']) ?></td>
                <td><?= htmlspecialchars($f['category']) ?></td>
                <td>₱<?= number_format($f['price'], 2) ?></td>
                <td><?= htmlspecialchars($f['image'] ?: 'N/A') ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <p style="margin-top: 10px;"><a href="manage_foods.php" style="color: #4caf50;">Manage Foods →</a></p>
    </div>
</div>

</body>
</html>