
<?php
/**
 * customer/orders.php
 * Displays the logged-in customer's order history.
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'My Orders';

$customerId = (int) $user['customer_id'];

// Retrieve only this customer's orders.
$orders = db_select(
    "select
        os.OrderID,
        os.RestaurantName,
        o.Status,
        os.TimePlaced,
        os.ExpectedDelivery,
        os.DeliveredTime,
        os.PaymentMethod,
        os.PaymentStatus,
        os.OrderTotal
     from Orders o
     join OrderSummary os
        on o.OrderID = os.OrderID
     where o.CustomerID = ?
     order by os.TimePlaced desc",
    [$customerId]
);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<section class="card">

    <h1>My Orders</h1>

    <?php if (empty($orders)): ?>

        <p>You have not placed any orders yet.</p>

        <a href="restaurants.php" class="btn">
            Browse Restaurants
        </a>

    <?php else: ?>

        <p>Here is a history of your orders.</p>

        <?php foreach ($orders as $order): ?>
		
	<?php
		$orderItems = db_select(
    		"select
        	oi.ItemNumber,
        	oi.Quantity,
        	oi.ItemPrice,
        	mi.ItemName as ItemName
     		from OrderedItem oi
     		left join MenuItem mi
        	on oi.MenuItemID = mi.MenuItemID
     		where oi.OrderID = ?
     		order by oi.ItemNumber",
    		[(int) $order['OrderID']]
		);
	?>

            <div class="card">

                <h2>
                    Order #<?= (int) $order['OrderID'] ?>
                </h2>

                <p>
                    <strong>Restaurant:</strong>
                    <?= h($order['RestaurantName']) ?>
                </p>

                <p>
                    <strong>Order Date:</strong>
                    <?= h($order['TimePlaced']) ?>
                </p>

		<?php
			$status = strtolower(trim($order['Status'] ?? 'unknown')); 
			$statusLabels = [
			'preparing' => 'Preparing',
			'on the way' => 'On the Way',
			'delivered' => 'Delivered'
		];

		$statusLabel = $statusLabels[$status] ?? 'Unknown';

		?>

		<p>
			
			<strong>Order Status:</strong>
			<span class = "order-status">
			  	<?= h($statusLabel) ?>
			</span>
		</p>

                <p>
                    <strong>Payment Method:</strong>
                    <?= h($order['PaymentMethod'] ?? 'Not available') ?>
                </p>

                <p>
                    <strong>Payment Status:</strong>
                    <?= h($order['PaymentStatus'] ?? 'Unknown') ?>
		</p>
		
		<h3>Items Ordered</h3>

			<?php if (empty($orderItems)): ?>

    				<p>No item details are available for this order.</p>

			<?php else: ?>

    				<?php foreach ($orderItems as $item): ?>

       				 <div>
      				      <strong>
       				         <?= h($item['ItemName'] ?? 'Unavailable item') ?>
          				  </strong>

          			  <p>
           			     Quantity: <?= (int) $item['Quantity'] ?>
         			   </p>

        		    <p>
           		     Price per item:
        		        $<?= number_format((float) $item['ItemPrice'], 2) ?>
            			</p>

           	 <p>
                Item total:
                $<?= number_format(
                    (float) $item['ItemPrice'] * (int) $item['Quantity'],
                    2
                ) ?>
            </p>
        </div>

    <?php endforeach; ?>

<?php endif; ?>

                <p>
                    <strong>Order Total:</strong>
                    $<?= number_format(
                        (float) $order['OrderTotal'],
                        2
                    ) ?>
                </p>

                <?php if (!empty($order['ExpectedDelivery'])): ?>
                    <p>
                        <strong>Expected Delivery:</strong>
                        <?= h($order['ExpectedDelivery']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($order['DeliveredTime'])): ?>
                    <p>
                        <strong>Delivered:</strong>
                        <?= h($order['DeliveredTime']) ?>
                    </p>
                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

