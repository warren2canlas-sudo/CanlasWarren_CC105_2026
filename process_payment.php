<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])){
    die("Cart is empty!");
}

if(isset($_POST['pay'])){
    $method = $_POST['method'] ?? 'unknown';
    $user_id = $_SESSION['user']['id'];
    $total = 0;

    /* CALCULATE TOTAL */
    foreach($_SESSION['cart'] as $id => $qty){
        $food = mysqli_fetch_assoc(mysqli_query($connection, "SELECT * FROM foods WHERE id=$id"));
        $total += $food['price'] * $qty;
    }

    /* VALIDATE BASED ON PAYMENT METHOD */
    $reference = '';
    $payment_details = '';

    if($method === 'gcash' || $method === 'maya'){
        $reference = $_POST['reference'] ?? '';
        if(empty($reference)){
            die("Reference number is required!");
        }
        $payment_details = "Reference: " . $reference;
    } elseif($method === 'cod'){
        $instructions = $_POST['instructions'] ?? '';
        $payment_details = "COD | Instructions: " . ($instructions ? $instructions : "None");
    } else {
        die("Invalid payment method!");
    }

    /* INSERT ORDER */
    mysqli_query($connection, "INSERT INTO orders (user_id,total) VALUES ($user_id,$total)");
    $order_id = mysqli_insert_id($connection);

    if(!$order_id){
        die("Failed to create order!");
    }

    /* INSERT ITEMS */
    foreach($_SESSION['cart'] as $id => $qty){
        $escaped_qty = mysqli_real_escape_string($connection, $qty);
        $escaped_id = mysqli_real_escape_string($connection, $id);
        mysqli_query($connection, "
        INSERT INTO order_items (order_id,food_id,quantity)
        VALUES ($order_id,$escaped_id,$escaped_qty)
        ");
    }

    /* RECORD PAYMENT */
    $escaped_method = mysqli_real_escape_string($connection, $method);
    $escaped_details = mysqli_real_escape_string($connection, $payment_details);
    
    mysqli_query($connection, "CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        method VARCHAR(50) NOT NULL,
        details TEXT,
        status VARCHAR(20) NOT NULL DEFAULT 'Pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    
    mysqli_query($connection, "INSERT INTO payments (order_id,method,details,status) VALUES ($order_id,'$escaped_method','$escaped_details','Pending')");

    /* CREATE DELIVERY */
    mysqli_query($connection, "CREATE TABLE IF NOT EXISTS deliveries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        rider_id INT,
        status VARCHAR(50) NOT NULL DEFAULT 'Preparing',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    
    mysqli_query($connection, "INSERT INTO deliveries (order_id,status) VALUES ($order_id,'Preparing')");

    /* CLEAR CART */
    unset($_SESSION['cart']);

    /* REDIRECT TO SUCCESS */
    header("Location: payment_success.php?order_id=$order_id");
    exit();
}
?>

