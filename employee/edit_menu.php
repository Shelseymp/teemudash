
<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_role('employee');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$rows = db_select(
    "select MenuItemID, ItemName, Price, Description
     from MenuItem
     where MenuItemID = ? and RestaurantID = ?",
    [$id, $user['restaurant_id']]
);

if (!$rows) {
    flash('Menu item not found.', 'error');
    redirect('employee/menu.php');
}

$item = $rows[0];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $item['ItemName'] = trim($_POST['name'] ?? '');
    $item['Price'] = trim($_POST['price'] ?? '');
    $item['Description'] = trim($_POST['description'] ?? '');

    if ($item['ItemName'] === '' || mb_strlen($item['ItemName']) > 50) {
        $errors[] = 'Item name is required (50 characters max).';
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $item['Price'])
        || (float)$item['Price'] <= 0) {
        $errors[] = 'Enter a valid price greater than zero.';
    }

    if (mb_strlen($item['Description']) > 255) {
        $errors[] = 'Description cannot exceed 255 characters.';
    }

    if (!$errors) {
        try {
            db_execute(
                "update MenuItem
                 set ItemName = ?, Price = ?, Description = ?
                 where MenuItemID = ? and RestaurantID = ?",
                [
                    $item['ItemName'],
                    $item['Price'],
                    $item['Description'],
                    $id,
                    $user['restaurant_id']
                ]
            );

            flash('Menu item updated successfully.');
            redirect('employee/menu.php');

        } catch (mysqli_sql_exception $e) {
            $errors[] = db_friendly_error($e);
        }
    }
}


$pageTitle = 'Edit Menu Item';

require __DIR__ . '/../includes/header.php';
?>

<section class="card narrow">
    <h1>Edit Menu Item</h1>
<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= h($err) ?></div>
<?php endforeach; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>

        <label>Item Name
            <input type="text" name="name" maxlength="50"
                   value="<?= h($item['ItemName'] ?? '') ?>" required>
        </label>

        <label>Price ($)
            <input type="number" name="price" min="0.01"
                   max="99999999.99" step="0.01"
                   value="<?= h($item['Price'] ?? '') ?>" required>
        </label>

        <label>Description
            <input type="text" name="description" maxlength="255"
                   value="<?= h($item['Description'] ?? '') ?>">
        </label>

        <button class="btn" type="submit">Save Changes</button>

        <a href="<?= BASE_URL ?>employee/menu.php">Cancel</a>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

