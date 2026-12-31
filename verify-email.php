<?php
require __DIR__ . '/app/bootstrap.php';
$token = (string)($_GET['token'] ?? '');
$message = 'This verification link is invalid or has expired. Request a new one from your dashboard.';
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $verify = $pdo->prepare('UPDATE users SET email_verified_at=UTC_TIMESTAMP(), email_verification_token_hash=NULL, email_verification_expires_at=NULL WHERE email_verification_token_hash=? AND email_verification_expires_at>UTC_TIMESTAMP() AND email_verified_at IS NULL');
    $verify->execute([hash('sha256', $token)]);
    if ($verify->rowCount() === 1) $message = 'Email verified. You can continue to your Rishtaywaali dashboard.';
}
$user = current_user($pdo);
page_start('Email verification', $user);
?>
<section class="form-card narrow"><p class="eyebrow">Account security</p><h1>Email verification</h1><div class="notice"><?= e($message) ?></div><a class="button" href="<?= $user ? 'dashboard.php' : 'login.php' ?>">Continue</a></section>
<?php page_end(); ?>
