<?php
session_start();
include('connection.php');

$error = '';
$success = '';

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php?error=admin_only");
    exit();
}

$admin_code = "ADMIN123"; // Change this to your secret admin code

if(isset($_GET['success']) && $_GET['success'] === '1'){
    $success = "Admin account created successfully.";
}

if(isset($_POST['register_admin'])){
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $code = trim($_POST['admin_code'] ?? '');

    if($name === '' || $email === '' || $password === '' || $code === ''){
        $error = "All fields are required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Please enter a valid email address.";
    } elseif($code !== $admin_code){
        $error = "Invalid admin code!";
    } else {
        $name = mysqli_real_escape_string($connection, $name);
        $email = mysqli_real_escape_string($connection, $email);

        $query = mysqli_query($connection, "SELECT * FROM users WHERE email='$email'");
        if(!$query){
            $error = "Database error. Please try again later.";
        } elseif(mysqli_num_rows($query) > 0){
            $error = "Email already exists!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insertQuery = mysqli_query($connection, "INSERT INTO users (name,email,password,role) 
            VALUES ('$name','$email','$hashed_password','admin')");

            if($insertQuery){
                header("Location: admin_register.php?success=1");
                exit();
            } else {
                $error = "Unable to create admin account. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Registration</title>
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
        
        .success {
            color: green;
            text-align: center;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>�‍💼 Admin Registration</h2>
    
    <?php if($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    
    <?php if($success): ?>
        <p class="success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>
    
    <form method="POST">
        <input type="text" name="name" required placeholder="Full Name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"><br>
        <input type="email" name="email" required placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"><br>
        <input type="password" name="password" required placeholder="Password"><br>
        <input type="password" name="admin_code" required placeholder="Admin Code"><br>
        <button name="register_admin">Create Admin Account</button>
    </form>
    
    <div class="links">
        <a href="login.php">🔐 Already have an account? Login</a>
        <a href="index.php">📝 Register as Customer</a>
        <a href="rider_register.php">🏍️ Register as Rider</a>
    </div>
</div>

</body>
</html>
