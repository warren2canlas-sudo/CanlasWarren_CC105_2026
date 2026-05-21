<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

if(isset($_POST['delete_food'])){
    $food_id = intval($_POST['food_id']);
    $foodResult = mysqli_query($connection, "SELECT image FROM foods WHERE id=$food_id");
    if($foodRow = mysqli_fetch_assoc($foodResult)){
        $imageName = $foodRow['image'];
        if($imageName && file_exists(__DIR__ . '/uploads/' . $imageName)){
            @unlink(__DIR__ . '/uploads/' . $imageName);
        }
    }
    mysqli_query($connection, "DELETE FROM foods WHERE id=$food_id");
    header("Location: manage_foods.php");
    exit();
}

mysqli_query($connection, "CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    category VARCHAR(50) NOT NULL DEFAULT 'Food'
)");

if(isset($_POST['add_food'])){
    $name = mysqli_real_escape_string($connection, trim($_POST['name']));
    $price = floatval($_POST['price']);
    $category = mysqli_real_escape_string($connection, $_POST['category'] ?? 'Food');
    $imageName = 'placeholder.jpg';

    if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK){
        $uploadDir = __DIR__ . '/uploads/';
        if(!is_dir($uploadDir)){
            mkdir($uploadDir, 0755, true);
        }

        $fileInfo = pathinfo($_FILES['image']['name']);
        $extension = strtolower($fileInfo['extension'] ?? '');
        $allowed = ['jpg','jpeg','png','gif','webp'];

        if(in_array($extension, $allowed, true)){
            $imageName = uniqid('food_', true) . '.' . $extension;
            $destination = $uploadDir . $imageName;
            move_uploaded_file($_FILES['image']['tmp_name'], $destination);
        }
    }

    if($name !== '' && $price > 0){
        mysqli_query($connection, "INSERT INTO foods (name,price,image,category) VALUES ('$name',$price,'$imageName','$category')");
        header("Location: manage_foods.php");
        exit();
    }
}

$foods = mysqli_query($connection, "SELECT * FROM foods ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Foods</title>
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
        .tag { display: inline-block; padding: 6px 10px; border-radius: 8px; background: #333; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">Admin • Manage Foods</div>
    <div>
        <a href="admin.php" class="back-link">← Dashboard</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="container">
    <h1>Manage Foods</h1>
    <p class="note">This page shows current menu items. Add edit / delete controls when ready.</p>
    <?php if(mysqli_num_rows($foods) > 0): ?>
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Image</th>
            <th>Actions</th>
        </tr>
        <?php while($food = mysqli_fetch_assoc($foods)): ?>
        <tr>
            <td><?= htmlspecialchars($food['id']) ?></td>
            <td><?= htmlspecialchars($food['name']) ?></td>
            <td><?= htmlspecialchars($food['category']) ?></td>
            <td>₱<?= number_format((float)$food['price'], 2) ?></td>
            <td><span class="tag"><?= htmlspecialchars($food['image'] ?: 'N/A') ?></span></td>
            <td>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="food_id" value="<?= intval($food['id']) ?>">
                    <button type="submit" name="delete_food" style="background:#d32f2f;color:#fff;border:none;padding:8px 10px;border-radius:6px;cursor:pointer;">Delete</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <p>No food items found.</p>
    <?php endif; ?>

    <div style="margin-top: 30px;">
        <h3>Add New Food</h3>
        <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px; max-width: 400px;">
            <input type="text" name="name" placeholder="Food Name" required style="padding: 8px;">
            <select name="category" required style="padding: 8px;">
                <option value="Food">Food</option>
                <option value="Dessert">Dessert</option>
                <option value="Drinks">Drinks</option>
            </select>
            <input type="number" step="0.01" name="price" placeholder="Price" required style="padding: 8px;">
            <input type="file" name="image" accept="image/*" style="padding: 8px;">
            <button type="submit" name="add_food" style="padding: 10px; background: #4caf50; color: white; border: none; border-radius: 6px; cursor: pointer;">Add Food</button>
        </form>
    </div>
</div>
</body>
</html>