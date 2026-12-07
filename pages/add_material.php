<?php
require_once __DIR__ . '/..' . '/includes/auth.php';
requireRole('admin');
http_response_code(503);
$pageTitle = 'Add study pack';
require __DIR__ . '/..' . '/includes/header.php';
?>
<main class="wrap"><section class="panel"><h1><?= e($pageTitle) ?></h1><p>This feature is awaiting the assigned teammate's secure implementation.</p><a href="/index.php">Return to NightBurners</a></section></main>
<?php require __DIR__ . '/..' . '/includes/footer.php'; ?>
