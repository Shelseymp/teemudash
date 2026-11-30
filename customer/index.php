<?php
/** customer/index.php — customer home page (placeholder) */
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pageTitle = 'Home';
require __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h1>Welcome, <?= h($user['name']) ?></h1>
    <p class="muted">customer home page — coming soon.</p>
    <pre><?= h(print_r($user, true)) ?></pre>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
