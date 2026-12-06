<?php
/**
 * customer/index.php
 * Customer dashboard / home page
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'Home';

require __DIR__ . '/../includes/header.php';
?>

<?php require __DIR__ . '/customer-nav.php';?>

<section class="card">
    <h1>Welcome, <?= h($user['name']) ?>!</h1>

    <p class="muted">
        Welcome to TeemüDash. What would you like to do today?
    </p>
</section>

<section class="dashboard-grid">

    <div class="card">
        <h2>Restaurants</h2>
        <p>Browse restaurants and explore their menus.</p>
        <a href="restaurants.php" class="btn">
            Browse Restaurants
        </a>
    </div>

    <div class="card">
        <h2>My Orders</h2>
        <p>View your previous orders and track current deliveries.</p>
        <a href="orders.php" class="btn">
            View Orders
        </a>
    </div>

    <div class="card">
        <h2>My Payments</h2>
        <p>View and manage your saved payment methods.</p>
        <a href="payments.php" class="btn">
            Manage Payments
        </a>
    </div>

    <div class="card">
        <h2>My Profile</h2>
        <p>View and update your customer account information.</p>
        <a href="profile.php" class="btn">
            Edit Profile
        </a>
    </div>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
