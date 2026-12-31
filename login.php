<?php
require __DIR__ . '/app/bootstrap.php';
if (current_user($pdo)) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $query = $pdo->prepare('SELECT id, password_hash, account_status FROM users WHERE email = ? LIMIT 1');
    $query->execute([$email]);
    $account = $query->fetch();
    if ($account && $account['account_status'] !== 'suspended' && password_verify($password, $account['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$account['id'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Email or password was not accepted.';
}
page_start('Log in');
?>
<section class="form-card narrow">
  <p class="eyebrow">Welcome back</p><h1>Log in</h1>
  <?php if ($error !== ''): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" autocomplete="username" required></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button" type="submit">Log in</button>
  </form>
  <p class="small"><a href="reset-password.php">Reset password</a></p>
  <p class="small">New to Rishtaywaali? <a href="register.php">Create an account</a></p>
</section>
<?php page_end(); ?>
