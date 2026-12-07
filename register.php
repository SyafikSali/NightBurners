<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectByRole();
}

const NAME_REGEX = '/^[A-Za-z]+(?: [A-Za-z]+)*$/';
const PASSWORD_REGEX = '/^.{8,128}$/us';

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim((string) ($_POST['name'] ?? ''));
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    $terms    = isset($_POST['terms']);

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        if ($name === '' || strlen($name) > 100 || !preg_match(NAME_REGEX, $name)) {
            $errors['name'] = 'Name must contain letters only.';
        }
        if ($email === '' || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (!preg_match(PASSWORD_REGEX, $password)) {
            $errors['password'] = 'Use 8–128 characters. Spaces are allowed.';
        }
        if ($password !== $confirm) {
            $errors['confirm'] = 'Passwords do not match.';
        }
        if (!$terms) {
            $errors['terms'] = 'You must accept the terms.';
        }

        if (!$errors && !defined('PASSWORD_ARGON2ID')) { $errors[] = 'Registration is temporarily unavailable.'; }
        if (!$errors) {
            try {
                $check = $pdo->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
                $check->execute([':email' => $email]);

                if ($check->fetchColumn()) {
                    $errors['email'] = 'This email is already registered.';
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO users (full_name, email, password_hash, role)
                         VALUES (:name, :email, :password, :role)'
                    );
                    $insert->execute([
                        ':role' => 'member',
                        ':name'     => $name,
                        ':email'    => $email,
                        ':password' => password_hash($password, PASSWORD_ARGON2ID),
                    ]);
                    redirect('login.php?registered=1');
                }
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors['email'] = 'This email is already registered.';
                } else {
                    error_log('Register error: ' . $ex->getMessage());
                    $errors[] = 'Something went wrong. Please try again later.';
                }
            }
        }
    }
}
?>
<?php $pageTitle = 'Register'; require __DIR__ . '/includes/header.php'; ?>
<main class="wrap auth-layout">
<aside class="panel benefits"><p class="muted">NIGHTBURNERS</p><h1>Make tonight count.</h1><h2>Why register?</h2><p>Access free learning resources, purchase study packs and receive receipts by email.</p><p>Keep your learning resources in one account.</p></aside><section>
<div class="box panel auth-box"><nav class="auth-tabs"><a href="login.php">Login</a><a href="register.php">Register</a></nav>
    <h1>Create an account</h1>

    <?php foreach ($errors as $key => $msg): if (is_int($key)): ?>
        <div class="alert"><?= e($msg) ?></div>
    <?php endif; endforeach; ?>

    <form method="post" action="register.php" id="regForm" novalidate>
        <?= csrfField() ?>

        <label for="name">Full name</label>
        <input type="text" id="name" name="name" maxlength="100" value="<?= e($name) ?>" required>
        <div class="err" id="nameErr"><?= e($errors['name'] ?? '') ?></div>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" value="<?= e($email) ?>" required>
        <div class="err" id="emailErr"><?= e($errors['email'] ?? '') ?></div>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="8" maxlength="128" autocomplete="new-password" required>
        <div class="hint">8–128 characters. Spaces are allowed.</div>
        <div class="err" id="passwordErr"><?= e($errors['password'] ?? '') ?></div>

        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="128" autocomplete="new-password" required>
        <div class="err" id="confirmErr"><?= e($errors['confirm'] ?? '') ?></div>

        <label class="check"><input type="checkbox" id="terms" name="terms"> I accept the terms</label>
        <div class="err" id="termsErr"><?= e($errors['terms'] ?? '') ?></div>

        <button type="submit">Register</button>
    </form>
    <p class="link">Already have an account? <a href="login.php">Login</a></p>
</div>

<script>
const nameRe  = /^[A-Za-z]+(?: [A-Za-z]+)*$/;
const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const passRe = /^.{8,128}$/su;

const form = document.getElementById('regForm');
const fields = {
    name:     { el: document.getElementById('name'),     err: document.getElementById('nameErr'),
                test: v => nameRe.test(v.trim()),  msg: 'Name must contain letters only.' },
    email:    { el: document.getElementById('email'),    err: document.getElementById('emailErr'),
                test: v => emailRe.test(v.trim()), msg: 'Please enter a valid email address.' },
    password: { el: document.getElementById('password'), err: document.getElementById('passwordErr'),
                test: v => passRe.test(v), msg: 'Use 8–128 characters. Spaces are allowed.' },
    confirm:  { el: document.getElementById('confirm_password'), err: document.getElementById('confirmErr'),
                test: v => v === document.getElementById('password').value, msg: 'Passwords do not match.' }
};

function check(f) {
    const ok = f.test(f.el.value);
    f.err.textContent = ok ? '' : f.msg;
    return ok;
}

Object.values(fields).forEach(f => f.el.addEventListener('input', () => check(f)));

form.addEventListener('submit', event => {
    let allOk = true;
    Object.values(fields).forEach(f => { if (!check(f)) allOk = false; });
    if (!document.getElementById('terms').checked) {
        document.getElementById('termsErr').textContent = 'You must accept the terms.';
        allOk = false;
    }
    if (!allOk) event.preventDefault();
});
</script>
</section></main>
<?php require __DIR__ . "/includes/footer.php"; ?>
