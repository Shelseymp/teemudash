<?php
/**
 * customer/payments.php
 * Displays payment history for the logged-in customer.
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'My Payments';

$customerId = (int) $user['customer_id'];

// Retrieve payments associated with this customer's orders.
$payments = db_select(
    "select
        p.PaymentID,
        p.PaymentMethod,
        p.PaymentStatus,
        o.OrderID,
        o.TimePlaced,
        os.RestaurantName,
        os.OrderTotal
     from Payment p
     join Orders o
        on p.PaymentID = o.PaymentID
     left join OrderSummary os
        on o.OrderID = os.OrderID
     where o.CustomerID = ?
     order by o.TimePlaced desc",
    [$customerId]
);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<section class = "card">
	
	<h1>My payments</h1> 

	<?php if (empty($payments)): ?>

		<p>You do not have any payment records yet.</p>

		<a href = "restaurants.php" class = "btn">

		Browse Restaurants
		
		</a>

	<?php else: ?>

		<p>Here is a history of your payments.</p>

		<?php foreach ($payments as $payment): ?>

		    <div class = "card">


			<h2> 
			    Payment #<?= (int) $payment['PaymentID'] ?>
			</h2>

			<p>
			    <strong>Order Number:</strong>
			    #<?= (int) $payment['OrderID'] ?>
			</p>

			<p>
			    <strong>Restaurant</strong>
			    #<?= h($payment['RestaurantName']) ?? 'Unavailable' ?>
			</p>

			<p>
			    <strong>Payment Date:</strong>
			    <?= h($payment['TimePlaced']) ?>
			</p>

			<p>
			    <strong>Payment Method:</strong>
			    <?= h($payment['PaymentMethod'] ?? 'Not Available') ?>
			</p>  

			<p>
			    <strong>Payment Status:</strong>
			    <?= h($payment['PaymentStatus'] ?? 'Unknown') ?>
			</p>

			<p>
			    <strong>Order Amount:</strong>
			    $<?= number_format(
			    (float) $payment['OrderTotal'], 2)
			    ?>
			</p>
		
		    </div>

		<?php endforeach; ?>

	<?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
