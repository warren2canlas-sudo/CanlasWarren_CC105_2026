<?php
include('connection.php');

$rider_code = "RIDER123"; // Change this to your secret rider code

if(isset($_POST['register_rider'])){
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $code = $_POST['rider_code'];

    if($code != $rider_code){
        $error = "Invalid rider code!";
    } else {
        $query = mysqli_query($connection, "SELECT * FROM users WHERE email='$email'");
        if(mysqli_num_rows($query) > 0){
            $error = "Email already exists!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($connection, "INSERT INTO users (name,email,password,role) 
            VALUES ('$name','$email','$hashed_password','rider')");
            
            header("Location: login.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Rider Registration</title>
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
    <h2>🏍️ Rider Registration</h2>
    
    <?php if(isset($error)): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    
    <form method="POST">
        <input type="text" name="name" required placeholder="Full Name"><br>
        <input type="email" name="email" required placeholder="Email"><br>
        <input type="password" name="password" required placeholder="Password"><br>
        <input type="password" name="rider_code" required placeholder="Rider Code"><br>
        <button name="register_rider">Register as Rider</button>
    </form>
    
    <div class="links">
        <a href="login.php">🔐 Already have an account? Login</a>
        <a href="index.php">📝 Register as Customer</a>
    </div>
</div>

</body>
</html>
