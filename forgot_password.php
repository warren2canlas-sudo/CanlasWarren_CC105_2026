<?php
require('connection.php');

mysqli_query($connection, "
    CREATE TABLE IF NOT EXISTS forgot_password_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        status VARCHAR(50) NOT NULL,
        details TEXT,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");

mysqli_query($connection, "
    CREATE TABLE IF NOT EXISTS forgot_pass (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        old_password VARCHAR(255) NOT NULL,
        new_password VARCHAR(255),
        reset_token VARCHAR(255),
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");

if(isset($_POST['submit'])){
    $email = mysqli_real_escape_string($connection, $_POST['email']);
    $email_clean = strtolower(trim($email));
    $ip_address = mysqli_real_escape_string($connection, $_SERVER['REMOTE_ADDR'] ?? '');

    $query = mysqli_query($connection, "SELECT * FROM users WHERE LOWER(email)='$email_clean'");
    $user = mysqli_fetch_assoc($query);

    if(mysqli_num_rows($query) > 0){

        $token = bin2hex(random_bytes(32));
        $expire = date("Y-m-d H:i:s", strtotime('+1 hour'));

        mysqli_query($connection, "
            UPDATE users
            SET reset_token='$token', reset_expires='$expire'
            WHERE LOWER(email)='$email_clean'
        ");

        $old_password = mysqli_real_escape_string($connection, $user['password']);
        $token_safe = mysqli_real_escape_string($connection, $token);
        mysqli_query($connection, "INSERT INTO forgot_pass (email, old_password, new_password, reset_token) VALUES ('$email_clean', '$old_password', '', '$token_safe')");

        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $reset_link = $protocol . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/reset_password.php?token=' . $token;

        $subject = 'Password Reset';
        $body = "Click to reset password: <a href='$reset_link'>Reset Password</a>";
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: Password Reset <no-reply@food.local>\r\n";

        if(mail($email, $subject, $body, $headers)){
            $success = "Naipadala na ang reset link sa iyong email!";
            $status = 'sent';
            $details = 'Reset link sent successfully.';
        } else {
            $success = "Reset link generated. Kung hindi umubra ang email, buksan ang link na ito: <a href='$reset_link'>$reset_link</a>";
            $status = 'mail_failed';
            $details = 'Email send failed; reset link generated.';
        }

        $status_safe = mysqli_real_escape_string($connection, $status);
        $details_safe = mysqli_real_escape_string($connection, $details);
        mysqli_query($connection, "INSERT INTO forgot_password_logs (email, ip_address, status, details) VALUES ('$email_clean', '$ip_address', '$status_safe', '$details_safe')");

    } else {
        $error = "Email not found.";
        $status_safe = 'not_found';
        $details_safe = 'User email not found in database.';
        mysqli_query($connection, "INSERT INTO forgot_password_logs (email, ip_address, status, details) VALUES ('$email_clean', '$ip_address', '$status_safe', '$details_safe')");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

/* Card */
.container {
    background: #fff;
    padding: 30px;
    width: 350px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    text-align: center;
}

/* Title */
.container h2 {
    margin-bottom: 10px;
}

/* Description */
.container p {
    font-size: 14px;
    color: #555;
}

/* Input */
input[type="email"] {
    width: 100%;
    padding: 10px;
    margin-top: 15px;
    border-radius: 5px;
    border: 1px solid #ccc;
}

/* Button */
button {
    width: 100%;
    padding: 10px;
    margin-top: 15px;
    background: #2f4050;
    color: #fff;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #1c2b36;
}

/* Messages */
.success {
    color: green;
    margin-top: 10px;
    font-size: 14px;
}

.error {
    color: red;
    margin-top: 10px;
    font-size: 14px;
}

/* Back link */
.back {
    display: block;
    margin-top: 15px;
    font-size: 13px;
}
</style>

</head>
<body>

<div class="container">
    <h2>🔒 Forgot Password</h2>
    <p>I-enter ang iyong email at magpapadala kami ng reset link.</p>

    <?php if(isset($success)) echo "<div class='success'>✔ $success</div>"; ?>
    <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>

    <form method="POST">
        <input type="email" name="email" required placeholder="Ilagay ang iyong Email">
        <button type="submit" name="submit">Magpadala ng Reset Link</button>
    </form>

    <a href="login.php" class="back">← Bumalik sa Login</a>
</div>

</body>
</html>