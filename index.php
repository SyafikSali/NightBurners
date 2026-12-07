<?php
require_once __DIR__.'/includes/auth.php';
if ((currentUser()['role'] ?? '') === 'admin') redirect('admin/dashboard.php');
require_once __DIR__.'/includes/db.php';
$categories=$pdo->query('SELECT category_id,name FROM categories ORDER BY name')->fetchAll();
$packs=$pdo->query('SELECT m.title,m.summary,m.price,c.name AS category_name FROM packs m JOIN categories c ON c.category_id=m.category_id ORDER BY m.pack_id DESC LIMIT 6')->fetchAll();
$pageTitle='Home'; require __DIR__.'/includes/header.php';
?>
<main class="wrap">
<form class="filters" action="pages/materials.php" method="get"><input name="q" aria-label="Search study packs" placeholder="Search study packs" maxlength="150"><select name="category" aria-label="Category"><option value="0">All categories</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select><button>Search</button></form>
<nav aria-label="Categories"><?php foreach($categories as $c): ?><a href="pages/materials.php?category=<?= (int)$c['category_id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?></nav>
<section class="hero"><p>YOUR DIGITAL STUDY HUB</p><h1>Study smarter!</h1><p>Make tonight count with notes, past-year papers and practice tests.</p><a class="btn" href="pages/materials.php">Browse packs</a></section>
<section class="panel section-title"><h2>Free Learning Corner</h2><p>Learning on a budget? Explore RM0 study packs.</p><a class="btn" href="pages/materials.php?free=1">View free packs</a></section>
<h2 class="section-title">Popular study packs</h2><p class="muted">Catalogue preview · latest packs shown until popularity tracking is integrated.</p><div class="grid pack-grid"><?php foreach($packs as $p): ?><article class="tile pack-card"><div><p class="meta"><?= e($p['category_name']) ?></p><h2><?= e($p['title']) ?></h2><p><?= e($p['summary']) ?></p></div><div class="card-footer"><strong><?= (float)$p['price']===0.0?'Free':'RM '.number_format((float)$p['price'],2) ?></strong><?php if ((float)$p['price']===0.0 && !isLoggedIn()): ?><a class="btn" href="register.php">Register to download</a><?php else: ?><button disabled><?= (float)$p['price']===0.0?'Download':'Add to cart' ?></button><?php endif; ?></div></article><?php endforeach; ?></div>
<div class="panel info-strip"><span>Instant download</span><span>Easy payment</span><span>Free learning packs</span><span>Receipt by email</span></div><p class="muted">Cart, payment, receipt and download services are awaiting integration.</p></main>
<?php require __DIR__.'/includes/footer.php'; ?>
