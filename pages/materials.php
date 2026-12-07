<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
$isAdmin = (currentUser()['role'] ?? '') === 'admin';
$isMember = (currentUser()['role'] ?? '') === 'member';
$freeOnly = ($_GET['free'] ?? '') === '1';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/cart.php';

$cartCount = cartItemCount($pdo);
$cartMessage = $_SESSION['cart_message'] ?? null;
unset($_SESSION['cart_message']);

$selectedCategory = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$searchQuery = trim((string) ($_GET['q'] ?? ''));

$categories = [];
$materials = [];
$errorMessage = '';

try {
    $catStmt = $pdo->query('SELECT category_id, name FROM categories ORDER BY name ASC');
    $categories = $catStmt->fetchAll();

    $sql = 'SELECT
                m.pack_id,
                m.created_by,
                m.category_id,
                m.title,
                m.course_code,
                m.summary,
                m.price,
                m.file_path,
                m.created_at,
                c.name AS category_name
            FROM packs m
            LEFT JOIN categories c ON c.category_id = m.category_id
            WHERE 1=1';

    $params = [];
    if ($freeOnly) { $sql .= ' AND m.price = 0'; }

    if ($selectedCategory > 0) {
        $sql .= ' AND m.category_id = :category_id';
        $params[':category_id'] = $selectedCategory;
    }

    if ($searchQuery !== '') {
        $sql .= ' AND (m.title LIKE :q_title OR m.course_code LIKE :q_code OR m.summary LIKE :q_desc)';
        $likeTerm = '%' . $searchQuery . '%';
        $params[':q_title'] = $likeTerm;
        $params[':q_code']  = $likeTerm;
        $params[':q_desc']  = $likeTerm;
    }

    $sql .= ' ORDER BY m.pack_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materials = $stmt->fetchAll();
} catch (PDOException $e) {
    $errorMessage = 'Unable to load study materials right now.';
}
?>
<?php $pageTitle = $freeOnly ? 'Free Learning Corner' : 'Study packs'; require __DIR__ . '/../includes/header.php'; ?>
<main class="wrap catalogue">
    <div class="topbar">
        <h1><?= e($pageTitle) ?></h1>
        <div>
            <a class="btn btn-secondary" href="../index.php">Home</a>
            <?php if ($isAdmin): ?><a class="btn" href="add_material.php">+ Add study pack</a><?php endif; ?>
        </div>
    </div>

    <?php if (is_array($cartMessage)): ?>
        <div class="alert-<?= ($cartMessage['type'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status"><?= e((string) ($cartMessage['text'] ?? '')) ?></div>
    <?php endif; ?>

    <form class="filters panel" method="get" action="materials.php">
<?php if ($freeOnly): ?><input type="hidden" name="free" value="1"><?php endif; ?>
        <input
            type="text"
            name="q"
            placeholder="Search title, course code, notes..."
            value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
        >
        <select name="category">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <?php $catId = (int) $cat['category_id']; ?>
                <option value="<?= $catId ?>" <?= $selectedCategory === $catId ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Filter</button>
        <?php if ($selectedCategory > 0 || $searchQuery !== ''): ?>
            <a class="btn btn-secondary" href="materials.php<?= $freeOnly ? '?free=1' : '' ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($errorMessage !== ''): ?>
        <div class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (empty($materials)): ?>
        <p>No study materials matched your filter.</p>
    <?php else: ?>
        <div class="grid pack-grid">
            <?php foreach ($materials as $item): ?>
                <?php
                    $priceVal = (float) ($item['price'] ?? 0);
                    $downloadHref = '../download.php?id=' . (int) $item['pack_id'];
                ?>
                <article class="panel pack-card">
                    <div>
                        <div class="meta">
                            <strong><?= htmlspecialchars((string) $item['course_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($item['category_name'])): ?>
                                &bull; <?= htmlspecialchars((string) $item['category_name'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </div>
                        <h2 class="title"><?= htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="desc"><?= nl2br(htmlspecialchars((string) ($item['summary'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
                    </div>

                    <div class="card-footer">
                        <?php if ($priceVal <= 0): ?>
                            <span class="price free">Free</span>
                        <?php else: ?>
                            <span class="price">RM <?= number_format($priceVal, 2) ?></span>
                        <?php endif; ?>

                        <?php if ($isAdmin): ?>
                            <span class="muted">Catalogue preview</span>
                        <?php elseif ($priceVal > 0): ?>
                            <form method="post" action="add_to_cart.php" class="cart-add-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="pack_id" value="<?= (int) $item['pack_id'] ?>">
                                <input type="hidden" name="return_q" value="<?= e($searchQuery) ?>">
                                <input type="hidden" name="return_category" value="<?= $selectedCategory ?>">
                                <input type="hidden" name="return_free" value="<?= $freeOnly ? '1' : '0' ?>">
                                <button class="btn btn-primary" type="submit">Add to cart</button>
                            </form>
                        <?php elseif (!$isMember): ?>
                            <a class="btn" href="../login.php">Log in to download</a>
                        <?php elseif (!empty($item['file_path'])): ?>
                            <button disabled>Download PDF</button>
                        <?php else: ?><span class="muted">No file</span><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>