<?php
require_once __DIR__ . '/auth.php';
$nbUser = currentUser();
$nbBase = rtrim(BASE_URL, '/');
$nbAdmin = ($nbUser['role'] ?? '') === 'admin';
$nbCartCount = 0;
if (!$nbAdmin) {
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/cart.php';
    $nbCartCount = cartItemCount($pdo);
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($pageTitle ?? 'NightBurners') ?> | NightBurners</title><link rel="stylesheet" href="<?= e($nbBase) ?>/assets/css/style.css"></head><body>
<header class="nb-header"><a class="nb-brand" href="<?= e($nbBase) ?>/<?= $nbAdmin ? 'admin/dashboard.php' : 'index.php' ?>">◈ Night<span>Burners</span></a><nav aria-label="Main navigation">
<?php if ($nbAdmin): ?>
<a href="<?= e($nbBase) ?>/admin/dashboard.php">Admin dashboard</a><a href="<?= e($nbBase) ?>/pages/materials.php">Study packs</a><a href="<?= e($nbBase) ?>/pages/add_material.php">Add study pack</a><span><?= e($nbUser['name']) ?></span><form class="nav-logout" method="post" action="<?= e($nbBase) ?>/logout.php"><?= csrfField() ?><button type="submit">Logout</button></form>
<?php else: ?>
<a href="<?= e($nbBase) ?>/index.php">Home</a><a href="<?= e($nbBase) ?>/pages/materials.php">Study packs</a><a href="<?= e($nbBase) ?>/pages/materials.php?free=1">Free Learning Corner</a><span>Cart (<?= $nbCartCount ?>)</span>
<?php if ($nbUser): ?><a href="<?= e($nbBase) ?>/member/dashboard.php"><?= e($nbUser['name']) ?></a><a href="<?= e($nbBase) ?>/member/profile.php">My profile</a><form class="nav-logout" method="post" action="<?= e($nbBase) ?>/logout.php"><?= csrfField() ?><button type="submit">Logout</button></form><?php else: ?><a href="<?= e($nbBase) ?>/login.php">Login</a><a class="btn" href="<?= e($nbBase) ?>/register.php">Register</a><?php endif; endif; ?>
</nav></header>
