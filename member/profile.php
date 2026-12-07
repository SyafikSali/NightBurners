<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('member');
require_once __DIR__ . '/../includes/db.php';
$id = currentUser()['id'];
$stmt = $pdo->prepare('SELECT full_name, email FROM users WHERE user_id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) { http_response_code(403); exit('Account unavailable.'); }
$name = $user['full_name']; $email = $user['email']; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) { $error = 'Invalid request. Refresh and try again.'; }
    elseif (strlen($name)>100 || !preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $name)) { $error = 'Enter a valid full name using letters and spaces.'; }
    elseif (strlen($email)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL)) { $error = 'Enter a valid email address.'; }
    else {
        try {
            $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
            $check->execute([$email,$id]);
            if ($check->fetchColumn()) { $error = 'Email is already in use.'; }
            else {
                $update = $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE user_id = ?');
                $update->execute([$name,$email,$id]);
                $_SESSION['name'] = $name;
                $_SESSION['profile_saved'] = true;
                redirect('member/profile.php');
            }
        } catch (PDOException $ex) { error_log('Profile update failed: '.$ex->getCode()); $error = 'Unable to save profile. Please try again.'; }
    }
}
$saved = !empty($_SESSION['profile_saved']); unset($_SESSION['profile_saved']);
$pageTitle = 'Edit profile'; require __DIR__ . '/../includes/header.php';
?>
<main class="wrap layout"><aside class="sidebar"><a href="dashboard.php">Dashboard</a><a href="profile.php">Edit profile</a></aside><section class="panel"><p class="muted">MY ACCOUNT</p><h1>Personal information</h1><p>Registered member</p><?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?><?php if ($saved): ?><p class="notice success" role="status">Profile saved successfully.</p><?php endif; ?><form method="post"><?= csrfField() ?><label for="name">Full name</label><input id="name" name="name" value="<?= e($name) ?>" maxlength="100" pattern="[A-Za-z]+( [A-Za-z]+)*" required><label for="email">Email address</label><input id="email" name="email" type="email" value="<?= e($email) ?>" maxlength="120" required><button type="submit">Save changes</button></form></section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
