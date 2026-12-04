
<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('employee');

$restaurants = db_select(
    "select Name, Address, OperatingHours
     from Restaurant
     where RestaurantID = ?",
    [$user['restaurant_id']]
);

$restaurant = $restaurants[0] ?? [];

$pageTitle = 'Home';
require __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h1>Welcome, <?= h($user['name']) ?></h1>

    <h2>Restaurant Information</h2>

    <p>Restaurant: <?= h($restaurant['Name'] ?? '') ?></p>
    <p>Address: <?= h($restaurant['Address'] ?? '') ?></p>
    <p>Operating Hours: <?= h($restaurant['OperatingHours'] ?? '') ?></p>

    <h2>Employee Management</h2>

    <p>Manage your restaurant's menu, surplus listings, and customer orders.</p>

    <a class="btn" href="<?= BASE_URL ?>employee/menu.php">
        Menu Management
    </a>

    <a class="btn" href="<?= BASE_URL ?>employee/surplus.php">
        Surplus Management
    </a>

    <a class="btn" href="<?= BASE_URL ?>employee/orders.php">
        Order Management
    </a>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

