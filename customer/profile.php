<?php
/**
 * customer/profile.php
 * Displays and updates the logged-in customer's profile.
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('customer');

$pageTitle = 'My Profile';

$userId = (int) $user['user_id'];
$customerId = (int) $user['customer_id'];

$profileMessage = '';
$messageType = '';

// Retrieve the customer's profile.
$profileResults = db_select(
    "select
        u.Name,
        u.Email,
        c.Address
     from User u
     join Customer c
        on u.UserID = c.UserID
     where u.UserID = ?
       and c.CustomerID = ?",
    [$userId, $customerId]
);

if (empty($profileResults)) {
    http_response_code(404);
    exit('Customer profile not found.');
}

$profile = $profileResults[0];

// Handle profile updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validate the submitted information.
    if ($name === '' || $email === '') {

        $profileMessage = 'Name and email are required.';

    } elseif (strlen($name) > 50) {

        $profileMessage = 'Name cannot exceed 50 characters.';

    } elseif (strlen($email) > 50) {

        $profileMessage = 'Email cannot exceed 50 characters.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $profileMessage = 'Please enter a valid email address.';

    } elseif (strlen($address) > 50) {

        $profileMessage = 'Address cannot exceed 50 characters.';

    } else {

        $conn = db();

        try {

            $conn->begin_transaction();

            // Update the user's name and email.
            db_execute(
                "update User
                 set Name = ?, Email = ?
                 where UserID = ?",
                [$name, $email, $userId]
            );

            // Update the customer's address.
            db_execute(
                "update Customer
                 set Address = ?
                 where CustomerID = ?
                   and UserID = ?",
                [$address !== '' ? $address : null, $customerId, $userId]
            );

            $conn->commit();

            $profileMessage = 'Your profile was updated successfully.';
            $messageType = 'success';

            // Refresh the displayed profile information.
            $profile = [
                'Name' => $name,
                'Email' => $email,
                'Address' => $address
            ];

        } catch (Throwable $e) {

            $conn->rollback();

            if ($e instanceof mysqli_sql_exception) {
                $profileMessage = db_friendly_error($e);
            } else {
                $profileMessage = 'Unable to update your profile. Please try again.';
            }
        }
    }

    // Preserve submitted values when validation fails.
    if ($messageType !== 'success' && $profileMessage !== '') {
        $profile = [
            'Name' => $name,
            'Email' => $email,
            'Address' => $address
        ];
    }
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/customer-nav.php';
?>

<section class = "card">

	<h1>My profile</h1>

	<p>View and update your account information below.</p>

	<?php if ($profileMessage !== ''): ?>

		<p>
		   <?= h($profileMessage) ?>
		</p>

	<?php endif; ?>

	<form method="post" action="profile.php">

		<?= csrf_field() ?>

		<div>

			<label for="name">Full Name:</label>

			<input
			    type = "text",
			    id = "name",
			    name = "name",
			    maxlength = "50",
			    value = "<?= h($profile['Name'] ?? '') ?>"
			    required
			>
		</div>

		<div>

			<label for="email">Email Address:</label>

			<input
			    type = "email",
			    id = "email",
			    name = "email",
			    maxlength = "50",
			    value = "<?= h($profile['Email'] ?? '') ?>"
			    required
			>
		</div>
		
		<div>

			<label for="address">Address:</label>

			<input
			    type = "text",
			    id = "address",
			    name = "address",
			    maxlength = "50",
			    value = "<?= h($profile['Address'] ?? '') ?>"
			    required
			>
		</div>

		<button type="submit" class = "btn">
		  Save Changes
		</button>
	
	</form>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>			
