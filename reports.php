<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

$totalUsersData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) AS total FROM users"));
$totalCustomersData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) AS total_customers FROM users WHERE role='customer'"));
$totalRidersData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) AS total_riders FROM users WHERE role='rider'"));
$totalProductsData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) AS total FROM foods"));
$totalOrdersData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) AS total_orders FROM orders"));
$totalSalesData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT SUM(total) AS total_sales FROM orders"));
$pendingDeliveriesData = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) AS pending FROM deliveries WHERE COALESCE(TRIM(status), '') != 'Delivered'"));

$totalUsers = $totalUsersData['total'] ?? 0;
$totalCustomers = $totalCustomersData['total_customers'] ?? 0;
$totalRiders = $totalRidersData['total_riders'] ?? 0;
$totalProducts = $totalProductsData['total'] ?? 0;
$totalOrders = $totalOrdersData['total_orders'] ?? 0;
$totalSales = $totalSalesData['total_sales'] ?? 0;
$pendingDeliveries = $pendingDeliveriesData['pending'] ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Reports</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #121212; color: #f1f1f1; }
        .topbar { background: #c62828; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 20px; font-weight: bold; }
        .logout, .back-link { background: #f44336; color: white; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-weight: bold; }
        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-top: 20px; }
        .card { background: #1f1f1f; border: 1px solid #333; border-radius: 14px; padding: 22px; }
        .card h3 { margin: 0 0 12px; font-size: 16px; letter-spacing: 0.8px; color: #ffb74d; }
        .card p { margin: 0; font-size: 28px; font-weight: bold; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">Admin • Reports</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <h1>Reports & Analytics</h1>
    <div class="cards">
        <div class="card"><h3>Total Users</h3><p><?= $totalUsers ?></p></div>
        <div class="card"><h3>Customers</h3><p><?= $totalCustomers ?></p></div>
        <div class="card"><h3>Riders</h3><p><?= $totalRiders ?></p></div>
        <div class="card"><h3>Food Items</h3><p><?= $totalProducts ?></p></div>
        <div class="card"><h3>Total Orders</h3><p><?= $totalOrders ?></p></div>
        <div class="card"><h3>Total Sales</h3><p>₱<?= number_format($totalSales, 2) ?></p></div>
        <div class="card"><h3>Pending Deliveries</h3><p><?= $pendingDeliveries ?></p></div>
    </div>
    <p style="margin-top: 24px; color: #ffcc80;">Add charts and time-based analytics later for stronger insights.</p>
</div>
</body>
</html>