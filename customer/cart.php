
<?php
/**
 * customer/cart.php
 * Displays and manages the customer's shopping cart.
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'My Cart';

// Retrieve the cart from the session.
$cart = $_SESSION['cart'] ?? [
    'restaurant_id' => null,
    'restaurant_name' => '',
    'items' => []
];

$cartMessage = '';

// Handle cart updates and removals.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';
    $cartKey = $_POST['cart_key'] ?? '';

    if (!isset($cart['items'][$cartKey])) {
        $cartMessage = 'The selected cart item could not be found.';
    } elseif ($action === 'remove') {

        unset($cart['items'][$cartKey]);

        $cartMessage = 'Item removed from your cart.';

    } elseif ($action === 'update') {

        $quantity = filter_input(
            INPUT_POST,
            'quantity',
            FILTER_VALIDATE_INT
        );

        if ($quantity === false || $quantity === null || $quantity < 1) {
            $cartMessage = 'Please enter a valid quantity.';
        } else {

            $item = $cart['items'][$cartKey];

            // Check available inventory for surplus items.
            if ($item['type'] === 'surplus') {

                $results = db_select(
                    "select AvailableQuantity
                     from SurplusListing
                     where SurplusListingID = ?",
                    [$item['surplus_listing_id']]
                );

                if (
                    empty($results) ||
                    $quantity > (int) $results[0]['AvailableQuantity']
                ) {
                    $cartMessage = 'Not enough surplus items are available for that quantity.';
                }
            }

            if ($cartMessage === '') {
                $cart['items'][$cartKey]['quantity'] = $quantity;
                $cartMessage = 'Cart quantity updated.';
            }
        }

    } else {
        $cartMessage = 'Invalid cart action.';
    }

    // Reset the cart if the last item was removed.
    if (empty($cart['items'])) {
        $cart = [
            'restaurant_id' => null,
            'restaurant_name' => '',
            'items' => []
        ];
    }

    $_SESSION['cart'] = $cart;
}

// Calculate subtotal.
$subtotal = 0;
$cartItems = $cart['items'] ?? [];

foreach ($cartItems as $item) {
    $subtotal += (float) $item['price'] * (int) $item['quantity'];
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<section class="card">

    <h1>My Shopping Cart</h1>

    <?php if (!empty($cartMessage)): ?>
        <p><?= h($cartMessage) ?></p>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>

        <p class="muted">Your cart is currently empty.</p>

        <a href="restaurants.php" class="btn">
            Browse Restaurants
        </a>

    <?php else: ?>

        <p>
            Restaurant:
            <strong><?= h($cart['restaurant_name']) ?></strong>
        </p>

        <div class="cart-items">

            <?php foreach ($cartItems as $cartKey => $item): ?>

                <div class="card">

                    <h3><?= h($item['name']) ?></h3>

                    <p>
                        Item Type:
                        <?= h(ucfirst($item['type'])) ?>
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

                    <form method="post" action="cart.php">
                        <?= csrf_field() ?>

                        <input type="hidden" name="action" value="update">

                        <input
                            type="hidden"
                            name="cart_key"
                            value="<?= h($cartKey) ?>"
                        >

                        <label>Quantity:</label>

                        <input
                            type="number"
                            name="quantity"
                            value="<?= (int) $item['quantity'] ?>"
                            min="1"
                            required
                        >

                        <button type="submit" class="btn">
                            Update Quantity
                        </button>
                    </form>

                    <form method="post" action="cart.php">
                        <?= csrf_field() ?>

                        <input type="hidden" name="action" value="remove">

                        <input
                            type="hidden"
                            name="cart_key"
                            value="<?= h($cartKey) ?>"
                        >

                        <button type="submit" class="btn">
                            Remove Item
                        </button>
                    </form>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="card">

            <h2>Order Summary</h2>

            <p>
                Subtotal:
                <strong>$<?= number_format($subtotal, 2) ?></strong>
            </p>

            <a href="restaurants.php" class="btn">
                Continue Shopping
            </a>

            <a href="checkout.php" class="btn">
                Proceed to Checkout
            </a>

        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

