
<?php
/**
 * customer/checkout.php
 * Processes customer orders and updates surplus inventory.
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'Checkout';

$cart = $_SESSION['cart'] ?? [
    'restaurant_id' => null,
    'restaurant_name' => '',
    'items' => []
];

$cartItems = $cart['items'] ?? [];

$checkoutMessage = '';
$orderId = null;

// Only allow checkout when the cart contains items.

$success = isset($_GET['success']) && $_GET['success'] === '1';
$completedOrderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if (empty($cartItems) && !$success) {
    redirect('customer/cart.php');
}

// Calculate the displayed subtotal.
$subtotal = 0;

foreach ($cartItems as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
}

// Handle order submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $paymentMethod = $_POST['payment_method'] ?? '';

    // Only accept the demonstration payment methods.
    $allowedMethods = ['Card (Demo)'];

    if (!in_array($paymentMethod, $allowedMethods, true)) {
        $checkoutMessage = 'Please select a valid payment method.';
    } else {
        $conn = db();

        try {
            // Start the database transaction.
            $conn->begin_transaction();

            $customerId = (int) $user['customer_id'];
            $restaurantId = (int) $cart['restaurant_id'];

            // Verify the customer and restaurant are valid.
            if ($customerId < 1 || $restaurantId < 1) {
                throw new RuntimeException('Invalid customer or restaurant.');
            }

            // Create a demonstration payment record.
            db_execute(
                "insert into Payment
                    (PaymentMethod, PaymentStatus, CustomerID)
                 values (?, ?, ?)",
                [$paymentMethod, 'Pending', $customerId]
            );

            $paymentId = $conn->insert_id;

            // Create the order.
            db_execute(
                "insert into Orders
                    (TimePlaced, Status, CustomerID, RestaurantID, PaymentID)
                 values (NOW(), ?, ?, ?, ?)",
                ['Placed', $customerId, $restaurantId, $paymentId]
            );

            $newOrderId = $conn->insert_id;

            $itemNumber = 1;

            // Process each cart item.
            foreach ($cartItems as $item) {

                $quantity = (int) $item['quantity'];
                $menuItemId = (int) $item['menu_item_id'];

                if ($quantity < 1 || $menuItemId < 1) {
                    throw new RuntimeException('Invalid cart item.');
                }

                if ($item['type'] === 'surplus') {

                    $listingId = (int) $item['surplus_listing_id'];

                    // Lock the surplus listing while checking inventory.
                    $results = db_select(
                        "select
                            sl.AvailableQuantity,
                            sl.DiscountedPrice,
                            sl.MenuItemID
                         from SurplusListing sl
                         join MenuItem mi
                            on sl.MenuItemID = mi.MenuItemID
                         where sl.SurplusListingID = ?
                           and mi.MenuItemID = ?
                           and mi.RestaurantID = ?
                         for update",
                        [$listingId, $menuItemId, $restaurantId]
                    );

                    if (
                        empty($results) ||
                        $quantity > (int) $results[0]['AvailableQuantity']
                    ) {
                        throw new RuntimeException(
                            'A surplus item is no longer available in the requested quantity.'
                        );
                    }

                    $itemPrice = (float) $results[0]['DiscountedPrice'];

                    // Decrease available surplus inventory.
                    db_execute(
                        "update SurplusListing
                         set AvailableQuantity = AvailableQuantity - ?
                         where SurplusListingID = ?",
                        [$quantity, $listingId]
                    );

                } elseif ($item['type'] === 'regular') {

                    // Retrieve the current regular menu price.
                    $results = db_select(
                        "select Price
                         from MenuItem
                         where MenuItemID = ?
                           and RestaurantID = ?
                         for update",
                        [$menuItemId, $restaurantId]
                    );

                    if (empty($results)) {
                        throw new RuntimeException(
                            'A regular menu item is no longer available.'
                        );
                    }

                    $itemPrice = (float) $results[0]['Price'];

                } else {
                    throw new RuntimeException('Invalid item type.');
                }

                // Record the purchased item.
                db_execute(
                    "insert into OrderedItem
                        (OrderID, ItemNumber, Quantity, ItemPrice, MenuItemID)
                     values (?, ?, ?, ?, ?)",
                    [
                        $newOrderId,
                        $itemNumber,
                        $quantity,
                        $itemPrice,
                        $menuItemId
                    ]
                );

                $itemNumber++;
            }

            // Commit all database changes.
            $conn->commit();

            // Clear the cart only after a successful order.
            unset($_SESSION['cart']);

            redirect('customer/checkout.php?success=1&order_id=' . $newOrderId);

        } catch (Throwable $e) {

            // Undo all changes if anything failed.
            $conn->rollback();

            if ($e instanceof mysqli_sql_exception) {
                $checkoutMessage = db_friendly_error($e);
            } else {
                $checkoutMessage = $e->getMessage();
            }
        }
    }
}


require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<section class="card">

    <?php if ($success): ?>

        <h1>Order Placed Successfully!</h1>

        <p>
            Your order number is:
            <strong>#<?= $completedOrderId ?></strong>
        </p>

        <p>Your order was sent to the restaurant.</p>

        <a href="orders.php" class="btn">
            View My Orders
        </a>

        <a href="restaurants.php" class="btn">
            Continue Shopping
        </a>

    <?php else: ?>

        <h1>Checkout</h1>

        <?php if (!empty($checkoutMessage)): ?>
            <p><?= h($checkoutMessage) ?></p>
        <?php endif; ?>

        <h2>Order Details</h2>

        <p>
            Restaurant:
            <strong><?= h($cart['restaurant_name']) ?></strong>
        </p>

        <?php foreach ($cartItems as $item): ?>

            <div class="card">

                <h3><?= h($item['name']) ?></h3>

                <p>
                    Quantity: <?= (int) $item['quantity'] ?>
                </p>

                <p>
                    Price:
                    $<?= number_format((float) $item['price'], 2) ?>
                </p>

                <p>
                    Item Total:
                    $<?= number_format(
                        (float) $item['price'] * (int) $item['quantity'],
                        2
                    ) ?>
                </p>

            </div>

        <?php endforeach; ?>

        <h2>Order Subtotal</h2>

        <p>
            <strong>$<?= number_format($subtotal, 2) ?></strong>
        </p>

        <form method="post" action="checkout.php">

            <?= csrf_field() ?>

            <label for="payment_method">Payment Method:</label>

            <select name="payment_method" id="payment_method" required>

                <option value="Card (Demo)">Card (Demo)</option>

            </select>

            <p class="muted">
                Demonstration payment only. No real payment will be processed.
            </p>

            <button type="submit" class="btn">
                Place Order
            </button>

        </form>

        <a href="cart.php" class="btn">
            Return to Cart
        </a>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

