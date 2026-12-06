<?php
/**
 * customer/customer-nav.php
 *Navigation links used by customer pages
 */

$currentPage = basename($_SERVER['PHP_SELF']);

$customerNav = [
	'index.php' => 'Home',
	'restaurants.php' => 'Restaurants',
	'cart.php' => 'My Cart',
	'orders.php' => 'My orders',
	'payments.php' => 'My Payments',
	'profile.php' => 'My Profile'
];
?>

<nav class = "customer-nav">
	<?php foreach ($customerNav as $file => $label): ?>
		<a
		  href="<?= h($file) ?>"
		  class="<?= ($currentPage === $file) ? 'active' : "" ?>"
		>
		  <?= h($label) ?>
		</a>

	<?php endforeach; ?>
</nav>

