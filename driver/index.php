<?php
/** driver/index.php — driver home page (placeholder) */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('driver');
if (isset($_POST['accept_delivery'])) {
    csrf_check();

    $orderID = (int) $_POST['order_id'];

    db_execute(
        "UPDATE Orders
         SET Status = 'Delivering',
             DriverID = ?
         WHERE OrderID = ?
         AND Status = 'Preparing'
         AND DriverID IS NULL",
        [$user['driver_id'], $orderID]
    );

    redirect('driver/index.php');
}

$orders = db_select(
    "SELECT o.OrderID, o.Status,
            r.Name AS RestaurantName,
            r.Address AS PickupAddress,
            c.Address AS DeliveryAddress
     FROM Orders o
     JOIN Restaurant r ON o.RestaurantID = r.RestaurantID
     JOIN Customer c ON o.CustomerID = c.CustomerID
     WHERE o.Status = 'Preparing'
     AND o.DriverID IS NULL"
);

$pageTitle = 'Home';
require __DIR__ . '/../includes/header.php';

?>
<section class="card">
    <h1>Welcome, <?= h($user['name']) ?></h1>
    
    <a class="btn" href="delivering.php">Delivering</a>
    <a class="btn" href="delivered.php">Delivered</a>


    <h2>Available Orders</h2>
    <?php if (empty($orders)): ?>
    <p>No available orders right now.</p>
    <?php endif; ?>

    <?php foreach ($orders as $order): ?>
    <div class="card">
        <h3>Order #<?= h($order['OrderID']) ?></h3>

        <p>Restaurant: <?= h($order['RestaurantName']) ?></p>
        <p>Pickup: <?= h($order['PickupAddress']) ?></p>
        <p>Delivery: <?= h($order['DeliveryAddress']) ?></p>
	<p>Status: <?= h($order['Status']) ?></p>
	<form method="post">
   	 <?= csrf_field() ?>

    	<input type="hidden" name="order_id"
           	value="<?= h($order['OrderID']) ?>">

    	<button class="btn" type="submit" name="accept_delivery">
        	Accept Delivery
   	 </button>
	</form>
    </div>
    <?php endforeach; ?>
	

    <pre><?= h(print_r($user, true)) ?></pre>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
