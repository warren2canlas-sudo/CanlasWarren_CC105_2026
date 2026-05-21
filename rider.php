<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'rider'){
    header("Location: login.php");
    exit();
}

$rider_id = $_SESSION['user']['id'];
$rider_name = $_SESSION['user']['name'] ?? 'Rider';

// Create deliveries table if it doesn't exist
mysqli_query($connection, "CREATE TABLE IF NOT EXISTS deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    rider_id INT,
    status VARCHAR(50) NOT NULL DEFAULT 'Preparing',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

$pending_deliveries = mysqli_query($connection, "SELECT d.*, o.total, u.name as customer_name FROM deliveries d LEFT JOIN orders o ON d.order_id = o.id LEFT JOIN users u ON o.user_id = u.id WHERE d.rider_id IS NULL ORDER BY d.id DESC");

$new_assignments = mysqli_query($connection, "SELECT d.*, o.total, u.name as customer_name FROM deliveries d LEFT JOIN orders o ON d.order_id = o.id LEFT JOIN users u ON o.user_id = u.id WHERE d.rider_id=$rider_id AND TRIM(d.status)='Preparing' ORDER BY d.id DESC");

$in_progress_deliveries = mysqli_query($connection, "SELECT d.*, o.total, u.name as customer_name FROM deliveries d LEFT JOIN orders o ON d.order_id = o.id LEFT JOIN users u ON o.user_id = u.id WHERE d.rider_id=$rider_id AND TRIM(d.status)='On the way' ORDER BY d.id DESC");

$completed_deliveries = mysqli_query($connection, "SELECT d.*, o.total, u.name as customer_name FROM deliveries d LEFT JOIN orders o ON d.order_id = o.id LEFT JOIN users u ON o.user_id = u.id WHERE d.rider_id=$rider_id AND TRIM(d.status)='Delivered' ORDER BY d.id DESC");

if(isset($_POST['accept'])){
    $id = intval($_POST['id']);
    mysqli_query($connection, "UPDATE deliveries SET rider_id=$rider_id WHERE id=$id");
    header("Location: rider.php");
    exit();
}

if(isset($_POST['update_status'])){
    $id = intval($_POST['delivery_id']);
    $status = mysqli_real_escape_string($connection, $_POST['status']);
    
    $result = mysqli_query($connection, "UPDATE deliveries SET status='$status' WHERE id=$id");
    
    if($result && $status === 'Delivered'){
        $deliveryResult = mysqli_query($connection, "SELECT order_id FROM deliveries WHERE id=$id");
        if($deliveryRow = mysqli_fetch_assoc($deliveryResult)){
            $order_id = intval($deliveryRow['order_id']);
            
            mysqli_query($connection, "CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                order_id INT NOT NULL,
                message TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )");
            
            // Get admin user to send notification to
            $admin_result = mysqli_query($connection, "SELECT id FROM users WHERE role='admin' LIMIT 1");
            if($admin_row = mysqli_fetch_assoc($admin_result)){
                $admin_id = intval($admin_row['id']);
            } else {
                $admin_id = 1;
            }
            
            $rider_name = mysqli_real_escape_string($connection, $_SESSION['user']['name'] ?? 'Rider');
            $message = "Order #$order_id has been delivered by $rider_name.";
            mysqli_query($connection, "INSERT INTO notifications (user_id, order_id, message) VALUES ($admin_id, $order_id, '$message')");
        }
    }
    
    header("Location: rider.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rider Dashboard</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff8e1;
            margin: 0;
            color: #333;
        }

        .page-header {
            background: #ff7043;
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .page-title {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .btn-secondary:hover {
            background: rgba(255,255,255,0.3);
        }

        .main {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        h3 {
            color: #ff7043;
            font-size: 20px;
            margin-top: 30px;
            padding-bottom: 10px;
            border-bottom: 2px solid #ff7043;
        }

        .delivery-card {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid #ff7043;
        }
        
        .order-id {
            font-size: 18px;
            font-weight: bold;
            color: #ff7043;
            margin-bottom: 10px;
        }
        
        .status {
            padding: 6px 12px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
            margin: 10px 0;
            font-size: 12px;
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
        
        .delivery-info {
            margin: 15px 0;
        }

        .delivery-info p {
            margin: 8px 0;
            color: #666;
            font-size: 14px;
        }
        
        .delivery-info .label {
            font-weight: bold;
            color: #333;
        }
        
        .customer-section {
            background: #f5f5f5;
            padding: 12px 15px;
            border-radius: 5px;
            margin: 12px 0;
            border-left: 3px solid #ff7043;
        }
        
        .customer-section p {
            margin: 6px 0;
        }
        
        .form-group {
            margin: 15px 0;
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        select, button {
            padding: 10px 12px;
            border-radius: 5px;
            border: 1px solid #ddd;
            cursor: pointer;
            font-size: 14px;
        }
        
        select {
            background: white;
            color: #333;
        }
        
        button {
            background: #ff7043;
            color: white;
            border: none;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        button:hover {
            background: #e64a19;
        }
        
        .accept-btn {
            background: #4caf50;
        }
        
        .accept-btn:hover {
            background: #45a049;
        }
        
        .empty {
            text-align: center;
            color: #999;
            padding: 40px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        @media (max-width: 600px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-group {
                flex-direction: column;
            }

            select, button {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<header class="page-header">
    <h1 class="page-title">🏍️ Rider Dashboard</h1>
    <div class="page-actions">
        <a href="forgot_password.php" class="btn btn-secondary">🔐 Forgot Password</a>
        <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
    </div>
</header>

<main class="main">
    <h3>📦 Available Deliveries (No Rider Assigned Yet)</h3>

    <?php
    $count_pending = 0;
    while($d = mysqli_fetch_assoc($pending_deliveries)): 
        $count_pending++;
    ?>

    <div class="delivery-card">
        <div class="order-id">Order #<?= htmlspecialchars($d['order_id']) ?></div>
        <div class="status preparing"><?= htmlspecialchars($d['status'] ?? 'Pending') ?></div>
        
        <div class="customer-section">
            <p><span class="label">👤 Customer:</span> <?= htmlspecialchars($d['customer_name'] ?? 'N/A') ?></p>
        </div>
        
        <div class="delivery-info">
            <p><strong>💰 Total Amount:</strong> ₱<?= number_format($d['total'] ?? 0, 2) ?></p>
        </div>
        
        <form method="POST" style="margin-top: 10px;">
            <input type="hidden" name="id" value="<?= $d['id'] ?>">
            <button name="accept" class="accept-btn">✅ Accept Delivery</button>
        </form>
    </div>

    <?php endwhile; ?>

    <?php if($count_pending == 0): ?>
    <div class="empty">
        <p>✨ No pending deliveries available</p>
    </div>
    <?php endif; ?>

    <h3>🎯 New Assignments from Admin</h3>

    <?php
    $count_new = 0;
    while($d = mysqli_fetch_assoc($new_assignments)): 
        $count_new++;
    ?>

    <div class="delivery-card">
        <div class="order-id">Order #<?= htmlspecialchars($d['order_id']) ?></div>
        <div class="status preparing">🔧 Preparing</div>
        
        <div class="customer-section">
            <p><span class="label">👤 Customer:</span> <?= htmlspecialchars($d['customer_name'] ?? 'N/A') ?></p>
        </div>
        
        <div class="delivery-info">
            <p><strong>💰 Total Amount:</strong> ₱<?= number_format($d['total'] ?? 0, 2) ?></p>
        </div>
        
        <div class="form-group">
            <form method="POST" style="display: flex; gap: 10px; width: 100%; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="delivery_id" value="<?= $d['id'] ?>">
                <select name="status" required>
                    <option value="Preparing" selected>🔧 Preparing</option>
                    <option value="On the way">🚗 On the way</option>
                    <option value="Delivered">✅ Delivered</option>
                </select>
                <button name="update_status" style="background: #2196f3; color: white; padding: 10px 16px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; transition: all 0.3s ease;" onmouseover="this.style.background='#0b7dda'" onmouseout="this.style.background='#2196f3'">📤 Update Status</button>
            </form>
        </div>
    </div>

    <?php endwhile; ?>

    <?php if($count_new == 0): ?>
    <div class="empty">
        <p>✨ No new assignments from admin</p>
    </div>
    <?php endif; ?>

    <h3>🚗 In Progress Deliveries</h3>

    <?php
    $count_progress = 0;
    while($d = mysqli_fetch_assoc($in_progress_deliveries)): 
        $count_progress++;
    ?>

    <div class="delivery-card">
        <div class="order-id">Order #<?= htmlspecialchars($d['order_id']) ?></div>
        <div class="status on-the-way">🚗 On the way</div>
        
        <div class="customer-section">
            <p><span class="label">👤 Customer:</span> <?= htmlspecialchars($d['customer_name'] ?? 'N/A') ?></p>
        </div>
        
        <div class="delivery-info">
            <p><strong>💰 Total Amount:</strong> ₱<?= number_format($d['total'] ?? 0, 2) ?></p>
        </div>
        
        <div class="form-group">
            <form method="POST" style="display: flex; gap: 10px; width: 100%; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="delivery_id" value="<?= $d['id'] ?>">
                <select name="status" required>
                    <option value="Preparing">🔧 Preparing</option>
                    <option value="On the way" selected>🚗 On the way</option>
                    <option value="Delivered">✅ Delivered</option>
                </select>
                <button name="update_status" style="background: #2196f3; color: white; padding: 10px 16px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; transition: all 0.3s ease;" onmouseover="this.style.background='#0b7dda'" onmouseout="this.style.background='#2196f3'">📤 Update Status</button>
            </form>
        </div>
    </div>

    <?php endwhile; ?>

    <?php if($count_progress == 0): ?>
    <div class="empty">
        <p>✨ No deliveries in progress</p>
    </div>
    <?php endif; ?>

    <h3>✅ Completed Deliveries</h3>

    <?php
    $count_completed = 0;
    while($d = mysqli_fetch_assoc($completed_deliveries)): 
        $count_completed++;
    ?>

    <div class="delivery-card">
        <div class="order-id">Order #<?= htmlspecialchars($d['order_id']) ?></div>
        <div class="status delivered">✅ Delivered</div>
        
        <div class="customer-section">
            <p><span class="label">👤 Customer:</span> <?= htmlspecialchars($d['customer_name'] ?? 'N/A') ?></p>
        </div>
        
        <div class="delivery-info">
            <p><strong>💰 Total Amount:</strong> ₱<?= number_format($d['total'] ?? 0, 2) ?></p>
        </div>
    </div>

    <?php endwhile; ?>

    <?php if($count_completed == 0): ?>
    <div class="empty">
        <p>✨ No completed deliveries yet</p>
    </div>
    <?php endif; ?>
</main>

</body>
</html>