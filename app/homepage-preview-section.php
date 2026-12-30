<?php
if (!homepage_previews_available($pdo)) {
    return;
}
$genders = ['' => 'All profiles', 'male' => 'Male', 'female' => 'Female'];
$gender = filter_input(INPUT_GET, 'gender') ?? '';
$gender = is_string($gender) && isset($genders[$gender]) ? $gender : '';
$cities = $pdo->query('SELECT LOWER(TRIM(mp.city)) AS value, MIN(TRIM(mp.city)) AS label ' . HOMEPAGE_PROFILE_PREVIEWS
    . " AND hp.show_city = 1 AND TRIM(mp.city) <> '' GROUP BY LOWER(TRIM(mp.city)) ORDER BY label")->fetchAll();
$city = filter_input(INPUT_GET, 'city') ?? '';
$city = is_string($city) && in_array($city, array_column($cities, 'value'), true) ? $city : '';
$where = HOMEPAGE_PROFILE_PREVIEWS;
$params = [];
if ($gender !== '') {
    $where .= ' AND LOWER(TRIM(mp.gender)) = ?';
    $params[] = $gender;
}
if ($city !== '') {
    $where .= ' AND hp.show_city = 1 AND LOWER(TRIM(mp.city)) = ?';
    $params[] = $city;
}
$query = $pdo->prepare('SELECT hp.public_key, mp.display_name ' . $where . ' ORDER BY hp.consent_at DESC, hp.user_id DESC LIMIT 24');
$query->execute($params);
$previews = $query->fetchAll();
?>
<section class="section" id="available-profiles">
  <div class="home-profile-heading">
    <h2>Available profiles</h2>
    <form class="home-profile-filter" action="index.php#available-profiles">
      <fieldset>
        <legend>Filter by gender</legend>
        <?php foreach ($genders as $value => $label): ?>
          <label><input type="radio" name="gender" value="<?= e($value) ?>" <?= $gender === $value ? 'checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <label>City
        <select name="city">
          <option value="">All cities</option>
          <?php foreach ($cities as $option): ?>
            <option value="<?= e($option['value']) ?>" <?= $city === $option['value'] ? 'selected' : '' ?>><?= e($option['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="button secondary" type="submit">Filter</button>
    </form>
  </div>
  <?php if (!$previews): ?><p class="muted">No profiles match these filters.</p><?php endif; ?>
  <div class="home-profile-grid">
    <?php foreach ($previews as $preview): ?>
      <a class="home-profile-card" href="<?= $user ? 'profiles.php' : 'login.php' ?>" <?= $user ? '' : 'data-profile-login aria-haspopup="dialog"' ?>>
        <img src="homepage-photo.php?key=<?= e($preview['public_key']) ?>" alt="" loading="lazy" width="160" height="180">
        <strong><?= e($preview['display_name']) ?></strong>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$user && $previews): ?>
  <dialog id="profile-login-dialog" class="form-card" aria-labelledby="profile-login-title">
    <h2 id="profile-login-title">Log in or create an account</h2>
    <a class="button" href="login.php">Log in</a>
    <a class="button secondary" href="register.php">Create an account</a>
    <form method="dialog"><button class="button secondary">Close</button></form>
  </dialog>
  <script>
    const profileLoginDialog = document.getElementById('profile-login-dialog');
    if (typeof profileLoginDialog.showModal === 'function') {
      document.querySelectorAll('[data-profile-login]').forEach(card => card.addEventListener('click', event => {
        event.preventDefault();
        profileLoginDialog.showModal();
      }));
    }
  </script>
  <?php endif; ?>
</section>
