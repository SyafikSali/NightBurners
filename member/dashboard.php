<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('member');
$pageTitle = 'Member dashboard';
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap layout"><aside class="sidebar"><a href="dashboard.php">Dashboard</a><a href="profile.php">Edit profile</a><a href="../pages/materials.php">Study packs</a><span>My packs · Coming soon</span><span>Transactions · Coming soon</span></aside><section><div class="hero"><p>MEMBER ACCOUNT</p><h1>Welcome, <?= e($nbUser['name']) ?></h1><p>Your learning journey starts here.</p><a class="btn" href="../pages/materials.php">Browse study packs</a></div><div class="grid"><article class="tile"><h2>My profile</h2><p>Manage your personal information.</p><a href="profile.php">Edit profile</a></article><article class="tile"><h2>My study packs</h2><p class="muted">Purchase and download integration pending.</p></article><article class="tile"><h2>Transactions</h2><p class="muted">Receipt and transaction integration pending.</p></article></div></section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
