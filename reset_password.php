<?php
require('connection.php');

mysqli_query($connection, "
    CREATE TABLE IF NOT EXISTS forgot_pass (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        old_password VARCHAR(255) NOT NULL,
        new_password VARCHAR(255),
        reset_token VARCHAR(255),
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");

$message = '';
$error = '';

if(!isset($_GET['token'])){
    $error = "Invalid request.";
} else {
    $token = mysqli_real_escape_string($connection, $_GET['token']);
    $query = mysqli_query($connection, "SELECT * FROM users WHERE reset_token='$token'");
    $row = mysqli_fetch_assoc($query);

    if(!$row){
        $error = "Invalid or used reset token.";
    } elseif(strtotime($row['reset_expires']) < time()){
        $error = "Token expired. Please request a new password reset.";
    }
}

if(empty($error) && isset($_POST['reset'])){
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if($new_password !== $confirm_password){
        $message = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $old_password = mysqli_real_escape_string($connection, $row['password']);
        $email = mysqli_real_escape_string($connection, $row['email']);
        $hashed_password_safe = mysqli_real_escape_string($connection, $hashed_password);
        $token_safe = mysqli_real_escape_string($connection, $token);

        mysqli_query($connection, "UPDATE forgot_pass SET new_password='$hashed_password_safe' WHERE reset_token='$token_safe'");
        if(mysqli_affected_rows($connection) === 0){
            mysqli_query($connection, "INSERT INTO forgot_pass (email, old_password, new_password, reset_token) VALUES ('$email', '$old_password', '$hashed_password_safe', '$token_safe')");
        }

        mysqli_query($connection, "UPDATE users SET password='$hashed_password', reset_token=NULL, reset_expires=NULL WHERE reset_token='$token'");

        header('Location: login.php?reset=success');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .container { background: #fff; padding: 30px; width: 350px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center; }
        input { width: 100%; padding: 10px; margin: 10px 0; border-radius: 5px; border: 1px solid #ccc; }
        button { width: 100%; padding: 10px; background: #2f4050; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #1c2b36; }
        .error { color: red; margin-top: 10px; font-size: 14px; }
    </style>
</head>
<body>
<div class="container">
    <h2>Reset Password</h2>
    <?php if($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if($message): ?><div class="error"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if(empty($error)): ?>
    <form method="POST">
        <input type="password" name="password" required placeholder="New Password">
        <input type="password" name="confirm_password" required placeholder="Confirm New Password">
        <button type="submit" name="reset">Reset Password</button>
    </form>
    <?php endif; ?>
    <a href="login.php" style="display:block;margin-top:15px;color:#2f4050;text-decoration:none;">← Back to Login</a>
</div>
</body>
</html>