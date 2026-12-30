<?php
require __DIR__ . '/bootstrap.php';

$roleFilter = $adminReset ? "role = 'admin' AND account_status = 'active'"
    : "role IN ('member', 'partner') AND account_status IN ('active', 'pending')";
$resetPath = $adminReset ? '/admin-reset.php' : '/reset-password.php';
$backPath = $adminReset ? '/admin.php' : '/login.php';
$backLabel = $adminReset ? 'Back to Administration' : 'Back to Log in';
$emailLabel = $adminReset ? 'Administrator email' : 'Email';
$minimumLength = $adminReset ? 16 : 12;

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    if (isset($_POST['token'])) {
        $password = (string)($_POST['password'] ?? '');
        if (strlen($password) < $minimumLength || strlen($password) > 72 || str_contains($password, "\0")) {
            $message = "Enter a password between $minimumLength and 72 bytes.";
        } else {
            $update = $pdo->prepare("UPDATE users u JOIN admin_password_resets r ON r.user_id = u.id
                SET u.password_hash = ?, r.expires_at = UTC_TIMESTAMP()
                WHERE r.token_hash = ? AND r.expires_at > UTC_TIMESTAMP()
                  AND $roleFilter");
            $update->execute([password_hash($password, PASSWORD_DEFAULT), hash('sha256', $token)]);
            if ($update->rowCount() > 0) {
                header('Location: /login.php', true, 303);
                exit;
            }
            $message = 'This reset link is invalid or expired. Request a new link.';
        }
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $token = bin2hex(random_bytes(32));
        $issue = $pdo->prepare("INSERT INTO admin_password_resets (user_id, token_hash, requested_at, expires_at)
            SELECT id, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP() + INTERVAL 30 MINUTE
            FROM users WHERE email = ? AND $roleFilter
            ON DUPLICATE KEY UPDATE
                token_hash = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, VALUES(token_hash), token_hash),
                expires_at = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, VALUES(expires_at), expires_at),
                requested_at = IF(requested_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE, VALUES(requested_at), requested_at)");
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $issue->execute([hash('sha256', $token), $email]);
            if ($issue->rowCount() > 0) {
                $url = 'https://rishtaywaali.com' . $resetPath . '?token=' . $token;
                if (!mail($email, 'rishtaywaali password reset', "Open this link within 30 minutes:\n\n$url",
                    'From: rishtaywaali <no-reply@rishtaywaali.com>')) {
                    error_log('rishtaywaali could not send a password reset email.');
                    $clear = $pdo->prepare('DELETE FROM admin_password_resets WHERE token_hash = ?');
                    $clear->execute([hash('sha256', $token)]);
                }
            }
        }
        $token = '';
        $message = 'If this address belongs to an eligible account, check your email for a reset link.';
    }
}

page_start('Reset Password');
?>
<section class="form-card narrow">
  <h1>Reset Password</h1>
  <?php if ($message !== ''): ?><div class="alert"><?= e($message) ?></div><?php endif; ?>
  <form method="post" action="<?= e($resetPath) ?>">
    <?= csrf_field() ?>
    <?php if ($token !== ''): ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <label>New password<input type="password" name="password" autocomplete="new-password" minlength="<?= $minimumLength ?>" required></label>
      <button class="button" type="submit">Set password</button>
    <?php else: ?>
      <label><?= e($emailLabel) ?><input type="email" name="email" autocomplete="email" required></label>
      <button class="button" type="submit">Send reset link</button>
    <?php endif; ?>
  </form>
  <p><a href="<?= e($backPath) ?>"><?= e($backLabel) ?></a></p>
</section>
<?php page_end($brand); ?>
