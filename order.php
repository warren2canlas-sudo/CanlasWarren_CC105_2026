<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

if(isset($_POST['order'])){
    $food_id = $_POST['food_id'];
    $qty = $_POST['qty'];

    if(isset($_SESSION['cart'][$food_id])){
        $_SESSION['cart'][$food_id] += $qty;
    } else {
        $_SESSION['cart'][$food_id] = $qty;
    }

    header("Location: cart.php");
    exit();
}
?>