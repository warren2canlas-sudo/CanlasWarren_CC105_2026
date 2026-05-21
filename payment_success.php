<?php
session_start();
include('connection.php');

if(!isset($_GET['order_id'])){
    die("Order ID not found!");
}

$order_id = $_GET['order_id'];
$order = mysqli_fetch_assoc(mysqli_query($connection, "SELECT * FROM orders WHERE id=$order_id"));

if(!$order){
    die("Order not found!");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful</title>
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
        
        .container {
            background: white;
            padding: 50px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            margin: 50px auto;
        }
        
        .success-icon {
            font-size: 80px;
            margin: 0 0 20px;
            animation: bounce 0.6s ease-in-out;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        h1 {
            color: #ff7043;
            font-size: 32px;
            margin: 0 0 30px;
        }
        
        .info {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 5px;
            margin: 25px 0;
            text-align: left;
            border-left: 4px solid #ff7043;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .label {
            font-weight: bold;
            color: #666;
        }
        
        .value {
            color: #333;
            font-weight: 500;
        }
        
        .status-badge {
            display: inline-block;
            background: #4caf50;
            color: white;
            padding: 6px 12px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .message {
            color: #666;
            line-height: 1.6;
            margin: 20px 0;
        }
        
        .btn {
            display: inline-block;
            background: #ff7043;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            cursor: pointer;
            border: none;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            background: #e64a19;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="success-icon">✅</div>
    <h1>Payment Successful!</h1>
    
    <div class="info">
        <div class="info-row">
            <span class="label">Order ID:</span>
            <span class="value">#<?= htmlspecialchars($order_id) ?></span>
        </div>
        <div class="info-row">
            <span class="label">Total Amount:</span>
            <span class="value">₱<?= number_format($order['total'], 2) ?></span>
        </div>
        <div class="info-row">
            <span class="label">Status:</span>
            <span class="status-badge">Preparing</span>
        </div>
    </div>
    
    <p class="message">Your order has been confirmed and is being prepared. A rider will be assigned soon to deliver your meal.</p>
    
    <a href="customer.php" class="btn">Back to Menu</a>
</div>

</body>
</html>
