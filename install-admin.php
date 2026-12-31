<?php
require __DIR__ . '/app/bootstrap.php';
$setupKeyHash = (string)($privateConfig['setup_key_sha256'] ?? '');
$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$message = '';
if ($adminCount > 0) {
    http_response_code(404);
    exit('Administrator setup is already complete.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $setupKey = (string)($_POST['setup_key'] ?? '');
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if ($setupKeyHash === '' || !hash_equals($setupKeyHash, hash('sha256', $setupKey))) {
        $message = 'Setup key was not accepted.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 16) {
        $message = 'Enter a valid email and a password with at least 16 characters.';
    } else {
        $create = $pdo->prepare("INSERT INTO users (email, password_hash, role, account_status) VALUES (?, ?, 'admin', 'active')");
        $create->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int)$pdo->lastInsertId();
        $audit = $pdo->prepare("INSERT INTO admin_audit_log (actor_user_id, action, target_type, target_id, details) VALUES (?, 'create_first_admin', 'user', ?, 'Initial administrator bootstrap')");
        $audit->execute([$id, $id]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        header('Location: admin.php');
        exit;
    }
}
page_start('Initial administrator setup');
?>
<section class="form-card narrow">
  <p class="eyebrow">One-time setup</p><h1>Create Rishtaywaali administrator</h1>
  <p class="notice">This page locks itself after the first administrator is created. Delete install-admin.php from public_html immediately afterward.</p>
  <?php if ($message !== ''): ?><div class="alert"><?= e($message) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>One-time setup key<input name="setup_key" type="password" required></label>
    <label>Administrator email<input type="email" name="email" required></label>
    <label>Password <span class="small muted">(16 characters minimum)</span><input type="password" name="password" minlength="16" required></label>
    <button class="button" type="submit">Create administrator</button>
  </form>
</section>
<?php page_end(); ?>
