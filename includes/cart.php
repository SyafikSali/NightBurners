<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Return the number of distinct packs currently in the cart. */
function cartItemCount(PDO $pdo): int
{
    $user = currentUser();

    if ($user && $user['role'] === 'member') {
        $stmt = $pdo->prepare(
            'SELECT COUNT(ci.cart_item_id)
             FROM cart c
             LEFT JOIN cart_item ci ON ci.cart_id = c.cart_id
             WHERE c.user_id = :user_id'
        );
        $stmt->execute([':user_id' => $user['id']]);
        return (int) $stmt->fetchColumn();
    }

    $guestCart = $_SESSION['guest_cart'] ?? [];
    return is_array($guestCart) ? count(array_unique(array_map('intval', $guestCart))) : 0;
}

/** Add one paid pack to the current user's cart or the guest session cart. */
function addPackToCart(PDO $pdo, int $packId): void
{
    $user = currentUser();

    if ($user && $user['role'] === 'admin') {
        throw new RuntimeException('Admin accounts cannot add packs to a shopping cart.');
    }

    if (!$user) {
        if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
            $_SESSION['guest_cart'] = [];
        }
        if (!in_array($packId, array_map('intval', $_SESSION['guest_cart']), true)) {
            $_SESSION['guest_cart'][] = $packId;
        }
        return;
    }

    $pdo->beginTransaction();
    try {
        $cartStmt = $pdo->prepare('SELECT cart_id FROM cart WHERE user_id = :user_id LIMIT 1');
        $cartStmt->execute([':user_id' => $user['id']]);
        $cartId = $cartStmt->fetchColumn();

        if (!$cartId) {
            $insertCart = $pdo->prepare('INSERT INTO cart (user_id) VALUES (:user_id)');
            $insertCart->execute([':user_id' => $user['id']]);
            $cartId = (int) $pdo->lastInsertId();
        }

        // The unique (cart_id, pack_id) key prevents duplicate entries.
        $itemStmt = $pdo->prepare(
            'INSERT IGNORE INTO cart_item (cart_id, pack_id) VALUES (:cart_id, :pack_id)'
        );
        $itemStmt->execute([':cart_id' => $cartId, ':pack_id' => $packId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
