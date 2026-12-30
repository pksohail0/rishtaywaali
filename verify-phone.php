<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if (!phone_verification_enabled()) {
    header('Location: edit-profile.php');
    exit;
}
if ($user['role'] !== 'member') {
    http_response_code(403);
    exit('Only members can verify a profile phone number.');
}
$error = '';
$success = isset($_GET['sent']) ? 'A verification code was sent if SMS delivery is configured.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $code = (string)($_POST['code'] ?? '');
    $q = $pdo->prepare('SELECT phone_otp_hash, phone_otp_expires_at, phone_otp_attempts FROM member_profiles WHERE user_id=?');
    $q->execute([(int)$user['id']]);
    $profile = $q->fetch();
    if (!$profile || empty($profile['phone_otp_hash']) || empty($profile['phone_otp_expires_at']) || strtotime((string)$profile['phone_otp_expires_at'] . ' UTC') <= time()) {
        $error = 'That code expired. Request a new code.';
    } elseif ((int)$profile['phone_otp_attempts'] >= 5) {
        $error = 'Too many attempts. Request a new code.';
    } elseif (!preg_match('/^[0-9]{6}$/', $code) || !password_verify($code, (string)$profile['phone_otp_hash'])) {
        $attempt = $pdo->prepare('UPDATE member_profiles SET phone_otp_attempts=phone_otp_attempts+1 WHERE user_id=?');
        $attempt->execute([(int)$user['id']]);
        $error = 'That code is not correct.';
    } else {
        $verify = $pdo->prepare('UPDATE member_profiles SET phone_verified_at=UTC_TIMESTAMP(), phone_otp_hash=NULL, phone_otp_expires_at=NULL, phone_otp_attempts=0 WHERE user_id=?');
        $verify->execute([(int)$user['id']]);
        header('Location: edit-profile.php?phone_verified=1');
        exit;
    }
}
page_start('Verify phone', $user);
?>
<section class="form-card narrow"><p class="eyebrow">Account security</p><h1>Verify phone</h1>
<?php if ($success !== ''): ?><div class="notice"><?= e($success) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><label>Six-digit code<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label><button class="button" type="submit">Verify phone</button></form>
<p><a href="edit-profile.php">Back to profile settings</a></p></section>
<?php page_end(); ?>
