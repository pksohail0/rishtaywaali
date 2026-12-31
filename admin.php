<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if ($user['role'] !== 'admin') {
    http_response_code(403);
    exit('Administrator access required.');
}
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string)($_POST['action'] ?? 'activate_subscription');
    if ($action === 'set_verification') {
        $memberId = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT) ?: 0;
        $verification = (string)($_POST['verification_status'] ?? '');
        if ($memberId > 0 && in_array($verification, ['unverified','verified'], true)) {
            $set = $pdo->prepare("UPDATE member_profiles mp JOIN users u ON u.id=mp.user_id SET mp.verification_status=? WHERE mp.user_id=? AND u.role='member'");
            $set->execute([$verification, $memberId]);
            $audit = $pdo->prepare('INSERT INTO admin_audit_log (actor_user_id, action, target_type, target_id, details) VALUES (?, \'set_profile_verification\', \'member_profile\', ?, ?)');
            $audit->execute([(int)$user['id'], $memberId, 'Manual verification status=' . $verification]);
            $notice = 'Member verification status updated.';
        } else {
            $notice = 'Choose a valid member and verification status.';
        }
    } else {
    $subscriptionId = filter_input(INPUT_POST, 'subscription_id', FILTER_VALIDATE_INT) ?: 0;
    $reference = trim((string)($_POST['reference'] ?? ''));
    if ($subscriptionId < 1) {
        $notice = 'Select a valid subscription.';
    } else {
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare(
                "SELECT s.id, s.user_id, s.status, s.plan_code, p.monthly_price_pkr
                 FROM subscriptions s JOIN plans p ON p.code=s.plan_code
                 WHERE s.id=? FOR UPDATE"
            );
            $q->execute([$subscriptionId]);
            $sub = $q->fetch();
            if (!$sub || $sub['status'] !== 'pending_payment') {
                throw new RuntimeException('This subscription is no longer awaiting payment.');
            }
            $start = gmdate('Y-m-d H:i:s');
            $end = gmdate('Y-m-d H:i:s', strtotime('+1 month'));
            $update = $pdo->prepare("UPDATE subscriptions SET status='expired' WHERE user_id=? AND status='active'");
            $update->execute([(int)$sub['user_id']]);
            $activate = $pdo->prepare("UPDATE subscriptions SET status='active', starts_at=?, ends_at=? WHERE id=?");
            $activate->execute([$start, $end, $subscriptionId]);
            $payment = $pdo->prepare(
                "INSERT INTO payments (subscription_id, amount_pkr, payment_method, payment_reference, status, confirmed_by, confirmed_at)
                 VALUES (?, ?, 'manual', ?, 'confirmed', ?, UTC_TIMESTAMP())"
            );
            $payment->execute([$subscriptionId, $sub['monthly_price_pkr'], $reference ?: null, (int)$user['id']]);
            $account = $pdo->prepare("UPDATE users SET account_status='active' WHERE id=? AND account_status<>'suspended'");
            $account->execute([(int)$sub['user_id']]);
            $approve = $pdo->prepare("UPDATE partner_accounts SET approval_status='approved', approved_at=UTC_TIMESTAMP() WHERE user_id=? AND approval_status='pending'");
            $approve->execute([(int)$sub['user_id']]);
            $audit = $pdo->prepare("INSERT INTO admin_audit_log (actor_user_id, action, target_type, target_id, details) VALUES (?, 'activate_subscription', 'subscription', ?, ?)");
            $audit->execute([(int)$user['id'], $subscriptionId, 'Manually confirmed payment; reference=' . ($reference ?: 'not supplied')]);
            $pdo->commit();
            $notice = 'Payment recorded and subscription activated for one month.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $notice = $exception instanceof RuntimeException ? $exception->getMessage() : 'The activation could not be completed.';
            if (!$exception instanceof RuntimeException) {
                error_log('Rishtaywaali admin activation error: ' . $exception->getMessage());
            }
        }
    }
    }
}
$pending = $pdo->query(
    "SELECT s.id AS subscription_id, u.email, u.role, p.title, p.monthly_price_pkr, s.created_at, pa.business_name, pa.approval_status
     FROM subscriptions s JOIN users u ON u.id=s.user_id JOIN plans p ON p.code=s.plan_code
     LEFT JOIN partner_accounts pa ON pa.user_id=u.id
     WHERE s.status='pending_payment' ORDER BY s.created_at ASC"
)->fetchAll();
$unverifiedMembers = $pdo->query("SELECT mp.user_id, mp.display_name, u.email, mp.verification_status FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE u.role='member' ORDER BY mp.updated_at DESC LIMIT 100")->fetchAll();
page_start('Admin', $user);
?>
<section class="section">
  <p class="eyebrow">Administration</p><h1>Pending payment approvals</h1>
  <p><a href="dashboard.php">← Back to dashboard</a> · <a href="admin-reset.php">Reset administrator password</a></p>
  <p><a class="button secondary" href="admin-moderation.php">Review pending profiles</a> <a class="button secondary" href="admin-photo-review.php">Review pending profile photos</a> <a class="button secondary" href="admin-reports.php">Review reports</a> <a class="button secondary" href="admin-chat-review.php">Review held chat messages</a></p>
  <div class="notice">Confirm that payment was received before activating an account. Activation lasts one month from now.</div>
  <?php if ($notice !== ''): ?><div class="success"><?= e($notice) ?></div><?php endif; ?>
  <h2>Member profile verification</h2>
  <div class="notice">Mark a profile verified only after completing Rishtaywaali’s identity-check procedure. The current MVP does not collect verification documents or perform identity checks itself.</div>
  <div class="cards">
    <?php foreach ($unverifiedMembers as $member): ?><article class="card"><h3><?= e($member['display_name']) ?></h3><p><?= e($member['email']) ?> · <?= e($member['verification_status']) ?></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="set_verification"><input type="hidden" name="member_id" value="<?= (int)$member['user_id'] ?>">
        <label>Verification status<select name="verification_status"><option value="unverified" <?= $member['verification_status']==='unverified'?'selected':'' ?>>Unverified</option><option value="verified" <?= $member['verification_status']==='verified'?'selected':'' ?>>Verified</option></select></label>
        <button class="button" type="submit">Save status</button>
      </form></article><?php endforeach; ?>
  </div>
  <?php if (!$pending): ?><p>No pending subscriptions.</p><?php endif; ?>
  <div class="cards">
    <?php foreach ($pending as $row): ?>
      <article class="card">
        <h2><?= e($row['title']) ?> — Rs. <?= number_format((float)$row['monthly_price_pkr']) ?></h2>
        <p><?= e($row['email']) ?> · <?= e($row['role']) ?></p>
        <?php if ($row['business_name']): ?><p><?= e($row['business_name']) ?> · partner approval <?= e($row['approval_status']) ?></p><?php endif; ?>
        <p class="small muted">Requested <?= e((string)$row['created_at']) ?> UTC</p>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="subscription_id" value="<?= (int)$row['subscription_id'] ?>">
          <label>Payment reference (optional)<input name="reference" maxlength="190"></label>
          <button class="button" type="submit">Confirm received payment &amp; activate</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php page_end(); ?>
