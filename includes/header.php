<?php
/**
 * includes/header.php
 * Shared page top: <head>, nav bar (links change per user group), and
 * flash messages. Set $pageTitle before including this file.
 */
$user = current_user();

// Nav links per user group (more are added as pages get built)
$NAV = [
    'customer' => ['customer/index.php' => 'Home'],
    'employee' => [
    'employee/index.php' => 'Home',
    'employee/menu.php' => 'Menu',
    'employee/surplus.php' => 'Surplus',
    'employee/orders.php' => 'Orders',
    'reports/sales.php' => 'Sales Report',
],
    'driver'   => ['driver/index.php'   => 'Home'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(($pageTitle ?? 'Welcome') . ' | TeemüDash') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= BASE_URL ?>">Teemü<span>Dash</span></a>
    <?php if ($user): ?>
        <nav class="nav">
            <?php foreach ($NAV[$user['role']] as $path => $label): ?>
                <a href="<?= BASE_URL . $path ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="who">
            <?= h($user['name']) ?>
            <span class="badge badge-<?= h($user['role']) ?>"><?= h(ucfirst($user['role'])) ?></span>
            <a class="btn btn-small btn-outline" href="<?= BASE_URL ?>logout.php">Log out</a>
        </div>
    <?php endif; ?>
</header>
<main class="container">
<?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
<?php endforeach; ?>
