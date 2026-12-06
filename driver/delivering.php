<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_role('driver');
if (isset($_POST['mark_delivered'])) {
    csrf_check();

    $orderID = (int) $_POST['order_id'];
    db_execute(
        "UPDATE Orders
         SET Status = 'Delivered',
             DeliveredTime = NOW()
         WHERE OrderID = ?
         AND DriverID = ?
         AND Status = 'Delivering'",
        [$orderID, $user['driver_id']]
    );

    redirect('driver/delivering.php');
}

$orders = db_select(
    	"SELECT *
     	FROM DriverDeliveries
     	WHERE DriverID = ?
     	AND Status = 'Delivering'",
    	[$user['driver_id']]
);

$pageTitle = 'Delivering Orders';
require __DIR__ . '/../includes/header.php';

?>

<section class="card">
    	<h1>My Deliveries</h1>

    	<a class="btn" href="index.php">Available Orders</a>
    	<a class="btn" href="delivered.php">Delivered</a>

    	<h2>Currently Delivering</h2>

    	<?php if (empty($orders)): ?>
        	<p>You have no active deliveries.</p>
    	<?php endif; ?>
	<?php foreach ($orders as $order): ?>
    		<div class="card">
        	<h3>Order #<?= h($order['OrderID']) ?></h3>

        	<p>Restaurant: <?= h($order['PickupRestaurant']) ?></p>
        	<p>Pickup: <?= h($order['PickupAddress']) ?></p>
        	<p>Customer: <?= h($order['CustomerName']) ?></p>
        	<p>Delivery: <?= h($order['DropoffAddress']) ?></p>
		<p>Status: <?= h($order['Status']) ?></p>

		<form method="post">
    			<?= csrf_field() ?>

    			<input type="hidden" name="order_id"
           			value="<?= h($order['OrderID']) ?>">

    			<button class="btn" type="submit" name="mark_delivered">
        			Mark Delivered
    			</button>
		</form>
    	</div>
	<?php endforeach; ?>

</section>


<?php require __DIR__ . '/../includes/footer.php'; ?>
