<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('employee');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$rows = db_select(
    "select SurplusListing.SurplusListingID,
            MenuItem.ItemName,
            MenuItem.Price as RegularPrice,
            SurplusListing.DiscountedPrice,
            SurplusListing.AvailableQuantity
     from SurplusListing
     join MenuItem
         on SurplusListing.MenuItemID = MenuItem.MenuItemID
     where SurplusListing.SurplusListingID = ?
         and MenuItem.RestaurantID = ?",
    [$id, $user['restaurant_id']]
);

if (!$rows) {
    flash('Surplus listing not found.', 'error');
    redirect('employee/surplus.php');
}

$listing = $rows[0];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $listing['DiscountedPrice'] = trim($_POST['discounted_price'] ?? '');
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $listing['AvailableQuantity'] = $quantity;

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $listing['DiscountedPrice'])
        || (float)$listing['DiscountedPrice'] <= 0
        || (float)$listing['DiscountedPrice'] >= (float)$listing['RegularPrice']) {
        $errors[] = 'Invalid surplus discounted price';
    }

    if (!$quantity || $quantity < 1 || $quantity > 2147483647) {
        $errors[] = 'Available quantity must be a valid positive integer.';
    }

    if (!$errors) {
        try {
            db_execute(
                "update SurplusListing
                 join MenuItem
                     on SurplusListing.MenuItemID = MenuItem.MenuItemID
                 set SurplusListing.DiscountedPrice = ?,
                     SurplusListing.AvailableQuantity = ?
                 where SurplusListing.SurplusListingID = ?
                     and MenuItem.RestaurantID = ?",
                [$listing['DiscountedPrice'],
                 $quantity,
                 $id,
                 $user['restaurant_id']]
            );

            flash('Surplus listing updated successfully.');
            redirect('employee/surplus.php');
        } catch (mysqli_sql_exception $e) {
            $errors[] = db_friendly_error($e);
        }
    }
}

$pageTitle = 'Edit Surplus Listing';
require __DIR__ . '/../includes/header.php';
?>

<section class="card narrow">
    <h1>Edit Surplus Listing</h1>

    <p>Menu Item: <?= h($listing['ItemName']) ?></p>
    <p>Regular Price: $<?= h($listing['RegularPrice']) ?></p>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= h($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>

        <label>Discounted Price ($)
            <input type="number" name="discounted_price"
                   min="0.01" max="99999999.99" step="0.01"
                   value="<?= h($listing['DiscountedPrice']) ?>" required>
        </label>

        <label>Available Quantity
            <input type="number" name="quantity"
                   min="1" max="2147483647" step="1"
                   value="<?= h($listing['AvailableQuantity']) ?>" required>
        </label>

        <button class="btn" type="submit">Save Changes</button>

        <a href="<?= BASE_URL ?>employee/surplus.php">Cancel</a>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
