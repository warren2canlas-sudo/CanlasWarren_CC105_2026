<?php
session_start();
include('connection.php');

if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = mysqli_query($connection, "SELECT * FROM users WHERE email='$email'");
    $user = mysqli_fetch_assoc($query);

    if($user && (password_verify($password, $user['password']) || $password == $user['password'])){
        $_SESSION['user'] = $user;

        if($user['role'] == 'admin'){
            header("Location: admin.php");
        } elseif($user['role'] == 'rider'){
            header("Location: rider.php");
        } else {
            header("Location: customer.php");
        }
    } else {
        echo "Invalid login!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body {
            font-family: Arial;
            background: #fff8e1;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            width: 350px;
        }
        
        h2 {
            color: #ff7043;
            text-align: center;
            margin-top: 0;
        }
        
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }
        
        button {
            width: 100%;
            padding: 10px;
            background: #ff7043;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }
        
        button:hover {
            background: #e64a19;
        }
        
        .links {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }
        
        a {
            color: #ff7043;
            text-decoration: none;
            display: block;
            margin: 8px 0;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        .error {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>🍛 Login</h2>
    
    <?php if(isset($_GET['error']) && $_GET['error'] === 'admin_only'): ?>
        <p class="error">Access denied. Only logged-in admins can create new admin accounts.</p>
    <?php elseif(isset($_POST['login']) && !isset($_SESSION['user'])): ?>
        <p class="error">Invalid login!</p>
    <?php endif; ?>
    
    <form method="POST">
        <input type="email" name="email" required placeholder="Email"><br>
        <input type="password" name="password" required placeholder="Password"><br>
        <button name="login">Login</button>
    </form>
    
    <div class="links">
        <a href="forgot_password.php">🔐 Forgot Password?</a>
        <a href="index.php">📝 Register as Customer</a>
        <a href="rider_register.php">🏍️ Register as Rider</a>
        
    </div>
</div>

</body>
</html>