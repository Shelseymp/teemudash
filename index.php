<?php
/**
 * index.php — login page (the app's front door).
 * Logged-in users are sent straight to their group's home page.
 */
require_once __DIR__ . '/includes/auth.php';

if ($u = current_user()) {
    redirect(ROLE_HOME[$u['role']]);
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (attempt_login($email, $password)) {
        redirect(ROLE_HOME[current_user()['role']]);
    } else {
        // Same message whether the email or the password was wrong
        $error = 'Incorrect email or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="card narrow">
    <h1>Log in</h1>
    <?php if (isset($_GET['loggedout'])): ?>
        <div class="alert alert-success">You have been logged out.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Email
            <input type="email" name="email" value="<?= h($email) ?>" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn" type="submit">Log in</button>
    </form>
    <p class="muted">New to TeemüDash? <a href="signup.php">Create an account</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
