
<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('employee');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

    try {
        $rows = db_select(
            "select OrderID
             from Orders
             where OrderID = ?
               and RestaurantID = ?
               and Status = 'Placed'",
            [$id, $user['restaurant_id']]
        );

        if (!$rows) {
            flash('This order cannot be updated.', 'error');
        } else {
            db_call("CALL UpdateStatus(?, ?)", ['Preparing', $id]);
            flash('Order status updated successfully.');
        }
    } catch (mysqli_sql_exception $e) {
        flash(db_friendly_error($e), 'error');
    }

    redirect('employee/orders.php');
}

$orders = db_select(
    "select OrderSummary.OrderID,
            OrderSummary.CustomerName,
            OrderSummary.DriverName,
            OrderSummary.Status,
            OrderSummary.TimePlaced,
            OrderSummary.PaymentStatus,
            OrderSummary.OrderTotal
     from OrderSummary
     join Orders
         on OrderSummary.OrderID = Orders.OrderID
     where Orders.RestaurantID = ?
     order by OrderSummary.TimePlaced desc",
    [$user['restaurant_id']]
);

$pageTitle = 'Order Management';
require __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h1>Order Management</h1>

    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Driver</th>
                <th>Status</th>
                <th>Time Placed</th>
                <th>Payment Status</th>
		<th>Total</th>
<th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= h($order['OrderID']) ?></td>
                    <td><?= h($order['CustomerName']) ?></td>
                    <td><?= h($order['DriverName'] ?? 'Unassigned') ?></td>
                    <td><?= h($order['Status']) ?></td>
                    <td><?= h($order['TimePlaced']) ?></td>
                    <td><?= h($order['PaymentStatus']) ?></td>
		    <td>$<?= h($order['OrderTotal'] ?? '0.00') ?></td>
<td>
    <a class="btn btn-small"
       href="<?= BASE_URL ?>employee/order_details.php?id=<?= h($order['OrderID']) ?>">
        View Details
    </a>

    <?php if ($order['Status'] === 'Placed'): ?>
        <form method="post" style="display: inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id"
                   value="<?= h($order['OrderID']) ?>">
            <button class="btn btn-small" type="submit">
                Start Preparing
            </button>
        </form>
    <?php endif; ?>
</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

