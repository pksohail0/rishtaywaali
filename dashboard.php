<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
$subscription = $pdo->prepare(
    "SELECT s.id, s.plan_code, s.status, s.starts_at, s.ends_at, p.title, p.monthly_price_pkr
     FROM subscriptions s JOIN plans p ON p.code = s.plan_code
     WHERE s.user_id = ? ORDER BY s.created_at DESC LIMIT 1"
);
$subscription->execute([(int)$user['id']]);
$sub = $subscription->fetch() ?: null;
$partner = null;
if ($user['role'] === 'partner') {
    $q = $pdo->prepare('SELECT business_name, requested_level, approval_status FROM partner_accounts WHERE user_id = ?');
    $q->execute([(int)$user['id']]);
    $partner = $q->fetch() ?: null;
}
$memberCompletion = null;
if ($user['role'] === 'member') {
    $profileQuery = $pdo->prepare('SELECT * FROM member_profiles WHERE user_id=? LIMIT 1');
    $profileQuery->execute([(int)$user['id']]);
    $memberProfile = $profileQuery->fetch() ?: [];
    $photoQuery = $pdo->prepare("SELECT COUNT(*) FROM member_profile_photos WHERE user_id=? AND verification_selfie=0 AND review_status IN ('pending','approved')");
    $photoQuery->execute([(int)$user['id']]);
    $memberCompletion = member_profile_completion($memberProfile, (int)$photoQuery->fetchColumn() > 0);
}
page_start('Dashboard', $user);
?>
<section class="section">
  <p class="eyebrow"><?= e(ucfirst($user['role'])) ?> dashboard</p>
  <h1>Welcome</h1>
  <?php if (isset($_GET['verify_email']) || empty($user['email_verified_at'])): ?><div class="notice">Verify your email to make your profile eligible for sharing. <a href="resend-verification.php">Send a verification email</a>.</div><?php endif; ?>
  <div class="cards two">
    <article class="card">
      <h2>Account</h2>
      <p><strong>Email:</strong> <?= e($user['email']) ?></p>
      <p><strong>Status:</strong> <?= e(ucwords(str_replace('_', ' ', $user['account_status']))) ?></p>
      <?php if ($partner): ?>
        <p><strong>Service:</strong> <?= e($partner['business_name']) ?></p>
        <p><strong>Partner review:</strong> <?= e(ucwords($partner['approval_status'])) ?></p>
      <?php endif; ?>
    </article>
    <article class="card">
      <h2>Monthly plan</h2>
      <?php if ($sub): ?>
        <p><strong><?= e($sub['title']) ?></strong> — Rs. <?= number_format((float)$sub['monthly_price_pkr']) ?>/month</p>
        <p>Status: <?= e(ucwords(str_replace('_', ' ', $sub['status']))) ?></p>
        <?php if ($sub['ends_at']): ?><p>Valid until <?= e((string)$sub['ends_at']) ?> UTC</p><?php endif; ?>
      <?php else: ?><p>No plan request found.</p><?php endif; ?>
      <p class="small muted">Online checkout is not connected. Rishtaywaali staff must confirm payment and activate the plan.</p>
    </article>
  </div>
  <?php if ($user['role'] === 'member'): ?>
    <article class="card">
      <h2>Profile completion: <?= $memberCompletion['percent'] ?>%</h2>
      <p class="small muted"><?= $memberCompletion['filled'] ?> of <?= $memberCompletion['total'] ?> key areas complete</p>
      <div class="meter" role="progressbar" aria-label="Profile completeness" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $memberCompletion['percent'] ?>"><span style="width:<?= $memberCompletion['percent'] ?>%"></span></div>
      <p><a class="button secondary" href="edit-profile.php">Complete / edit my profile</a></p>
    </article>
    <p><a class="button secondary" href="interests.php">Interest inbox</a> <a class="button secondary" href="shortlist.php">Shortlist</a> <a class="button secondary" href="who-viewed-me.php">Who viewed me</a> <a class="button secondary" href="messages.php">Conversations</a></p>
  <?php endif; ?>
  <?php if (can_browse_profiles($pdo, $user)): ?>
    <p><a class="button" href="profiles.php">Browse eligible profiles</a></p>
  <?php elseif ($user['role'] === 'partner' && $partner && (int)$partner['requested_level'] === 1): ?>
    <div class="notice">Level 1 includes partner account and billing access, with no member profile access.</div>
  <?php else: ?>
    <div class="notice">Profile browsing becomes available after the account and monthly payment are approved.</div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
