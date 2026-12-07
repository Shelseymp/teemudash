<?php
/**
 * sql/seed_sample_orders.php
 * Adds 40 sample orders spread over the last 45 days so the sales report
 * has realistic data to group and chart. Uses only existing customers,
 * drivers, restaurants, and menu items.
 *
 * Run from the shell only:  php sql/seed_sample_orders.php
 * Safe to run more than once: it stops if sample orders already exist
 * (they are marked with PaymentMethod = 'Card (Sample)').
 */

// Refuse to run from a web browser
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/db.php';

$already = (int) db_select(
    "SELECT COUNT(*) AS n FROM Payment WHERE PaymentMethod = 'Card (Sample)'"
)[0]['n'];
if ($already > 0) {
    echo "Sample orders already exist ($already). Nothing added.\n";
    exit;
}

$customers = array_column(db_select("SELECT CustomerID FROM Customer"), 'CustomerID');
$drivers   = array_column(db_select("SELECT DriverID FROM Driver"), 'DriverID');

// Menu items grouped by restaurant: [RestaurantID => [ [MenuItemID, Price], ... ]]
$menu = [];
foreach (db_select("SELECT MenuItemID, Price, RestaurantID FROM MenuItem") as $m) {
    $menu[$m['RestaurantID']][] = $m;
}
$restaurantIds = array_keys($menu);

if (!$customers || !$drivers || !$restaurantIds) {
    echo "Need at least one customer, driver, and menu item first.\n";
    exit(1);
}

mt_srand(3420);   // same sample data every time the script is run
$pick = fn(array $list) => $list[mt_rand(0, count($list) - 1)];

$conn = db();
$conn->begin_transaction();

try {
    for ($i = 0; $i < 40; $i++) {
        $restaurantId = $pick($restaurantIds);
        $customerId   = $pick($customers);
        $daysAgo      = mt_rand(0, 44);
        $placedTs     = strtotime("today -$daysAgo days") + mt_rand(10 * 3600, 21 * 3600);

        // Older orders are delivered; today's orders are still in progress
        if ($daysAgo === 0) {
            $status = $pick(['Placed', 'Preparing', 'Delivering']);
        } else {
            $status = 'Delivered';
        }
        $driverId  = in_array($status, ['Delivering', 'Delivered'], true) ? $pick($drivers) : null;
        $delivered = $status === 'Delivered'
                   ? date('Y-m-d H:i:s', $placedTs + mt_rand(25, 55) * 60)
                   : null;

        db_execute(
            "INSERT INTO Payment (PaymentMethod, PaymentStatus, CustomerID) VALUES (?, ?, ?)",
            ['Card (Sample)', $status === 'Delivered' ? 'Paid' : 'Pending', $customerId]
        );
        $paymentId = $conn->insert_id;

        db_execute(
            "INSERT INTO Orders (TimePlaced, Status, ExpectedDelivery, DeliveredTime,
                                 CustomerID, RestaurantID, DriverID, PaymentID)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                date('Y-m-d H:i:s', $placedTs),
                $status,
                date('Y-m-d H:i:s', $placedTs + 45 * 60),
                $delivered,
                $customerId,
                $restaurantId,
                $driverId,
                $paymentId,
            ]
        );
        $orderId = $conn->insert_id;

        // 1 to 3 different items from this restaurant's menu
        $items = $menu[$restaurantId];
        shuffle($items);
        $howMany = mt_rand(1, min(3, count($items)));
        for ($n = 0; $n < $howMany; $n++) {
            db_execute(
                "INSERT INTO OrderedItem (OrderID, ItemNumber, Quantity, ItemPrice, MenuItemID)
                 VALUES (?, ?, ?, ?, ?)",
                [$orderId, $n + 1, mt_rand(1, 3), $items[$n]['Price'], $items[$n]['MenuItemID']]
            );
        }
    }
    $conn->commit();
    echo "Added 40 sample orders.\n";
} catch (Throwable $e) {
    $conn->rollback();
    echo "Failed, nothing was added: " . $e->getMessage() . "\n";
    exit(1);
}
