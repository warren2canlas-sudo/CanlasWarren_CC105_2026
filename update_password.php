<?php
session_start();
require('connection.php');

if(!isset($_SESSION['user']['email'])){
    header('Location: login.php');
    exit;
}

if(isset($_POST['change'])){
    $email = mysqli_real_escape_string($connection, $_SESSION['user']['email']);
    $old = $_POST['old_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $result = mysqli_query($connection, "SELECT * FROM users WHERE email='$email'");
    $row = mysqli_fetch_assoc($result);

    if(!$row){
        echo "<script> alert('User not found'); window.location='update_password.php';</script>";
        exit();
    }

    if(!password_verify($old, $row['password'])){
        echo "<script> alert('Old password is incorrect'); window.location='update_password.php';</script>";
        exit();
    }

    if($new !== $confirm){
        echo "<script> alert('New password does not match'); window.location='update_password.php';</script>";
        exit();
    }

    $hashed_password = password_hash($new, PASSWORD_DEFAULT);
    mysqli_query($connection, "UPDATE users SET password='$hashed_password' WHERE email='$email'");

    echo "<script> alert('Password changed successfully'); window.location='customer.php';</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Change Password</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #fff8e1;
            color: #333;
        }

        .container {
            max-width: 400px;
            margin: 50px auto;
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .container h1 {
            color: #ff7043;
            text-align: center;
            margin: 0 0 30px;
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

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #ff7043;
            box-shadow: 0 0 5px rgba(255,112,67,0.3);
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: #ff7043;
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .btn:hover {
            background: #e64a19;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #ff7043;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Change Password</h1>
        <form method="POST">
            <div class="form-group">
                <label for="old_password">Old Password</label>
                <input type="password" id="old_password" name="old_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" name="change" class="btn">Change Password</button>
        </form>
        <a href="customer.php" class="back-link">← Back to Menu</a>
    </div>
</body>
</html>