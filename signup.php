<?php
/**
 * signup.php — create a Customer, Driver, or Restaurant Employee account.
 * Validates input in PHP, hashes the password, then calls the Phase 4
 * stored procedure CreatingUser, which inserts into User plus the
 * matching group table inside one transaction.
 */
require_once __DIR__ . '/includes/auth.php';

if ($u = current_user()) {
    redirect(ROLE_HOME[$u['role']]);
}

// Account types (value = what CreatingUser expects as ChosenTABLE)
$ROLES = [
    'Customer'           => 'Customer',
    'Driver'             => 'Driver',
    'RestaurantEmployee' => 'Restaurant Employee',
];
$restaurants = db_select("SELECT RestaurantID, Name FROM Restaurant ORDER BY Name");

$f = ['name' => '', 'email' => '', 'role' => 'Customer',
      'address' => '', 'vehicle' => '', 'restaurant' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $key => $_) {
        $f[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    // ---- Semantic checks the database cannot do on its own ----
    if ($f['name'] === '' || mb_strlen($f['name']) > 50) {
        $errors[] = 'Name is required (50 characters max).';
    }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 50) {
        $errors[] = 'Enter a valid email address (50 characters max).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!isset($ROLES[$f['role']])) {
        $errors[] = 'Choose an account type.';
    } elseif ($f['role'] === 'Customer' && ($f['address'] === '' || mb_strlen($f['address']) > 50)) {
        $errors[] = 'Delivery address is required (50 characters max).';
    } elseif ($f['role'] === 'Driver' && ($f['vehicle'] === '' || mb_strlen($f['vehicle']) > 50)) {
        $errors[] = 'Vehicle type is required (50 characters max).';
    } elseif ($f['role'] === 'RestaurantEmployee'
              && !in_array($f['restaurant'], array_column($restaurants, 'RestaurantID'))) {
        $errors[] = 'Choose the restaurant you work for.';
    }

    if (!$errors) {
        try {
            db_call("CALL CreatingUser(?, ?, ?, ?, ?, ?, ?)", [
                $f['name'],
                password_hash($password, PASSWORD_DEFAULT),   // never store plain text
                $f['email'],
                $f['role'],
                $f['role'] === 'Customer'           ? $f['address']         : null,
                $f['role'] === 'Driver'             ? $f['vehicle']         : null,
                $f['role'] === 'RestaurantEmployee' ? (int)$f['restaurant'] : null,
            ]);
            // Log the new user straight in
            attempt_login($f['email'], $password);
            flash('Welcome to TeemüDash! Your account was created.');
            redirect(ROLE_HOME[current_user()['role']]);
        } catch (mysqli_sql_exception $e) {
            $errors[] = db_friendly_error($e);   // e.g. duplicate email
        }
    }
}

$pageTitle   = 'Create account';
$pageScripts = ['signup.js'];
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
    <h1>Create an account</h1>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?= h($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>

        <label>I am a...
            <select name="role" id="role">
                <?php foreach ($ROLES as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= $f['role'] === $value ? 'selected' : '' ?>>
                        <?= h($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Full name
            <input type="text" name="name" maxlength="50" value="<?= h($f['name']) ?>" required>
        </label>
        <label>Email
            <input type="email" name="email" maxlength="50" value="<?= h($f['email']) ?>" required>
        </label>
        <label>Password (8+ characters)
            <input type="password" name="password" id="password" minlength="8" required>
        </label>
        <label>Confirm password
            <input type="password" name="confirm" id="confirm" required>
        </label>

        <!-- Extra fields: only the ones for the chosen account type are shown -->
        <div data-role-fields="Customer">
            <label>Delivery address
                <input type="text" name="address" maxlength="50" value="<?= h($f['address']) ?>">
            </label>
        </div>
        <div data-role-fields="Driver">
            <label>Vehicle type
                <input type="text" name="vehicle" maxlength="50" placeholder="e.g. Car, Bike, Scooter"
                       value="<?= h($f['vehicle']) ?>">
            </label>
        </div>
        <div data-role-fields="RestaurantEmployee">
            <label>Restaurant you work for
                <select name="restaurant">
                    <option value="">-- Choose --</option>
                    <?php foreach ($restaurants as $r): ?>
                        <option value="<?= h($r['RestaurantID']) ?>"
                            <?= $f['restaurant'] === (string)$r['RestaurantID'] ? 'selected' : '' ?>>
                            <?= h($r['Name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <button class="btn" type="submit">Create account</button>
    </form>
    <p class="muted">Already have an account? <a href="index.php">Log in</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
