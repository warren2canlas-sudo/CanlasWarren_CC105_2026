<?php
session_start();
include('connection.php');

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$search = '';
if(isset($_GET['search']) && trim($_GET['search']) !== ''){
    $search = mysqli_real_escape_string($connection, trim($_GET['search']));
    $result = mysqli_query($connection, "SELECT * FROM foods WHERE name LIKE '%$search%'");
} else {
    $result = mysqli_query($connection, "SELECT * FROM foods");
}

$menuItems = [];

while($food = mysqli_fetch_assoc($result)){
    $menuItems[] = [
        'id' => $food['id'],
        'name' => $food['name'],
        'price' => $food['price'],
        'image' => $food['image'],
        'category' => $food['category'] ?? 'Food',
        'description' => 'Delicious item ready to enjoy.',
    ];
}

$categories = [
    'Food' => [],
    'Drinks' => [],
    'Dessert' => [],
];

foreach($menuItems as $item){
    $categories[$item['category']][] = $item;
}

$totalItems = count($menuItems);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Carinderia Menu</title>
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

        .page-subtitle {
            margin: 5px 0 0;
            color: rgba(255,255,255,0.9);
            font-size: 14px;
        }

        .top-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .hero {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .hero h2 {
            margin: 0 0 10px;
            color: #ff7043;
            font-size: 28px;
        }

        .hero p {
            margin: 0 0 20px;
            color: #666;
            line-height: 1.6;
        }

        .search-box {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-box input {
            flex: 1;
            min-width: 200px;
            padding: 12px 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        .search-box button {
            min-width: 120px;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .category-column {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .category-title {
            margin: 0 0 10px;
            padding: 15px;
            border-radius: 5px;
            background: #ff7043;
            color: white;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }

        .category-description {
            margin: 0 0 20px;
            color: #666;
            text-align: center;
            font-size: 14px;
            line-height: 1.5;
        }

        .empty-state {
            padding: 25px;
            margin: 15px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f9f9f9;
            color: #999;
            text-align: center;
        }

        .empty-state p {
            margin: 0;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .food-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            overflow: hidden;
            display: grid;
            grid-template-rows: auto 1fr auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .food-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }

        .food-card img {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            display: block;
        }

        .food-card-content {
            padding: 15px;
        }

        .food-card h3 {
            margin: 0 0 8px;
            font-size: 18px;
            color: #ff7043;
        }

        .food-card p {
            margin: 0 0 12px;
            color: #666;
            font-size: 13px;
            line-height: 1.5;
        }

        .price {
            font-size: 20px;
            font-weight: bold;
            color: #ff7043;
            margin-bottom: 0;
        }

        .food-card form {
            display: grid;
            gap: 10px;
            padding: 15px;
            background: #f9f9f9;
        }

        .food-card input[type="number"] {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        .footer {
            margin-top: 40px;
            text-align: center;
        }

        @media (max-width: 600px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .top-buttons {
                width: 100%;
            }

            .search-box {
                width: 100%;
            }

            .search-box input,
            .search-box button {
                width: 100%;
            }

            .category-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<header class="page-header">
    <div>
        <h1 class="page-title">🍛 Carinderia Hub</h1>
        <p class="page-subtitle">Hello <?= htmlspecialchars($_SESSION['user']['name']) ?> — order the best meals in one click.</p>
    </div>
    <div class="top-buttons">
        <a href="cart.php" class="btn btn-secondary">🛒 Cart (<?= count($_SESSION['cart'] ?? []) ?>)</a>
        <a href="my_orders.php" class="btn btn-secondary">📦 My Orders</a>
        <a href="logout.php" class="btn btn-primary">🚪 Logout</a>
    </div>
</header>

<main class="main">
    <section class="hero">
        <h2>Discover tasty Filipino meals</h2>
        <p>Browse the menu, choose your favorites, and order instantly. Everything is served fresh and ready for pickup.</p>
        <form class="search-box" method="GET" action="customer.php">
            <input type="text" name="search" placeholder="Search meals..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </section>

    <?php if($totalItems === 0): ?>
        <div class="empty-state">
            <p>No meals found<?= $search ? ' for "' . htmlspecialchars($search) . '"' : '' ?>.</p>
            <?php if($search): ?>
                <p>Try a different search term or browse the menu below.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="category-grid">
            <?php foreach(['Food', 'Drinks', 'Dessert'] as $categoryName): ?>
                <div class="category-column">
                    <div class="category-title"><?= $categoryName ?></div>
                    <p class="category-description">
                        <?php if($categoryName == 'Food'): ?>
                            Hearty meals and rice dishes made to satisfy your cravings.
                        <?php elseif($categoryName == 'Drinks'): ?>
                            Refreshing beverages and cool drinks for every order.
                        <?php else: ?>
                            Sweet treats to finish your meal in style.
                        <?php endif; ?>
                    </p>

                    <?php if(empty($categories[$categoryName])): ?>
                        <div class="empty-state">No items in this category.</div>
                    <?php else: ?>
                        <div class="grid">
                            <?php foreach($categories[$categoryName] as $food): ?>
                                <?php
                                    $image = "uploads/" . $food['image'];
                                    if(empty($food['image']) || !file_exists($image)){
                                        $image = "https://via.placeholder.com/400x225?text=" . urlencode($food['name']);
                                    }
                                ?>
                                <article class="food-card">
                                    <img src="<?= $image ?>" alt="<?= htmlspecialchars($food['name']) ?>">
                                    <div class="food-card-content">
                                        <h3><?= htmlspecialchars($food['name']) ?></h3>
                                        <p><?= htmlspecialchars($food['description']) ?></p>
                                        <div class="price">₱<?= number_format($food['price'], 2) ?></div>
                                    </div>
                                    <form method="POST" action="add_to_cart.php">
                                        <input type="hidden" name="food_id" value="<?= $food['id'] ?>">
                                        <input type="number" name="qty" value="1" min="1">
                                        <button name="add" class="btn btn-primary">Add to Cart</button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="footer">
        <a href="cart.php" class="btn btn-primary">View Cart</a>
    </div>
</main>

</body>
</html>