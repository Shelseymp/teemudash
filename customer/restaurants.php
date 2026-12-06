<?php
/**
 *customer/restaurants.php
 *Displays restaurants available to customers
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'Restaurants';


$restaurants = db_select(
	"select RestaurantID, Name
	from Restaurant
	order by Name asc"
);



require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<section class = "card">
	<h1>Browse Restaurants</h1>

	<p class = "muted">
	Choose a restaurant and see what they have to offer!
	</p>
</section>

<section class = "dashboard-grid">

	    <?php if (empty($restaurants)): ?>

        <div class="card">
            <p>No restaurants are currently available.</p>
        </div>

    <?php else: ?>

        <?php foreach ($restaurants as $restaurant): ?>

            <div class="card">
                <h2><?= h($restaurant['Name']) ?></h2>

                <p class="muted">
                    Browse this menu and surplus items.
                </p>

                <a
                    href="menu.php?restaurant_id=<?= (int) $restaurant['RestaurantID'] ?>"
                    class="btn"
                >
                    View Menu
                </a>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
