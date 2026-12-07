<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectByRole();
}

const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 15;

function isLockedOut(PDO $pdo, string $email): bool
{
    $stmt = $pdo->prepare('SELECT success, attempted_at, UNIX_TIMESTAMP(attempted_at) AS ts FROM login_attempts WHERE email = ? ORDER BY attempt_id DESC LIMIT 5');
    $stmt->execute([$email]);
    $rows = $stmt->fetchAll();
    if (count($rows) < 5) return false;
    foreach ($rows as $row) { if ((int)$row['success'] === 1) return false; }
    return (int)$rows[0]['ts'] + LOCK_MINUTES * 60 > time();
}

function logAttempt(PDO $pdo, string $email, string $ip, int $success): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO login_attempts (email, ip_address, success, attempted_at)
         VALUES (:email, :ip, :success, NOW())'
    );
    $stmt->execute([
        ':email'   => substr($email, 0, 150),
        ':ip'      => substr($ip, 0, 45),
        ':success' => $success,
    ]);
}

$error = '';
$info  = '';
$email = '';

if (!empty($_SESSION['timed_out'])) {
    $info = 'Your session expired. Please log in again.';
    unset($_SESSION['timed_out']);
}
if (isset($_GET['registered'])) {
    $info = 'Registration successful. Please log in.';
}
if (isset($_GET['loggedout'])) {
    $info = 'You have been logged out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {
        try {
            if (isLockedOut($pdo, $email)) {
                $error = 'Invalid email or password, or temporarily unavailable. Please try again later.';
            } else {
                $stmt = $pdo->prepare(
                    'SELECT user_id, full_name AS name, email, password_hash, role
                     FROM users WHERE email = :email LIMIT 1'
                );
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();

                $hash = $user ? $user['password_hash'] : password_hash('dummy-password', PASSWORD_DEFAULT);
                $ok   = password_verify($password, $hash) && $user && in_array($user['role'], ['member', 'admin'], true);

                if ($ok) {
                    logAttempt($pdo, $email, $ip, 1);
                    loginUser($user);

                    // TODO-P4: merge session cart into DB here.

                    redirectByRole();
                } else {
                    logAttempt($pdo, $email, $ip, 0);
                    $error = 'Invalid email or password, or temporarily unavailable. Please try again later.';
                }
            }
        } catch (PDOException $ex) {
            error_log('Login error: ' . $ex->getMessage());
            $error = 'Something went wrong. Please try again later.';
        }
    }
}
?>
<?php $pageTitle = 'Login'; require __DIR__ . '/includes/header.php'; ?>
<main class="wrap auth-layout">
<aside class="panel benefits"><p class="muted">NIGHTBURNERS</p><h1>Make tonight count.</h1><h2>Why register?</h2><p>Access free learning resources, purchase study packs and receive receipts by email.</p><p>Keep your learning resources in one account.</p></aside><section>
<div class="box panel auth-box"><nav class="auth-tabs"><a href="login.php">Login</a><a href="register.php">Register</a></nav>
    <h1>Login</h1>

    <?php if ($info): ?><div class="alert info"><?= e($info) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="login.php">
        <?= csrfField() ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" value="<?= e($email) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>

        <button type="submit">Login</button>
    </form>
    <p class="link">New here? <a href="register.php">Register</a></p>
</div>
</section></main>
<?php require __DIR__ . "/includes/footer.php"; ?>
