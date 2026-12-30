<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/homepage-previews.php';
$user = current_user($pdo);
$plans = $pdo->query('SELECT code, title, monthly_price_pkr, access_level FROM plans WHERE active = 1 ORDER BY account_type, access_level')->fetchAll();
page_start('Meet with intention', $user);
?>
<section class="hero">
  <div>
    <p class="eyebrow">A more thoughtful way to meet</p>
    <h1>Find someone to build a life <em>with.</em></h1>
    <p class="lead">Meaningful introductions grounded in shared values. Meet people who are ready for a relationship with purpose.</p>
    <a class="button" href="<?= $user ? 'dashboard.php' : 'register.php' ?>"><?= $user ? 'Open your dashboard' : 'Create your profile' ?> →</a>
    <p class="small muted">Profile sharing with partners is controlled by each member's sharing choice.</p>
  </div>
  <div class="hero-art"><div class="art-note">Thoughtful introductions<br><strong>Rooted in what matters</strong></div></div>
</section>
<?php require __DIR__ . '/app/homepage-preview-section.php'; ?>
<section id="plans" class="section">
  <p class="eyebrow">Monthly plans</p><h2>Choose how you join Amanah</h2>
  <p class="muted">Payments are confirmed by Amanah staff in this MVP. Online payment processing is not connected.</p>
  <div class="cards">
    <?php foreach ($plans as $plan): ?>
      <article class="card">
        <p class="eyebrow"><?= e($plan['title']) ?></p>
        <h3>Rs. <?= number_format((float)$plan['monthly_price_pkr']) ?><small> / month</small></h3>
        <?php if ($plan['code'] === 'member'): ?>
          <p>Create and manage your member profile. Choose whether partner accounts may view it.</p>
        <?php elseif ((int)$plan['access_level'] === 1): ?>
          <p>Partner account and billing access. No member profile access.</p>
        <?php elseif ((int)$plan['access_level'] === 2): ?>
          <p>View eligible profiles. Messaging and direct contact details are not available.</p>
        <?php else: ?>
          <p>Full access to eligible client profile details. Messaging is not included in this first package.</p>
        <?php endif; ?>
        <a class="button secondary" href="register.php?plan=<?= e($plan['code']) ?>">Select plan</a>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<section class="section soft"><p class="eyebrow">How it works</p><h2>Start with a thoughtful introduction</h2><div class="steps">
  <div><b>1</b><h3>Share what matters</h3><p>Create a profile that reflects your values and the life you want to build.</p></div>
  <div><b>2</b><h3>Meet with intention</h3><p>Discover profiles according to your plan and approved sharing choices.</p></div>
  <div><b>3</b><h3>Build something real</h3><p>Take the next step when both people and families are ready.</p></div>
</div></section>
<?php page_end(); ?>
