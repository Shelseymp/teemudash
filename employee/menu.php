
<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_role('employee');

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_id'])) {

    csrf_check();

    $id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);

    try {
        $rows = db_select(
            "select MenuItemID
             from MenuItem
             where MenuItemID = ? and RestaurantID = ?",
            [$id, $user['restaurant_id']]
        );

        if (!$rows) {
            flash('Menu item not found.', 'error');
        } else {
            db_call("CALL DeletingMenuItem(?)", [$id]);

            flash('Menu item deleted successfully.');
        }

    } catch (mysqli_sql_exception $e) {
        flash(db_friendly_error($e), 'error');
    }

    redirect('employee/menu.php');
}


$f = ['name' => '', 'price' => '', 'description' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($f as $key => $_) {
        $f[$key] = trim($_POST[$key] ?? '');
    }

    if ($f['name'] === '' || mb_strlen($f['name']) > 50) {
        $errors[] = 'Item name is required (50 characters max).';
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $f['price'])
        || (float)$f['price'] <= 0) {
        $errors[] = 'Enter a valid price greater than zero.';
    }

    if (mb_strlen($f['description']) > 255) {
        $errors[] = 'Description cannot exceed 255 characters.';
    }

    if (!$errors) {
        try {
            db_execute(
                "insert into MenuItem
                 (ItemName, Price, Description, RestaurantID)
                 values (?, ?, ?, ?)",
                [
                    $f['name'],
                    $f['price'],
                    $f['description'],
                    $user['restaurant_id']
                ]
            );

            flash('Menu item added successfully.');
            redirect('employee/menu.php');

        } catch (mysqli_sql_exception $e) {
            $errors[] = db_friendly_error($e);
        }
    }
}


$items = db_select(
    "select MenuItemID, ItemName, Price, Description
     from MenuItem
     where RestaurantID = ?",
    [$user['restaurant_id']]
);

$pageTitle = 'Menu Management';

require __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h1>Menu Management</h1>

<h2>Add Menu Item</h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="form">
    <?= csrf_field() ?>

    <label>Item Name
        <input type="text" name="name" maxlength="50"
               value="<?= h($f['name']) ?>" required>
    </label>

    <label>Price ($)
        <input type="number" name="price" min="0.01"
               max="99999999.99" step="0.01"
               value="<?= h($f['price']) ?>" required>
    </label>

    <label>Description
        <input type="text" name="description" maxlength="255"
               value="<?= h($f['description']) ?>">
    </label>

    <button class="btn" type="submit">Add Menu Item</button>
</form>

<h2>Current Menu Items</h2>


    <table>
        <thead>
            <tr>
                <th>Item ID</th>
                <th>Item Name</th>
                <th>Price</th>
		<th>Description</th>
<th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= h($item['MenuItemID']) ?></td>
                    <td><?= h($item['ItemName']) ?></td>
                    <td>$<?= h($item['Price']) ?></td>
		    <td><?= h($item['Description'] ?? '') ?></td>

<td>
    <a class="btn btn-small"
       href="<?= BASE_URL ?>employee/edit_menu.php?id=<?= h($item['MenuItemID']) ?>">
        Edit
    </a>

    <form method="post" style="display: inline;"
          onsubmit="return confirm('Are you sure you want to delete this menu item?');">

        <?= csrf_field() ?>

        <input type="hidden" name="delete_id"
               value="<?= h($item['MenuItemID']) ?>">

        <button class="btn btn-small" type="submit">
            Delete
        </button>
    </form>
</td>

                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>

