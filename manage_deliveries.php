<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

// Create deliveries table if it doesn't exist
mysqli_query($connection, "CREATE TABLE IF NOT EXISTS deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    rider_id INT,
    status VARCHAR(50) NOT NULL DEFAULT 'Preparing',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

// Handle rider assignment
if(isset($_POST['assign_rider'])){
    $delivery_id = intval($_POST['delivery_id']);
    $rider_id = !empty($_POST['rider_id']) ? intval($_POST['rider_id']) : NULL;
    
    if($rider_id) {
        // Assign rider and set status to Preparing if not already set
        mysqli_query($connection, "UPDATE deliveries SET rider_id=$rider_id, status='Preparing' WHERE id=$delivery_id");
    } else {
        // Unassign rider
        mysqli_query($connection, "UPDATE deliveries SET rider_id=NULL WHERE id=$delivery_id");
    }
    header("Location: manage_deliveries.php");
    exit();
}

// Handle status update
if(isset($_POST['update_status'])){
    $delivery_id = intval($_POST['delivery_id']);
    $status = mysqli_real_escape_string($connection, $_POST['status']);
    mysqli_query($connection, "UPDATE deliveries SET status='$status' WHERE id=$delivery_id");
    header("Location: manage_deliveries.php");
    exit();
}

// Handle delete
if(isset($_POST['delete_delivery'])){
    $delivery_id = intval($_POST['delivery_id']);
    mysqli_query($connection, "DELETE FROM deliveries WHERE id=$delivery_id");
    header("Location: manage_deliveries.php");
    exit();
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query based on filter
$query = "SELECT d.*, o.total, COALESCE(u.name, 'Unassigned') as rider_name 
          FROM deliveries d 
          LEFT JOIN orders o ON d.order_id = o.id
          LEFT JOIN users u ON d.rider_id = u.id";

if($filter == 'unassigned') {
    $query .= " WHERE d.rider_id IS NULL";
} elseif($filter == 'in-progress') {
    $query .= " WHERE d.rider_id IS NOT NULL AND TRIM(d.status) != 'Delivered'";
} elseif($filter == 'delivered') {
    $query .= " WHERE TRIM(d.status) = 'Delivered'";
}

$query .= " ORDER BY d.id DESC";

$deliveries = mysqli_query($connection, $query);

// Get all riders for assignment
$riders_result = mysqli_query($connection, "SELECT id, name FROM users WHERE role='rider' ORDER BY name");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Deliveries</title>
    <style>
        * {
            box-sizing: border-box;
        }
        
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
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
        }
        
        .brand { 
            font-size: 20px; 
            font-weight: bold; 
        }
        
        .logout, .back-link { 
            background: #f44336; 
            color: white; 
            text-decoration: none; 
            padding: 10px 18px; 
            border-radius: 6px; 
            font-weight: bold;
            transition: all 0.3s ease;
            margin-left: 10px;
        }
        
        .logout:hover, .back-link:hover {
            background: #d32f2f;
        }
        
        .container { 
            max-width: 1300px; 
            margin: 30px auto; 
            padding: 0 20px; 
        }
        
        h1 { 
            color: #ffe0b2; 
            margin-bottom: 20px;
        }
        
        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 16px;
            border: 2px solid #f44336;
            background: transparent;
            color: #f44336;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background: #f44336;
            color: white;
        }
        
        .delivery-table-wrapper {
            overflow-x: auto;
            background: #1e1e1e;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            color: #eee; 
        }
        
        th { 
            background: #2b2b2b; 
            color: #ffab91;
            padding: 16px 12px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #444;
        }
        
        td { 
            padding: 14px 12px; 
            border-bottom: 1px solid #333; 
        }
        
        tr:hover { 
            background: rgba(255,255,255,0.04); 
        }
        
        .status {
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
            display: inline-block;
        }
        
        .status.preparing {
            background: #ffd54f;
            color: #333;
        }
        
        .status.on-the-way {
            background: #81c784;
            color: white;
        }
        
        .status.delivered {
            background: #4caf50;
            color: white;
        }
        
        .unassigned {
            color: #ff9800;
            font-weight: bold;
        }
        
        select, input {
            padding: 8px 10px;
            border-radius: 4px;
            border: 1px solid #555;
            background: #2b2b2b;
            color: #fff;
            font-size: 13px;
        }
        
        button {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            font-size: 13px;
        }
        
        .btn-assign {
            background: #4caf50;
            color: white;
        }
        
        .btn-assign:hover {
            background: #45a049;
        }
        
        .btn-update {
            background: #2196f3;
            color: white;
        }
        
        .btn-update:hover {
            background: #0b7dda;
        }
        
        .btn-delete {
            background: #d32f2f;
            color: white;
        }
        
        .btn-delete:hover {
            background: #b71c1c;
        }
        
        .action-form {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .empty-message {
            text-align: center;
            color: #999;
            padding: 40px 20px;
            background: #1e1e1e;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .stats {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            background: #1e1e1e;
            padding: 15px 20px;
            border-radius: 6px;
            flex: 1;
            min-width: 150px;
        }
        
        .stat-label {
            color: #bbb;
            font-size: 12px;
            text-transform: uppercase;
        }
        
        .stat-value {
            color: #ffab91;
            font-size: 24px;
            font-weight: bold;
            margin-top: 8px;
        }
        
        @media (max-width: 900px) {
            .action-form {
                flex-direction: column;
            }
            
            select, input, button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">🚚 Admin • Manage Deliveries</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="logout.php" class="logout">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <h1>Manage Deliveries</h1>
    
    <div class="filters">
        <a href="?filter=all" class="filter-btn <?= $filter == 'all' ? 'active' : '' ?>">📋 All Deliveries</a>
        <a href="?filter=unassigned" class="filter-btn <?= $filter == 'unassigned' ? 'active' : '' ?>">⚠️ Unassigned</a>
        <a href="?filter=in-progress" class="filter-btn <?= $filter == 'in-progress' ? 'active' : '' ?>">🏃 In Progress</a>
        <a href="?filter=delivered" class="filter-btn <?= $filter == 'delivered' ? 'active' : '' ?>">✅ Delivered</a>
    </div>
    
    <?php if(mysqli_num_rows($deliveries) > 0): ?>
        <?php 
        // Count deliveries for stats
        $all_count = mysqli_num_rows(mysqli_query($connection, "SELECT id FROM deliveries"));
        $unassigned_count = mysqli_num_rows(mysqli_query($connection, "SELECT id FROM deliveries WHERE rider_id IS NULL"));
        $inprogress_count = mysqli_num_rows(mysqli_query($connection, "SELECT id FROM deliveries WHERE rider_id IS NOT NULL AND TRIM(status) != 'Delivered'"));
        $delivered_count = mysqli_num_rows(mysqli_query($connection, "SELECT id FROM deliveries WHERE TRIM(status) = 'Delivered'"));
        ?>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">Total</div>
                <div class="stat-value"><?= $all_count ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Unassigned</div>
                <div class="stat-value"><?= $unassigned_count ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">In Progress</div>
                <div class="stat-value"><?= $inprogress_count ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Delivered</div>
                <div class="stat-value"><?= $delivered_count ?></div>
            </div>
        </div>
        
        <div class="delivery-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Assigned Rider</th>
                        <th>Assign/Change Rider</th>
                        <th>Update Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($delivery = mysqli_fetch_assoc($deliveries)): ?>
                        <tr>
                            <td><strong>#<?= htmlspecialchars($delivery['order_id']) ?></strong></td>
                            <td>₱<?= number_format($delivery['total'] ?? 0, 2) ?></td>
                            <td>
                                <?php 
                                $status_class = strtolower(str_replace(' ', '-', $delivery['status']));
                                ?>
                                <span class="status <?= $status_class ?>"><?= htmlspecialchars($delivery['status']) ?></span>
                            </td>
                            <td>
                                <?php if($delivery['rider_id']): ?>
                                    <strong><?= htmlspecialchars($delivery['rider_name']) ?></strong>
                                <?php else: ?>
                                    <span class="unassigned">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="delivery_id" value="<?= intval($delivery['id']) ?>">
                                    <select name="rider_id">
                                        <option value="">-- Select Rider --</option>
                                        <?php 
                                        mysqli_data_seek($riders_result, 0);
                                        while($rider = mysqli_fetch_assoc($riders_result)): 
                                        ?>
                                            <option value="<?= $rider['id'] ?>" <?= $delivery['rider_id'] == $rider['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($rider['name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <button type="submit" name="assign_rider" class="btn-assign">Assign</button>
                                </form>
                            </td>
                            <td>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="delivery_id" value="<?= intval($delivery['id']) ?>">
                                    <select name="status">
                                        <option value="Preparing" <?= $delivery['status'] == 'Preparing' ? 'selected' : '' ?>>Preparing</option>
                                        <option value="On the way" <?= $delivery['status'] == 'On the way' ? 'selected' : '' ?>>On the way</option>
                                        <option value="Delivered" <?= $delivery['status'] == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn-update">Update</button>
                                </form>
                            </td>
                            <td>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="delivery_id" value="<?= intval($delivery['id']) ?>">
                                    <button type="submit" name="delete_delivery" class="btn-delete" onclick="return confirm('Delete this delivery?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-message">
            <p>✨ No delivery records found.</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>