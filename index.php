<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/homepage-previews.php';
require __DIR__ . '/app/homepage-layout.php';
$user = current_user($pdo);
$lookingForOptions = ['any' => 'No preference', 'male' => 'Men', 'female' => 'Women'];
$religionOptions = ['any' => 'Any religion', 'Islam' => 'Islam', 'Christianity' => 'Christianity', 'Hinduism' => 'Hinduism', 'Sikhism' => 'Sikhism', 'Other' => 'Other'];
$educationOptions = ['any' => 'Any education', 'High school' => 'High school', 'Bachelor’s degree' => 'Bachelor’s degree', 'Master’s degree' => 'Master’s degree', 'Doctorate' => 'Doctorate', 'Other' => 'Other'];
$matchValues = [
    'gender' => 'any', 'age_from' => '', 'age_to' => '', 'religion' => 'any',
    'country' => 'Any country', 'city' => 'Any city', 'education' => 'any',
];
if (is_array($_SESSION['pending_match_preferences'] ?? null)) {
    $pending = $_SESSION['pending_match_preferences'];
    $matchValues = [
        'gender' => $pending['desired_gender'] ?: 'any',
        'age_from' => (string)($pending['desired_age_min'] ?? ''),
        'age_to' => (string)($pending['desired_age_max'] ?? ''),
        'religion' => $pending['desired_religion'] ?: 'any',
        'country' => $pending['desired_country'] ?: 'Any country',
        'city' => $pending['desired_city'] ?: 'Any city',
        'education' => $pending['desired_education'] ?: 'any',
    ];
}
$matchError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_matching'])) {
    require_valid_csrf();
    foreach (['gender', 'age_from', 'age_to', 'religion', 'country', 'city', 'education'] as $field) {
        $value = $_POST['match_' . $field] ?? '';
        $matchValues[$field] = is_string($value) ? trim($value) : '';
    }
    $ageFrom = $matchValues['age_from'];
    $ageTo = $matchValues['age_to'];
    $country = $matchValues['country'];
    $cityPreference = $matchValues['city'];
    if (!isset($lookingForOptions[$matchValues['gender']])
        || !isset($religionOptions[$matchValues['religion']])
        || !isset($educationOptions[$matchValues['education']])) {
        $matchError = 'Choose a valid set of match preferences.';
    } elseif (!ctype_digit($ageFrom) || !ctype_digit($ageTo) || (int)$ageFrom < 18 || (int)$ageTo > 100 || (int)$ageFrom > (int)$ageTo) {
        $matchError = 'Choose an age range from 18 to 100, with the starting age no greater than the ending age.';
    } elseif ($country === '' || mb_strlen($country) > 120 || $cityPreference === '' || mb_strlen($cityPreference) > 120) {
        $matchError = 'Enter a country and city, or choose “Any” for either preference.';
    } else {
        $country = mb_strtolower($country) === 'any country' ? '' : $country;
        $cityPreference = mb_strtolower($cityPreference) === 'any city' ? '' : $cityPreference;
        $preferences = [
            'desired_age_min' => (int)$ageFrom,
            'desired_age_max' => (int)$ageTo,
            'desired_gender' => $matchValues['gender'] === 'any' ? null : $matchValues['gender'],
            'desired_religion' => $matchValues['religion'] === 'any' ? null : $matchValues['religion'],
            'desired_education' => $matchValues['education'] === 'any' ? null : $matchValues['education'],
            'desired_country' => $country !== '' ? $country : null,
            'desired_city' => $cityPreference !== '' ? $cityPreference : null,
        ];
        $_SESSION['pending_match_preferences'] = $preferences;
        if ($user && $user['role'] === 'member') {
            header('Location: /dashboard.php?preferences_saved=1', true, 303);
            exit;
        }
        if (!$user) {
            header('Location: /register.php?plan=member', true, 303);
            exit;
        }
    }
}
$genderOptions = ['' => 'All profiles', 'male' => 'Men', 'female' => 'Women'];
$gender = filter_input(INPUT_GET, 'gender') ?? '';
if (!is_string($gender) || !isset($genderOptions[$gender])) {
    $gender = '';
}
$cityOptions = $pdo->query(
    'SELECT LOWER(TRIM(mp.city)) AS value, MIN(TRIM(mp.city)) AS label ' . HOMEPAGE_PROFILE_PREVIEWS
    . " AND hp.show_city = 1 AND TRIM(mp.city) <> '' GROUP BY LOWER(TRIM(mp.city)) ORDER BY label"
)->fetchAll();
$city = filter_input(INPUT_GET, 'city') ?? '';
if (!is_string($city) || !in_array($city, array_column($cityOptions, 'value'), true)) {
    $city = '';
}
$profileFilter = HOMEPAGE_PROFILE_PREVIEWS;
$filters = [];
if ($gender !== '') {
    $profileFilter .= ' AND LOWER(TRIM(mp.gender)) = :gender';
    $filters['gender'] = $gender;
}
if ($city !== '') {
    $profileFilter .= ' AND hp.show_city = 1 AND LOWER(TRIM(mp.city)) = :city';
    $filters['city'] = $city;
}
$count = $pdo->prepare('SELECT COUNT(*) ' . $profileFilter);
$count->execute($filters);
$perPage = 12;
$lastPage = max(1, (int)ceil((int)$count->fetchColumn() / $perPage));
$page = min($lastPage, max(1, (int)filter_input(INPUT_GET, 'profile_page', FILTER_VALIDATE_INT)));
$gallery = $pdo->prepare(
    'SELECT hp.public_key, mp.display_name, mp.user_id, mp.partner_sharing, mp.city, hp.show_city ' . $profileFilter
    . ' ORDER BY hp.consent_at DESC, hp.user_id DESC LIMIT :limit OFFSET :offset'
);
foreach ($filters as $key => $value) {
    $gallery->bindValue(':' . $key, $value);
}
$gallery->bindValue(':limit', $perPage, PDO::PARAM_INT);
$gallery->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$profilePagePrefix = '?' . ($filters ? http_build_query($filters, '', '&') . '&' : '');
$gallery->execute();
$homepageProfiles = $gallery->fetchAll();
$canBrowse = $homepageProfiles && $user && can_browse_profiles($pdo, $user);
$plans = $pdo->query('SELECT code, title, monthly_price_pkr, access_level FROM plans WHERE active = 1 ORDER BY account_type, access_level')->fetchAll();
homepage_start('Meet with intention', $user);
?>
<section class="home-hero">
  <div class="home-shell home-hero-grid">
    <div class="home-hero-copy">
      <p class="eyebrow">A more thoughtful way to meet</p>
      <h1>Choose Your Perfect Life Partner</h1>
      <p class="lead">Thoughtful matchmaking for people and families seeking a lasting partnership.</p>
      <?php if (!$user || $user['role'] === 'member'): ?>
        <form action="/index.php" method="post" id="match-preferences-form" class="hero-search">
          <?= csrf_field() ?>
          <input type="hidden" name="start_matching" value="1">
          <p class="hero-search-title">Tell us who you’re hoping to meet</p>
          <?php if ($matchError !== ''): ?><div class="alert" role="alert"><?= e($matchError) ?></div><?php endif; ?>
          <div class="match-search-grid">
            <label>I’m looking for
              <select name="match_gender" required>
                <?php foreach ($lookingForOptions as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= $matchValues['gender'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <fieldset class="age-range-fields"><legend>Age range</legend><label><span class="visually-hidden">Age from</span><select name="match_age_from" required aria-label="Age from"><option value="">From</option><?php foreach (range(18, 100) as $age): ?><option value="<?= $age ?>" <?= (string)$age === $matchValues['age_from'] ? 'selected' : '' ?>><?= $age ?></option><?php endforeach; ?></select></label><span aria-hidden="true">to</span><label><span class="visually-hidden">Age to</span><select name="match_age_to" required aria-label="Age to"><option value="">To</option><?php foreach (range(18, 100) as $age): ?><option value="<?= $age ?>" <?= (string)$age === $matchValues['age_to'] ? 'selected' : '' ?>><?= $age ?></option><?php endforeach; ?></select></label></fieldset>
            <label>Religion
              <select name="match_religion" required>
                <?php foreach ($religionOptions as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= $matchValues['religion'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Country<input name="match_country" list="match-country-options" autocomplete="country-name" maxlength="120" required value="<?= e($matchValues['country']) ?>"><datalist id="match-country-options"><option value="Pakistan"><option value="United States"><option value="Canada"><option value="United Kingdom"><option value="Australia"><option value="United Arab Emirates"><option value="Saudi Arabia"><option value="Any country"></datalist></label>
            <label>City<input name="match_city" maxlength="120" required value="<?= e($matchValues['city']) ?>" placeholder="Any city"></label>
            <label>Education
              <select name="match_education" required>
                <?php foreach ($educationOptions as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= $matchValues['education'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <button class="button home-button match-submit" type="submit">Let’s Begin <span aria-hidden="true">→</span></button>
          </div>
        </form>
      <?php else: ?>
        <div class="hero-search partner-search-note"><p class="hero-search-title">Looking for someone special?</p><p>Member profiles and details are available according to your approved partner plan.</p><a class="button home-button" href="/profiles.php">Browse eligible profiles <span aria-hidden="true">→</span></a></div>
      <?php endif; ?>
      <p class="hero-privacy"><span aria-hidden="true">✦</span> Members decide whether their profile is shared with partners.</p>
    </div>
    <div class="home-hero-visual" aria-label="A couple celebrating their wedding">
      <div class="home-hero-photo"></div>
      <div class="hero-note"><span class="hero-note-mark">✦</span><div><strong>Rooted in what matters</strong><small>Thoughtful introductions, at your pace</small></div></div>
      <div class="hero-stamp">Trust<br>&amp; care</div>
    </div>
  </div>
</section>

<section id="available-profiles" class="home-section profile-section">
  <div class="home-shell">
    <div class="section-heading">
      <div><p class="eyebrow">New introductions</p><h2>Available profiles</h2></div>
      <p>Browse profiles shared by members. Private details stay protected by account and plan permissions.</p>
    </div>
    <form action="/index.php#available-profiles" method="get" id="homepage-profile-filter" class="public-profile-filter">
      <label>Gender<select name="gender"><?php foreach ($genderOptions as $value => $label): ?><option value="<?= e($value) ?>" <?= $gender === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      <label>City<select name="city"><option value="">All cities</option><?php foreach ($cityOptions as $option): ?><option value="<?= e($option['value']) ?>" <?= $city === $option['value'] ? 'selected' : '' ?>><?= e($option['label']) ?></option><?php endforeach; ?></select></label>
      <button class="button secondary" type="submit">Filter profiles</button>
    </form>
    <?php if ($homepageProfiles): ?>
      <div class="homepage-profile-grid">
        <?php foreach ($homepageProfiles as $preview): ?>
          <?php
          $profileUrl = '/login.php';
          if ($user) {
              $profileUrl = $canBrowse && $preview['partner_sharing']
                  ? '/profile.php?id=' . (int)$preview['user_id']
                  : '/dashboard.php';
          }
          ?>
          <article class="card homepage-profile">
            <a class="homepage-profile-link" href="<?= e($profileUrl) ?>" <?= $user ? '' : 'data-profile-access aria-haspopup="dialog"' ?>>
              <img src="/homepage-photo.php?key=<?= e($preview['public_key']) ?>" alt="" loading="lazy" width="320" height="400">
              <span class="profile-card-caption"><span>Member profile</span><strong><?= e($preview['display_name']) ?></strong><?php if (!empty($preview['show_city'])): ?><small><?= e($preview['city']) ?></small><?php endif; ?></span>
              <span class="profile-card-action"><?= $user ? 'View profile' : 'Log in to view' ?> <span aria-hidden="true">→</span></span>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($lastPage > 1): ?>
        <div class="homepage-profile-pages">
          <?php if ($page > 1): ?><a class="button secondary" href="<?= e($profilePagePrefix) ?>profile_page=<?= $page - 1 ?>#available-profiles">Previous profiles</a><?php endif; ?>
          <?php if ($page < $lastPage): ?><a class="button secondary" href="<?= e($profilePagePrefix) ?>profile_page=<?= $page + 1 ?>#available-profiles">More profiles <span aria-hidden="true">→</span></a><?php endif; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="empty-profiles"><span aria-hidden="true">✦</span><p><?= !$filters ? 'New member profiles will appear here when members choose to share them.' : 'No profiles match these filters. Try another city or browse all profiles.' ?></p></div>
    <?php endif; ?>
  </div>
</section>

<?php if (!$user && $homepageProfiles): ?>
  <dialog class="profile-access-dialog" id="profile-access" aria-labelledby="profile-access-title">
    <h2 id="profile-access-title">Log in or create an account</h2>
    <p>Create an account to take the next step.</p>
    <div class="profile-access-actions">
      <a class="button home-button" href="/login.php" autofocus>Log in</a>
      <a class="button secondary" href="/register.php">Create account</a>
      <form method="dialog"><button class="button secondary" type="submit">Close</button></form>
    </div>
  </dialog>
  <script>
    const profileAccess = document.querySelector('#profile-access');
    if (typeof profileAccess.showModal === 'function') {
      document.querySelectorAll('[data-profile-access]').forEach(card => {
        card.addEventListener('click', event => {
          if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
          event.preventDefault();
          profileAccess.showModal();
        });
      });
    }
  </script>
<?php endif; ?>

<section class="home-section values-section">
  <div class="home-shell">
    <div class="center-heading"><p class="eyebrow">Built around your values</p><h2>A better start to something meaningful</h2><p>Every step is designed to keep the process thoughtful, clear, and in your hands.</p></div>
    <div class="value-cards">
      <article class="value-card"><span class="value-icon" aria-hidden="true">♡</span><h3>Share at your pace</h3><p>Create your profile and decide when it is ready to be shared with approved partners.</p></article>
      <article class="value-card"><span class="value-icon" aria-hidden="true">✧</span><h3>Say what matters</h3><p>Add the age range, education, country, and city preferences you are looking for.</p></article>
      <article class="value-card"><span class="value-icon" aria-hidden="true">⌑</span><h3>Know the boundaries</h3><p>Partner plans explain which profiles and details can be viewed.</p></article>
    </div>
  </div>
</section>

<section class="home-cta-band">
  <div class="home-shell home-cta-inner"><div><p class="eyebrow">Your next chapter starts here</p><h2>Ready to meet with intention?</h2><p>Create a profile and tell us what kind of future you hope to build.</p></div><a class="button home-button" href="<?= $user ? 'edit-profile.php' : 'register.php' ?>"><?= $user ? 'Update your preferences' : 'Create your profile' ?> <span aria-hidden="true">→</span></a></div>
</section>

<section class="home-section story-section">
  <div class="home-shell story-grid">
    <div class="story-photo" role="img" aria-label="Hands joined together in a moment of celebration"></div>
    <div class="story-copy"><p class="eyebrow">A thoughtful journey</p><h2>Real connection begins with honest intentions</h2><p>Share the details that help others understand you, set your preferences, and keep control of how your profile is shared.</p><a class="text-link" href="<?= $user ? 'edit-profile.php' : 'register.php' ?>">Start your profile <span aria-hidden="true">→</span></a></div>
  </div>
</section>

<section id="plans" class="home-section plans-section">
  <div class="home-shell">
    <div class="section-heading"><div><p class="eyebrow">Simple monthly plans</p><h2>Choose how you join</h2></div><p>Clear monthly prices, with partner access based on the selected plan.</p></div>
    <div class="home-plan-grid">
      <?php foreach ($plans as $plan): ?>
        <article class="home-plan-card <?= $plan['code'] === 'member' ? 'member-plan-card' : '' ?>">
          <p class="eyebrow"><?= e($plan['title']) ?></p>
          <h3>Rs. <?= number_format((float)$plan['monthly_price_pkr']) ?><small> / month</small></h3>
          <?php if ($plan['code'] === 'member'): ?>
            <p>Create and manage your member profile. Choose whether partner accounts may view it.</p>
          <?php elseif ((int)$plan['access_level'] === 1): ?>
            <p>Partner account and billing access, without member profile access.</p>
          <?php elseif ((int)$plan['access_level'] === 2): ?>
            <p>View eligible profiles. Messaging and direct contact details are not available.</p>
          <?php else: ?>
            <p>View eligible client profile details. Messaging is not included in this package.</p>
          <?php endif; ?>
          <a class="button <?= $plan['code'] === 'member' ? 'home-button' : 'plan-outline-button' ?>" href="register.php?plan=<?= e($plan['code']) ?>">Select plan</a>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="plan-footnote">Payments are confirmed by staff in this MVP. Online payment processing is not connected.</p>
  </div>
</section>

<section class="home-section faq-section">
  <div class="home-shell faq-grid">
    <div><p class="eyebrow">A few helpful answers</p><h2>Frequently asked questions</h2><p>Learn how profiles, sharing, and membership work.</p><a class="text-link" href="register.php">Ready to join? <span aria-hidden="true">→</span></a></div>
    <div class="faq-list">
      <details><summary>Who can see my profile?</summary><p>Your profile is shared with partners only when you enable partner sharing. Public homepage sharing is a separate choice.</p></details>
      <details><summary>Can I add the kind of match I’m looking for?</summary><p>Yes. Your member profile can include a preferred age range, education, country, and city. These preferences are optional.</p></details>
      <details><summary>What can partner accounts access?</summary><p>Access depends on the partner plan. Level 1 has no member profile access; Level 2 can view eligible profiles; Level 3 has broader profile details. Messaging is not included.</p></details>
      <details><summary>How do payments work?</summary><p>Payments are confirmed manually by staff in the current MVP. Online payment processing is not connected.</p></details>
    </div>
  </div>
</section>

<section class="home-final-cta"><div class="home-shell"><p class="eyebrow">Start with what matters</p><h2>Make room for a meaningful connection.</h2><a class="button home-button" href="<?= $user ? 'dashboard.php' : 'register.php' ?>"><?= $user ? 'Go to your dashboard' : 'Join rishtaywaali' ?> <span aria-hidden="true">→</span></a></div></section>
<?php homepage_end(); ?>
