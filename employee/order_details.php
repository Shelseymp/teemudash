
<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('employee');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$orders = db_select(
    "select OrderSummary.*
     from OrderSummary
     join Orders
         on OrderSummary.OrderID = Orders.OrderID
     where Orders.OrderID = ?
       and Orders.RestaurantID = ?",
    [$id, $user['restaurant_id']]
);

if (!$orders) {
    flash('Order not found.', 'error');
    redirect('employee/orders.php');
}

$order = $orders[0];

$items = db_select(
    "select OrderedItem.ItemNumber,
            MenuItem.ItemName,
            OrderedItem.Quantity,
            OrderedItem.ItemPrice,
            OrderedItem.Quantity * OrderedItem.ItemPrice as Subtotal
     from OrderedItem
     left join MenuItem
         on OrderedItem.MenuItemID = MenuItem.MenuItemID
     where OrderedItem.OrderID = ?
     order by OrderedItem.ItemNumber",
    [$id]
);

$pageTitle = 'Order Details';
require __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h1>Order #<?= h($order['OrderID']) ?></h1>

    <p>Customer: <?= h($order['CustomerName']) ?></p>
    <p>Status: <?= h($order['Status']) ?></p>
    <p>Time Placed: <?= h($order['TimePlaced']) ?></p>
    <p>Payment Status: <?= h($order['PaymentStatus']) ?></p>

    <h2>Ordered Items</h2>

    <table>
        <thead>
            <tr>
                <th>Item Number</th>
                <th>Item Name</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= h($item['ItemNumber']) ?></td>
                    <td><?= h($item['ItemName'] ?? 'Deleted menu item') ?></td>
                    <td><?= h($item['Quantity']) ?></td>
                    <td>$<?= h($item['ItemPrice']) ?></td>
                    <td>$<?= h($item['Subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Total: $<?= h($order['OrderTotal'] ?? '0.00') ?></h2>

    <a class="btn" href="<?= BASE_URL ?>employee/orders.php">
        Back to Orders
    </a>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

