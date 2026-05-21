<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

$users = mysqli_query($connection, "SELECT id, name, email, role FROM users ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #121212; color: #f1f1f1; }
        .topbar { background: #c62828; padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 20px; font-weight: bold; }
        .logout, .back-link { background: #f44336; color: white; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-weight: bold; }
        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        h1 { color: #ffe0b2; }
        table { width: 100%; border-collapse: collapse; color: #eee; margin-top: 20px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #333; text-align: left; }
        th { background: #2b2b2b; color: #ffab91; }
        tr:hover { background: rgba(255,255,255,0.04); }
        .note { color: #ffcc80; margin-top: 10px; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">Admin • Manage Users</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <h1>Manage Users</h1>
    <p class="note">This page lists all registered users. Add editing or approval controls next.</p>
    <?php if(mysqli_num_rows($users) > 0): ?>
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
        </tr>
        <?php while($user = mysqli_fetch_assoc($users)): ?>
        <tr>
            <td><?= htmlspecialchars($user['id']) ?></td>
            <td><?= htmlspecialchars($user['name']) ?></td>
            <td><?= htmlspecialchars($user['email']) ?></td>
            <td><?= htmlspecialchars(ucfirst($user['role'])) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <p>No users found.</p>
    <?php endif; ?>
</div>
</body>
</html>