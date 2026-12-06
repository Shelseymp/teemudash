<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('employee');
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_id'])) {

    csrf_check();

    $id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);

    try {
        $deleted = db_execute(
            "delete SurplusListing
             from SurplusListing
             join MenuItem
                 on SurplusListing.MenuItemID = MenuItem.MenuItemID
             where SurplusListing.SurplusListingID = ?
                 and MenuItem.RestaurantID = ?",
            [$id, $user['restaurant_id']]
        );

        if ($deleted > 0) {
            flash('Surplus listing deleted successfully.');
        } else {
            flash('Surplus listing not found.', 'error');
        }
    } catch (mysqli_sql_exception $e) {
        flash(db_friendly_error($e), 'error');
    }

    redirect('employee/surplus.php');
}
$menuItems = db_select(
    "select MenuItemID, ItemName, Price
     from MenuItem
     where RestaurantID = ?",
    [$user['restaurant_id']]
);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $menuItemID = filter_input(INPUT_POST, 'menu_item_id', FILTER_VALIDATE_INT);
    $discountedPrice = trim($_POST['discounted_price'] ?? '');
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    $ownedItem = db_select(
        "select MenuItemID
         from MenuItem
         where MenuItemID = ? and RestaurantID = ?",
        [$menuItemID, $user['restaurant_id']]
    );

    if (!$ownedItem) {
        $errors[] = 'Select a valid menu item.';
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $discountedPrice)) {
        $errors[] = 'Enter a valid discounted price.';
    }

    if (!$quantity || $quantity < 1 || $quantity > 2147483647) {
        $errors[] = 'Enter a valid positive quantity.';
    }

    if (!$errors) {
        try {
            db_execute(
                "insert into SurplusListing
                 (DiscountedPrice, AvailableQuantity, TimeStamp, MenuItemID)
                 values (?, ?, curtime(), ?)",
                [$discountedPrice, $quantity, $menuItemID]
            );

            flash('Surplus listing added successfully.');
            redirect('employee/surplus.php');
        } catch (mysqli_sql_exception $e) {
            $errors[] = db_friendly_error($e);
        }
    }
}

$listings = db_select(
    "select SurplusListing.SurplusListingID,
            MenuItem.ItemName,
            MenuItem.Price as RegularPrice,
            SurplusListing.DiscountedPrice,
            SurplusListing.AvailableQuantity,
            SurplusListing.TimeStamp
     from SurplusListing
     join MenuItem
         on SurplusListing.MenuItemID = MenuItem.MenuItemID
     where MenuItem.RestaurantID = ?",
    [$user['restaurant_id']]
);

$pageTitle = 'Surplus Management';
require __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h1>Surplus Management</h1>
<h2>Add Surplus Listing</h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="form">
    <?= csrf_field() ?>

    <label>Menu Item
        <select name="menu_item_id" required>
            <option value="">Select a menu item</option>
            <?php foreach ($menuItems as $item): ?>
                <option value="<?= h($item['MenuItemID']) ?>">
                    <?= h($item['ItemName']) ?> - $<?= h($item['Price']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Discounted Price ($)
        <input type="number" name="discounted_price"
               min="0.01" max="99999999.99" step="0.01" required>
    </label>

    <label>Available Quantity
        <input type="number" name="quantity"
               min="1" max="2147483647" step="1" required>
    </label>

    <button class="btn" type="submit">Add Surplus Listing</button>
</form>
    <h2>Current Surplus Listings</h2>

    <table>
        <thead>
            <tr>
                <th>Listing ID</th>
                <th>Item Name</th>
                <th>Regular Price</th>
                <th>Discounted Price</th>
                <th>Available Quantity</th>
		<th>Time Listed</th>
<th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($listings as $listing): ?>
                <tr>
                    <td><?= h($listing['SurplusListingID']) ?></td>
                    <td><?= h($listing['ItemName']) ?></td>
                    <td>$<?= h($listing['RegularPrice']) ?></td>
                    <td>$<?= h($listing['DiscountedPrice']) ?></td>
                    <td><?= h($listing['AvailableQuantity']) ?></td>
		    <td><?= h($listing['TimeStamp']) ?></td>
<td>
    <a class="btn btn-small"
       href="<?= BASE_URL ?>employee/edit_surplus.php?id=<?= h($listing['SurplusListingID']) ?>">
        Edit
    </a>

    <form method="post" style="display: inline;"
          onsubmit="return confirm('Are you sure you want to delete this surplus listing?');">

        <?= csrf_field() ?>

        <input type="hidden" name="delete_id"
               value="<?= h($listing['SurplusListingID']) ?>">

        <button class="btn btn-small" type="submit">Delete</button>
    </form>
</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
