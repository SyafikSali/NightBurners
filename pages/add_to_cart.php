<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Your session expired. Please go back, refresh the page and try again.');
}

$packId = filter_input(INPUT_POST, 'pack_id', FILTER_VALIDATE_INT);
if (!$packId || $packId < 1) {
    $_SESSION['cart_message'] = ['type' => 'error', 'text' => 'Please select a valid study pack.'];
    redirect('pages/materials.php');
}

try {
    $packStmt = $pdo->prepare('SELECT pack_id, title, price FROM packs WHERE pack_id = :pack_id LIMIT 1');
    $packStmt->execute([':pack_id' => $packId]);
    $pack = $packStmt->fetch();

    if (!$pack) {
        throw new RuntimeException('That study pack could not be found.');
    }
    if ((float) $pack['price'] <= 0) {
        throw new RuntimeException('Free packs are available through the Free Learning Corner, not the shopping cart.');
    }

    addPackToCart($pdo, $packId);
    $_SESSION['cart_message'] = [
        'type' => 'success',
        'text' => $pack['title'] . ' was added to your cart.'
    ];
} catch (Throwable $e) {
    $_SESSION['cart_message'] = [
        'type' => 'error',
        'text' => $e instanceof RuntimeException ? $e->getMessage() : 'Unable to add this pack right now.'
    ];
}

$returnTo = 'pages/materials.php';
$query = [];
if (isset($_POST['return_q']) && trim((string) $_POST['return_q']) !== '') {
    $query['q'] = trim((string) $_POST['return_q']);
}
if (isset($_POST['return_category']) && (int) $_POST['return_category'] > 0) {
    $query['category'] = (int) $_POST['return_category'];
}
if (($_POST['return_free'] ?? '') === '1') {
    $query['free'] = '1';
}
if ($query) {
    $returnTo .= '?' . http_build_query($query);
}
redirect($returnTo);
