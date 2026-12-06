<?php
/**
 * customer/menu.php
 * Displays regular menu items and surplus deals
 * for the selected restaurant.
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$restaurantId = isset($_GET['restaurant_id'])
	? (int) $_GET['restaurant_id']
	: 0;

$restaurantResults = [];

if ($restaurantId > 0) {
	$restaurantResults = db_select(
		"select RestaurantID, Name
		from Restaurant
		where RestaurantID = ?",
		[$restaurantId]
	);
}

$restaurant = $restaurantResults[0] ?? null;

$menuItems = [];
$surplusItems = [];

if($restaurant !== null) {
	$menuItems = db_select(
		"select MenuItemID, ItemName, Price, Description
		from MenuItem
		where RestaurantID = ?
		Order by ItemName asc",
		[$restaurantId]
	);

	$surplusItems  = db_select(
		"select
			sl.SurplusListingID,
			sl.DiscountedPrice,
			sl.AvailableQuantity,
			mi.MenuItemID,
			mi.ItemName,
			mi.price as RegularPrice,
			mi.Description
		from SurplusListing sl
		join MenuItem mi
			on sl.MenuItemID = mi.MenuItemID
		where mi.restaurantID = ?
			and sl.AvailableQuantity > 0
		order by mi.ItemName asc",
		[$restaurantId]
	);
}


// Handle Add to Cart requests

$cartMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $restaurant !== null) {
    csrf_check();

    $itemType = $_POST['item_type'] ?? '';
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    if ($quantity === false || $quantity === null || $quantity < 1) {
        $cartMessage = 'Please enter a valid quantity.';
    } else {
        // Load the existing cart or create a new one.
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [
                'restaurant_id' => null,
                'restaurant_name' => '',
                'items' => []
            ];
        }

        $cart = &$_SESSION['cart'];

        // Do not allow items from multiple restaurants in one cart.
        if (
            !empty($cart['items']) &&
            (int) $cart['restaurant_id'] !== $restaurantId
        ) {
            $cartMessage = 'Your cart already contains items from another restaurant. Please finish that order or clear your cart first.';
        } else {
            $item = null;
            $cartKey = '';

            if ($itemType === 'regular') {
                $menuItemId = filter_input(
                    INPUT_POST,
                    'menu_item_id',
                    FILTER_VALIDATE_INT
                );

                if ($menuItemId !== false && $menuItemId !== null && $menuItemId > 0) {
                    $results = db_select(
                        "select MenuItemID, ItemName, Price
                         from MenuItem
                         where MenuItemID = ?
                           and RestaurantID = ?",
                        [$menuItemId, $restaurantId]
                    );

                    if (!empty($results)) {
                        $item = [
                            'menu_item_id' => (int) $results[0]['MenuItemID'],
                            'name' => $results[0]['ItemName'],
                            'price' => (float) $results[0]['Price'],
                            'quantity' => $quantity,
                            'type' => 'regular',
                            'surplus_listing_id' => null
                        ];

                        $cartKey = 'regular_' . $menuItemId;
                    }
                }
            } elseif ($itemType === 'surplus') {
                $listingId = filter_input(
                    INPUT_POST,
                    'surplus_listing_id',
                    FILTER_VALIDATE_INT
                );

                if ($listingId !== false && $listingId !== null && $listingId > 0) {
                    $results = db_select(
                        "select
                            sl.SurplusListingID,
                            sl.DiscountedPrice,
                            sl.AvailableQuantity,
                            mi.MenuItemID,
                            mi.ItemName
                         from SurplusListing sl
                         join MenuItem mi
                            on sl.MenuItemID = mi.MenuItemID
                         where sl.SurplusListingID = ?
                           and mi.RestaurantID = ?",
                        [$listingId, $restaurantId]
                    );

                    if (!empty($results)) {
                        $listing = $results[0];
                        $cartKey = 'surplus_' . $listingId;

                        $alreadyInCart = $cart['items'][$cartKey]['quantity'] ?? 0;
                        $requestedTotal = $alreadyInCart + $quantity;

                        if (
                            $requestedTotal > (int) $listing['AvailableQuantity']
                        ) {
                            $cartMessage = 'Not enough surplus items are available for that quantity.';
                        } else {
                            $item = [
                                'menu_item_id' => (int) $listing['MenuItemID'],
                                'name' => $listing['ItemName'],
                                'price' => (float) $listing['DiscountedPrice'],
                                'quantity' => $quantity,
                                'type' => 'surplus',
                                'surplus_listing_id' => (int) $listing['SurplusListingID']
                            ];
                        }
                    }
                }
            }

            if ($item !== null && $cartMessage === '') {
                // Set the restaurant when adding the first item.
                if (empty($cart['items'])) {
                    $cart['restaurant_id'] = $restaurantId;
                    $cart['restaurant_name'] = $restaurant['Name'];
                }

                // Increase quantity if the same item is already in the cart.
                if (isset($cart['items'][$cartKey])) {
                    $cart['items'][$cartKey]['quantity'] += $quantity;
                } else {
                    $cart['items'][$cartKey] = $item;
                }

                redirect('customer/cart.php');
            } elseif ($cartMessage === '') {
                $cartMessage = 'The selected menu item could not be found.';
            }
        }
    }
}

  

$pageTitle = $restaurant
	? $restaurant['Name'] . 'Menu'
	: 'Menu';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<?php if ($restaurant === null): ?>

  <section class = "card">
	<h1> Restaurant Not Found</h1>

	<p>
	   we could not find the restaurant selected
	</p>
	
	<a href="restaurants.php" class = "btn">
	Back to Restaurants
	</a>
  </section>

<?php else: ?>

  <section class = "card">

    <?php if (!empty($cartMessage)): ?>
	<div class = "card">
	  <p><?= h($cartMessage) ?></p>
	</div>
    <?php endif; ?>


    <h1><?= h($restaurant['Name']) ?> Menu </h1>
   
    <p class = "muted">
      Browse Regular Items and Discounted Surplus Items.
    </p>

    <a href="restaurants.php" class = "btn">
	Back to Restaurants
    </a>
  </section>

<section>
  <h2> Regular Menu </h2>
  <div class = "dashboard-grid">

    <?php if (empty($menuItems)): ?>
      <div class = "card">
	<p>No regular meun items are available. </p>
      </div>

    <?php else: ?>
      <?php foreach ($menuItems as $item): ?>

      <div class = "card">

	<h3><?= h($item['ItemName']) ?></h3>

	<p>
	  <?= h($item['Description'] ?? '') ?>
	</p>

	<p>
	  Price:
	  $<?= number_format((float) $item['Price'], 2) ?>
	</p>

	<form method="post" action="menu.php?restaurant_id=<?= $restaurantId ?>">
    		<?= csrf_field() ?>

    	<input type="hidden" name="item_type" value="regular">

    	<input
        	type="hidden"
        	name="menu_item_id"
        	value="<?= (int) $item['MenuItemID'] ?>"
    	>

    	<label>Quantity:</label>
    	<input
        	type="number"
        	name="quantity"
        	value="1"
        	min="1"
        	required
    	>

    	<button type="submit" class="btn">Add to Cart</button>
	</form>

      </div>

      <?php endforeach; ?>

    <?php endif; ?>

  </div>

</section>

<section>

  <h2>Surplus Deals</h2>
  
  <div class = "dashboard-grid">

    <?php if (empty($surplusItems)): ?>
      
      <div class = "card">
        
	<p>No surplus deals are currently available.</p>

      </div>

    <?php else: ?>

      <?php foreach ($surplusItems as $item): ?>

      <div class = "card">

	<h3><?= h($item['ItemName']) ?></h3>

	<p>
	  <?= h($item['Description'] ?? '') ?>

	</p>

	<p>
	  Regular Price:
	  <s>$<?= number_format((float) $item['RegularPrice'], 2) ?></s>
	</p>

	<p>
	  Discounted Price:
	  <strong>
	    $<?= number_format((float) $item['DiscountedPrice'], 2) ?>
	  </strong>
	</p>

	<p>
	  You Save:
	  $<?= number_format(
	  (float) $item['RegularPrice']-
	  (float) $item['DiscountedPrice'],
	  2
	  ) ?>
	</p>

	<p>
	  Available Quantity:
	  <?= (int) $item['AvailableQuantity'] ?>
	</p>

	<form method="post" action="menu.php?restaurant_id=<?= $restaurantId ?>">
    		<?= csrf_field() ?>

    	<input type="hidden" name="item_type" value="surplus">

    	<input
        	type="hidden"
        	name="surplus_listing_id"
        	value="<?= (int) $item['SurplusListingID'] ?>"
    	>

    	<label>Quantity:</label>
    	<input
        	type="number"
        	name="quantity"
        	value="1"
        	min="1"
        	max="<?= (int) $item['AvailableQuantity'] ?>"
        	required
    	>

    	<button type="submit" class="btn">Add to Cart</button>
	</form>	

       </div>

     <?php endforeach; ?>

   <?php endif; ?>

 </div>

</section>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
