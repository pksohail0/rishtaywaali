<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
$q = $pdo->prepare('SELECT email, email_verified_at, email_verification_sent_at FROM users WHERE id=?');
$q->execute([(int)$user['id']]);
$account = $q->fetch();
$message = '';
if ($account['email_verified_at']) {
    $message = 'Your email is already verified.';
} elseif ($account['email_verification_sent_at'] && strtotime((string)$account['email_verification_sent_at'] . ' UTC') > time() - 60) {
    $message = 'Please wait one minute before requesting another link.';
} elseif (send_account_verification_email($pdo, (int)$user['id'], (string)$account['email'])) {
    $message = 'A new verification email was sent if mail delivery is configured.';
} else {
    $message = 'Email delivery is not configured or could not send the message. Your account remains unverified.';
}
page_start('Resend email verification', $user);
?>
<section class="form-card narrow"><h1>Email verification</h1><div class="notice"><?= e($message) ?></div><a class="button" href="dashboard.php">Return to dashboard</a></section>
<?php page_end(); ?>
