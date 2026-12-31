<?php
require __DIR__ . '/app/bootstrap.php';
if (current_user($pdo)) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
$selectedPlan = (string)($_POST['plan'] ?? $_GET['plan'] ?? 'member');
$validPlans = ['member', 'partner_1', 'partner_2', 'partner_3'];
if (!in_array($selectedPlan, $validPlans, true)) {
    $selectedPlan = 'member';
}
$plans = $pdo->query('SELECT code, title, account_type, monthly_price_pkr FROM plans WHERE active = 1 ORDER BY account_type, code')->fetchAll();
$planMap = [];
foreach ($plans as $plan) {
    $planMap[$plan['code']] = $plan;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $role = $selectedPlan === 'member' ? 'member' : 'partner';
    $businessName = trim((string)($_POST['business_name'] ?? ''));
    $displayName = trim((string)($_POST['display_name'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 12) {
        $error = 'Use a password with at least 12 characters.';
    } elseif ($role === 'member' && $displayName === '') {
        $error = 'Enter the member name for this profile.';
    } elseif ($role === 'partner' && $businessName === '') {
        $error = 'Enter the name of your matrimonial service.';
    } elseif (!isset($planMap[$selectedPlan])) {
        $error = 'The selected plan is not available.';
    } else {
        try {
            $pdo->beginTransaction();
            $userStatus = $role === 'partner' ? 'pending' : 'active';
            $create = $pdo->prepare('INSERT INTO users (email, password_hash, role, account_status) VALUES (?, ?, ?, ?)');
            $create->execute([$email, password_hash($password, PASSWORD_DEFAULT), $role, $userStatus]);
            $userId = (int)$pdo->lastInsertId();
            if ($role === 'member') {
                $profile = $pdo->prepare('INSERT INTO member_profiles (user_id, display_name) VALUES (?, ?)');
                $profile->execute([$userId, $displayName]);
            } else {
                $level = (int)substr($selectedPlan, -1);
                $partner = $pdo->prepare('INSERT INTO partner_accounts (user_id, business_name, requested_level) VALUES (?, ?, ?)');
                $partner->execute([$userId, $businessName, $level]);
            }
            $subscription = $pdo->prepare("INSERT INTO subscriptions (user_id, plan_code, status) VALUES (?, ?, 'pending_payment')");
            $subscription->execute([$userId, $selectedPlan]);
            $pdo->commit();
            send_account_verification_email($pdo, $userId, $email);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            header('Location: dashboard.php?registered=1&verify_email=1');
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $exception->getCode() === '23000'
                ? 'An account already uses that email address.'
                : 'Registration could not be completed. Please try again.';
            error_log('Rishtaywaali registration error: ' . $exception->getMessage());
        }
    }
}

page_start('Create an account');
?>
<section class="form-card narrow">
  <p class="eyebrow">Create your account</p><h1>Join Rishtaywaali</h1>
  <p class="muted">Monthly fee: Rs. <?= number_format((float)($planMap[$selectedPlan]['monthly_price_pkr'] ?? 0)) ?>. Payment activation is currently handled by Rishtaywaali staff.</p>
  <?php if ($error !== ''): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <label>Plan
      <select name="plan" id="plan" onchange="document.getElementById('member-fields').hidden=this.value!=='member';document.getElementById('partner-fields').hidden=this.value==='member';">
        <?php foreach ($plans as $plan): ?>
          <option value="<?= e($plan['code']) ?>" <?= $selectedPlan === $plan['code'] ? 'selected' : '' ?>><?= e($plan['title']) ?> — Rs. <?= number_format((float)$plan['monthly_price_pkr']) ?>/month</option>
        <?php endforeach; ?>
      </select>
    </label>
    <div id="member-fields" <?= $selectedPlan === 'member' ? '' : 'hidden' ?>>
      <label>Member name<input name="display_name" maxlength="120" value="<?= e((string)($_POST['display_name'] ?? '')) ?>"></label>
    </div>
    <div id="partner-fields" <?= $selectedPlan !== 'member' ? '' : 'hidden' ?>>
      <label>Service / business name<input name="business_name" maxlength="180" value="<?= e((string)($_POST['business_name'] ?? '')) ?>"></label>
      <p class="small muted">Partner accounts require Rishtaywaali approval before profile access.</p>
    </div>
    <label>Email<input type="email" name="email" autocomplete="email" required value="<?= e((string)($_POST['email'] ?? '')) ?>"></label>
    <label>Password <span class="small muted">(12 characters minimum)</span><input type="password" name="password" autocomplete="new-password" minlength="12" required></label>
    <button class="button" type="submit">Create account</button>
  </form>
  <p class="small">Already registered? <a href="login.php">Log in</a></p>
</section>
<?php page_end(); ?>
