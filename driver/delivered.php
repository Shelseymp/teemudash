
<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_role('driver');

// Get completed deliveries for this driver
$orders = db_select(
    "SELECT o.OrderID, o.Status, o.DeliveredTime,
            r.Name AS RestaurantName,
            r.Address AS PickupAddress,
            c.Address AS DeliveryAddress
     FROM Orders o
     JOIN Restaurant r ON o.RestaurantID = r.RestaurantID
     JOIN Customer c ON o.CustomerID = c.CustomerID
     WHERE o.DriverID = ?
     AND o.Status = 'Delivered'",
    [$user['driver_id']]
);

$pageTitle = 'Delivered Orders';
require __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h1>Completed Deliveries</h1>

    <a class="btn" href="index.php">Available Orders</a>
    <a class="btn" href="delivering.php">Delivering</a>

    <h2>Delivered Orders</h2>

    <?php if (empty($orders)): ?>
        <p>You have no completed deliveries.</p>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
        <div class="card">
            <h3>Order #<?= h($order['OrderID']) ?></h3>

            <p>Restaurant: <?= h($order['RestaurantName']) ?></p>
            <p>Pickup: <?= h($order['PickupAddress']) ?></p>
            <p>Delivery: <?= h($order['DeliveryAddress']) ?></p>
            <p>Status: <?= h($order['Status']) ?></p>
            <p>Delivered: <?= h($order['DeliveredTime']) ?></p>
        </div>
    <?php endforeach; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

