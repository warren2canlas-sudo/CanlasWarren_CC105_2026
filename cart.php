<?php
session_start();
include('connection.php');

if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

/* REMOVE ITEM */
if(isset($_GET['remove'])){
    $id = $_GET['remove'];
    unset($_SESSION['cart'][$id]);
}

/* UPDATE QUANTITY */
if(isset($_POST['update'])){
    foreach($_POST['qty'] as $id => $qty){
        if($qty <= 0){
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
    }
}

/* CALCULATE TOTAL QUANTITY */
$total_qty = 0;
if(!empty($_SESSION['cart'])){
    foreach($_SESSION['cart'] as $qty){
        $total_qty += $qty;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Shopping Cart</title>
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

        .btn-primary {
            background: white;
            color: #ff7043;
        }

        .btn-primary:hover {
            background: #f5f5f5;
        }

        .main {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        table th, table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        table th {
            background: #ff7043;
            color: white;
            font-weight: bold;
        }
        
        table tr:hover {
            background: #fff9e6;
        }

        table td {
            color: #333;
        }
        
        input[type="number"] {
            width: 70px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        button {
            background: #ff7043;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 15px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        button:hover {
            background: #e64a19;
        }
        
        a {
            color: #ff7043;
            text-decoration: none;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        .summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #ff7043;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state p {
            font-size: 16px;
            margin: 0 0 20px;
        }

        .checkout-link {
            display: inline-block;
            background: #ff7043;
            color: white;
            padding: 12px 24px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-top: 15px;
            transition: all 0.3s ease;
        }
        
        .checkout-link:hover {
            background: #e64a19;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 16px;
            background: #f5f5f5;
            border-radius: 5px;
        }

        @media (max-width: 600px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .summary {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

<header class="page-header">
    <h1 class="page-title">🛒 Shopping Cart</h1>
    <a href="customer.php" class="btn btn-secondary">← Back to Menu</a>
</header>

<main class="main">
    <div class="container">

        <?php if(empty($_SESSION['cart'])): ?>
            <div class="empty-state">
                <p>Your cart is empty</p>
                <a href="customer.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <table>
                    <tr>
                        <th>Food</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                    <?php
                    $total = 0;
                    foreach($_SESSION['cart'] as $id => $qty):
                        $food = mysqli_fetch_assoc(mysqli_query($connection, "SELECT * FROM foods WHERE id=$id"));
                        $sub = $food['price'] * $qty;
                        $total += $sub;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($food['name']) ?></td>
                            <td>₱<?= number_format($food['price'], 2) ?></td>
                            <td>
                                <input type="number" name="qty[<?= $id ?>]" value="<?= $qty ?>" min="1">
                            </td>
                            <td>₱<?= number_format($sub, 2) ?></td>
                            <td><a href="cart.php?remove=<?= $id ?>">Remove</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <div class="summary">
                    <button name="update" class="btn btn-primary">Update Cart</button>
                    <div class="total-amount">Total: ₱<?= number_format($total, 2) ?></div>
                </div>
            </form>

            <div style="text-align: center; margin-top: 20px;">
                <a href="checkout.php" class="checkout-link">✅ Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
