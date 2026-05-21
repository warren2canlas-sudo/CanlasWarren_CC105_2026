<?php
session_start();
include('connection.php');

if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])){
    die("Cart is empty!");
}

$total = 0;

foreach($_SESSION['cart'] as $id => $qty){
    $food = mysqli_fetch_assoc(mysqli_query($connection, "SELECT * FROM foods WHERE id=$id"));
    $total += $food['price'] * $qty;
}

$method = $_GET['method'] ?? null;
?>

<!DOCTYPE html>
<html>
<head>
<title>Choose Payment Method</title>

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
        max-width: 800px;
        margin: 0 auto;
        padding: 30px 20px;
    }

    .total-section {
        background: white;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 30px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        text-align: center;
    }

    .total-label {
        color: #666;
        margin: 0 0 10px;
        font-size: 14px;
    }

    .total-amount {
        margin: 0;
        font-size: 36px;
        font-weight: bold;
        color: #ff7043;
    }

    .methods-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .method-card {
        background: white;
        border: 2px solid #ddd;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .method-card:hover {
        border-color: #ff7043;
        box-shadow: 0 4px 12px rgba(255,112,67,0.2);
        transform: translateY(-2px);
    }

    .method-card.active {
        border-color: #ff7043;
        background: #fff5f0;
    }

    .method-icon {
        font-size: 40px;
        margin-bottom: 10px;
    }

    .method-name {
        font-weight: bold;
        font-size: 16px;
        margin: 10px 0;
        color: #333;
    }

    .method-desc {
        font-size: 12px;
        color: #999;
    }

    .payment-form {
        background: white;
        border-radius: 10px;
        padding: 30px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .qr-section {
        text-align: center;
        margin-bottom: 30px;
    }

    .qr-code {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 10px;
        margin: 20px 0;
        display: inline-block;
    }

    .qr-code img {
        width: 250px;
        height: 250px;
        border-radius: 5px;
    }

    .qr-instructions {
        background: #fffbf5;
        border: 1px solid #ffd4c8;
        border-radius: 5px;
        padding: 15px;
        margin: 15px 0;
        color: #666;
    }

    .qr-instructions ol {
        margin: 10px 0;
        padding-left: 20px;
    }

    .qr-instructions li {
        margin: 8px 0;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: bold;
        color: #333;
    }

    input, select {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }

    textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
        font-family: Arial, sans-serif;
        resize: vertical;
    }

    input:focus, select:focus, textarea:focus {
        outline: none;
        border-color: #ff7043;
        box-shadow: 0 0 5px rgba(255,112,67,0.3);
    }

    button {
        width: 100%;
        padding: 14px;
        background: #ff7043;
        color: white;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    button:hover {
        background: #e64a19;
    }

    button:disabled {
        background: #ccc;
        cursor: not-allowed;
    }

    a {
        color: #ff7043;
        text-decoration: none;
    }

    a:hover {
        text-decoration: underline;
    }

    .back-link {
        display: block;
        margin-top: 20px;
        text-align: center;
    }

    .hidden {
        display: none;
    }

    @media (max-width: 900px) {
        .methods-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 600px) {
        .methods-grid {
            grid-template-columns: 1fr;
        }

        .qr-code img {
            width: 200px;
            height: 200px;
        }
    }
</style>
</head>

<body>

<header class="page-header">
    <h1 class="page-title">💳 Payment</h1>
    <a href="cart.php" class="btn btn-secondary">← Back to Cart</a>
</header>

<main class="main">
    <div class="total-section">
        <p class="total-label">Amount to Pay</p>
        <p class="total-amount">₱<?= number_format($total, 2) ?></p>
    </div>

    <?php if(!$method): ?>
        <div class="payment-form">
            <h2 style="text-align: center; color: #ff7043; margin-top: 0;">Select Payment Method</h2>
            
            <div class="methods-grid">
                <a href="checkout.php?method=gcash" class="method-card">
                    <div class="method-icon">📱</div>
                    <div class="method-name">GCash</div>
                    <div class="method-desc">QR Code Payment</div>
                </a>

                <a href="checkout.php?method=maya" class="method-card">
                    <div class="method-icon">💳</div>
                    <div class="method-name">Maya</div>
                    <div class="method-desc">QR Code Payment</div>
                </a>

                <a href="checkout.php?method=cod" class="method-card">
                    <div class="method-icon">🏠</div>
                    <div class="method-name">Cash on Delivery</div>
                    <div class="method-desc">Pay upon arrival</div>
                </a>
            </div>
        </div>

    <?php elseif($method === 'gcash'): ?>
        <div class="payment-form">
            <h2 style="text-align: center; color: #ff7043; margin-top: 0;">GCash Payment</h2>
            
            <div class="qr-section">
                <div class="qr-code">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=gcash:09999999999" alt="GCash QR Code">
                </div>
                <p style="color: #666; margin: 10px 0;">Scan to pay via GCash</p>
            </div>

            <div class="qr-instructions">
                <strong>How to pay:</strong>
                <ol>
                    <li>Open your GCash app</li>
                    <li>Tap "QR Code" to scan</li>
                    <li>Point at the QR code above</li>
                    <li>Confirm and enter your PIN</li>
                    <li>Your payment will be confirmed</li>
                </ol>
            </div>

            <form method="POST" action="process_payment.php">
                <input type="hidden" name="method" value="gcash">
                <div class="form-group">
                    <label for="reference">Reference Number</label>
                    <input type="text" id="reference" name="reference" placeholder="Enter GCash reference number" required>
                </div>
                <button name="pay">Confirm Payment</button>
            </form>
        </div>

    <?php elseif($method === 'maya'): ?>
        <div class="payment-form">
            <h2 style="text-align: center; color: #ff7043; margin-top: 0;">Maya Payment</h2>
            
            <div class="qr-section">
                <div class="qr-code">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=maya:2815XXXX" alt="Maya QR Code">
                </div>
                <p style="color: #666; margin: 10px 0;">Scan to pay via Maya</p>
            </div>

            <div class="qr-instructions">
                <strong>How to pay:</strong>
                <ol>
                    <li>Open your Maya app</li>
                    <li>Tap "Scan QR" from home screen</li>
                    <li>Point at the QR code above</li>
                    <li>Confirm the amount and pay</li>
                    <li>Your payment will be confirmed</li>
                </ol>
            </div>

            <form method="POST" action="process_payment.php">
                <input type="hidden" name="method" value="maya">
                <div class="form-group">
                    <label for="reference">Reference Number</label>
                    <input type="text" id="reference" name="reference" placeholder="Enter Maya reference number" required>
                </div>
                <button name="pay">Confirm Payment</button>
            </form>
        </div>

    <?php elseif($method === 'cod'): ?>
        <div class="payment-form">
            <h2 style="text-align: center; color: #ff7043; margin-top: 0;">Cash on Delivery</h2>
            
            <div style="background: #fffbf5; border: 2px solid #ffd4c8; border-radius: 10px; padding: 20px; margin-bottom: 20px; text-align: center;">
                <div style="font-size: 48px; margin-bottom: 10px;">💵</div>
                <p style="margin: 0; color: #666;"><strong>Pay the rider when your order arrives</strong></p>
                <p style="margin: 10px 0 0; color: #999; font-size: 13px;">Have exact change ready if possible</p>
            </div>

            <form method="POST" action="process_payment.php">
                <input type="hidden" name="method" value="cod">
                <div class="form-group">
                    <label for="instructions">Special Instructions (optional)</label>
                    <textarea id="instructions" name="instructions" placeholder="e.g., No onions, extra spice, etc." style="resize: vertical; height: 100px;"></textarea>
                </div>
                <button name="pay">Confirm Order</button>
            </form>
        </div>

    <?php endif; ?>

    <div class="back-link">
        <?php if($method): ?>
            <a href="checkout.php">← Change Payment Method</a>
        <?php else: ?>
            <a href="cart.php">← Back to Cart</a>
        <?php endif; ?>
    </div>
</main>

</body>
</html>