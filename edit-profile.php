<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if ($user['role'] !== 'member') {
    http_response_code(403);
    exit('Only member accounts can edit member profiles.');
}
$q = $pdo->prepare('SELECT * FROM member_profiles WHERE user_id = ?');
$q->execute([(int)$user['id']]);
$profile = $q->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Member profile was not found.');
}
$error = '';
$textFields = [
    'display_name'=>'Display name', 'gender'=>'Gender', 'city'=>'City', 'country'=>'Country',
    'education'=>'Education', 'profession'=>'Profession', 'marital_status'=>'Marital status',
    'children_status'=>'Children', 'sect_madhab'=>'Sect / madhab', 'practice_level'=>'Prayer / practice level',
    'languages'=>'Languages', 'nationality'=>'Nationality', 'residence_country'=>'Country of residence',
    'income_range'=>'Income range', 'family_background'=>'Family background',
    'marriage_timeline'=>'Marriage timeline', 'future_goals'=>'Future goals', 'relocation_willingness'=>'Relocation willingness',
    'spouse_requirements'=>'Spouse requirements', 'about'=>'About me', 'partner_expectations'=>'Partner expectations'
];
$profile['date_of_birth'] = $profile['date_of_birth'] ?? '';
$profile['height_cm'] = $profile['height_cm'] ?? '';
$profile['phone'] = $profile['phone'] ?? '';
$storedPhone = (string)($profile['phone'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'save') === 'save') {
    require_valid_csrf();
    foreach ($textFields as $field => $label) {
        $profile[$field] = trim((string)($_POST[$field] ?? ''));
    }
    $profile['date_of_birth'] = trim((string)($_POST['date_of_birth'] ?? ''));
    $profile['height_cm'] = trim((string)($_POST['height_cm'] ?? ''));
    $profile['phone'] = trim((string)($_POST['phone'] ?? ''));
    $visibleToMembers = isset($_POST['visible_to_members']) ? 1 : 0;
    $visibleToPartners = isset($_POST['visible_to_partners']) ? 1 : 0;
    $visibleToWali = isset($_POST['visible_to_wali']) ? 1 : 0;
    $sharing = $visibleToPartners;
    $blurPhotos = isset($_POST['blur_photos']) ? 1 : 0;
    $hidePhotos = isset($_POST['hide_photos']) ? 1 : 0;
    $requestedStatus = (string)($_POST['profile_status'] ?? 'draft');
    $status = $requestedStatus === 'hidden' ? 'hidden' : (($visibleToMembers || $visibleToPartners || $visibleToWali) ? 'active' : $requestedStatus);
    if (!in_array($status, ['draft','active','hidden'], true)) {
        $status = 'draft';
    }
    $publicText = array_intersect_key($profile, $textFields);
    $combinedText = implode("\n", array_map('strval', $publicText));
    $hasEmail = preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $combinedText) === 1;
    $hasPhone = preg_match('/\+?\d[\d\s().-]{5,}\d/', $combinedText) === 1;
    $hasSocial = preg_match('/@[A-Z0-9_.]{2,}|(?:https?:\/\/|www\.)\S+|\b(?:instagram|facebook|tiktok|snapchat|telegram|twitter|x|linkedin|youtube|discord|reddit|pinterest|threads)\b(?:\.com|\.gg)?|\b(?:wa\.me|t\.me)\b|(?:whatsapp|telegram|snapchat|instagram|facebook|tiktok|wechat|linkedin|discord|reddit)\s*(?:id|handle|username|:|=)/i', $combinedText) === 1;
    $height = $profile['height_cm'] === '' ? null : filter_var($profile['height_cm'], FILTER_VALIDATE_INT);
    if ($profile['display_name'] === '' || $profile['country'] === '') {
        $error = 'Display name and country are required.';
    } elseif ($profile['date_of_birth'] !== '' && (!($birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $profile['date_of_birth'])) || $birthDate->format('Y-m-d') !== $profile['date_of_birth'] || $birthDate > new DateTimeImmutable('today'))) {
        $error = 'Enter a valid date of birth.';
    } elseif ($profile['height_cm'] !== '' && ($height === false || $height < 90 || $height > 240)) {
        $error = 'Height must be between 90 and 240 cm.';
    } elseif ($hasEmail || $hasPhone || $hasSocial) {
        $error = 'Profile text cannot include phone numbers, email addresses, or social handles/links. Put a phone number only in the separate phone field.';
    } else {
        $consentAt = $sharing ? ($profile['partner_sharing'] ? $profile['sharing_consent_at'] : gmdate('Y-m-d H:i:s')) : null;
        $consentVersion = $sharing ? 'amanah-sharing-2' : null;
        $phoneVerifiedAt = $storedPhone === $profile['phone'] ? ($profile['phone_verified_at'] ?? null) : null;
        $update = $pdo->prepare(
            'UPDATE member_profiles SET display_name=?, gender=?, date_of_birth=?, height_cm=?, marital_status=?, children_status=?, sect_madhab=?, practice_level=?, languages=?, nationality=?, residence_country=?, city=?, country=?, education=?, profession=?, income_range=?, family_background=?, marriage_timeline=?, future_goals=?, relocation_willingness=?, spouse_requirements=?, about=?, partner_expectations=?, phone=?, phone_verified_at=?, phone_otp_hash=NULL, phone_otp_expires_at=NULL, phone_otp_sent_at=NULL, phone_otp_attempts=0, profile_status=?, moderation_status=\'pending\', moderation_note=NULL, moderated_by=NULL, moderated_at=NULL, partner_sharing=?, visible_to_members=?, visible_to_partners=?, visible_to_wali=?, blur_photos=?, hide_photos=?, sharing_consent_at=?, sharing_notice_version=? WHERE user_id=?'
        );
        $update->execute([
            $profile['display_name'], $profile['gender'] ?: null, $profile['date_of_birth'] ?: null, $height,
            $profile['marital_status'] ?: null, $profile['children_status'] ?: null, $profile['sect_madhab'] ?: null,
            $profile['practice_level'] ?: null, $profile['languages'] ?: null, $profile['nationality'] ?: null,
            $profile['residence_country'] ?: null, $profile['city'] ?: null, $profile['country'],
            $profile['education'] ?: null, $profile['profession'] ?: null, $profile['income_range'] ?: null,
            $profile['family_background'] ?: null, $profile['marriage_timeline'] ?: null,
            $profile['future_goals'] ?: null, $profile['relocation_willingness'] ?: null, $profile['spouse_requirements'] ?: null,
            $profile['about'] ?: null, $profile['partner_expectations'] ?: null, $profile['phone'] ?: null, $phoneVerifiedAt,
            $status, $sharing, $visibleToMembers, $visibleToPartners, $visibleToWali, $blurPhotos, $hidePhotos,
            $consentAt, $consentVersion, (int)$user['id']
        ]);
        header('Location: edit-profile.php?saved=1');
        exit;
    }
}
$photosQuery = $pdo->prepare('SELECT id, review_status FROM member_profile_photos WHERE user_id=? AND verification_selfie=0 ORDER BY created_at DESC');
$photosQuery->execute([(int)$user['id']]);
$photos = $photosQuery->fetchAll();
$photoCount = count(array_filter($photos, static fn($photo) => in_array($photo['review_status'], ['pending','approved'], true)));
$hasApprovedProfilePhoto = count(array_filter($photos, static fn($photo) => $photo['review_status'] === 'approved')) > 0;
$selfieQuery = $pdo->prepare('SELECT review_status, verification_status FROM member_profile_photos WHERE user_id=? AND verification_selfie=1 ORDER BY created_at DESC LIMIT 1');
$selfieQuery->execute([(int)$user['id']]);
$selfie = $selfieQuery->fetch() ?: null;
$completion = member_profile_completion($profile, $photoCount > 0);
$completeness = $completion['percent'];
page_start('My profile', $user);
?>
<section class="form-card">
  <p class="eyebrow">Member profile</p><h1>My profile</h1>
  <div class="notice">Every profile edit returns to administrator review before other people can view it. Choose the audiences below. Email<?= phone_verification_enabled() ? ' and phone' : '' ?> must be verified before sharing becomes available.</div>
  <h2>Profile completeness: <span id="completion-label"><?= $completeness ?>%</span></h2>
  <div class="meter" role="progressbar" aria-label="Profile completeness" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $completeness ?>"><span id="completion-bar" style="width:<?= $completeness ?>%"></span></div>
  <p class="small muted">Complete the 12 key profile areas below. Age is calculated from your date of birth; your full birth date stays private.</p>
  <?php if (isset($_GET['saved'])): ?><div class="success">Profile saved.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" id="profile-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="form-grid">
      <label>Display name<input name="display_name" maxlength="120" required value="<?= e($profile['display_name'] ?? '') ?>"></label>
      <label>Gender<input name="gender" maxlength="40" value="<?= e($profile['gender'] ?? '') ?>"></label>
      <label>Date of birth (used to calculate age)<input type="date" name="date_of_birth" value="<?= e($profile['date_of_birth']) ?>"></label>
      <label>Height (cm)<input type="number" name="height_cm" min="90" max="240" value="<?= e((string)$profile['height_cm']) ?>"></label>
      <label>Marital status<input name="marital_status" maxlength="60" value="<?= e($profile['marital_status'] ?? '') ?>"></label>
      <label>Children<input name="children_status" maxlength="80" value="<?= e($profile['children_status'] ?? '') ?>"></label>
      <label>Sect / madhab<input name="sect_madhab" maxlength="120" value="<?= e($profile['sect_madhab'] ?? '') ?>"></label>
      <label>Prayer / practice level<input name="practice_level" maxlength="120" value="<?= e($profile['practice_level'] ?? '') ?>"></label>
      <label>Languages<input name="languages" maxlength="300" value="<?= e($profile['languages'] ?? '') ?>"></label>
      <label>Nationality<input name="nationality" maxlength="120" value="<?= e($profile['nationality'] ?? '') ?>"></label>
      <label>Country of residence<input name="residence_country" maxlength="120" value="<?= e($profile['residence_country'] ?? '') ?>"></label>
      <label>City<input name="city" maxlength="120" value="<?= e($profile['city'] ?? '') ?>"></label>
      <label>Country<input name="country" maxlength="120" required value="<?= e($profile['country'] ?? 'Pakistan') ?>"></label>
      <label>Education<input name="education" maxlength="160" value="<?= e($profile['education'] ?? '') ?>"></label>
      <label>Profession<input name="profession" maxlength="160" value="<?= e($profile['profession'] ?? '') ?>"></label>
      <label>Income range (optional)<input name="income_range" maxlength="120" value="<?= e($profile['income_range'] ?? '') ?>"></label>
      <label>Marriage timeline<input name="marriage_timeline" maxlength="120" value="<?= e($profile['marriage_timeline'] ?? '') ?>"></label>
      <label>Relocation willingness<input name="relocation_willingness" maxlength="80" value="<?= e($profile['relocation_willingness'] ?? '') ?>"></label>
      <label>Phone number (include country code, for example +92…)<input type="tel" name="phone" maxlength="40" value="<?= e($profile['phone']) ?>"></label>
    </div>
    <label>Family background<textarea name="family_background" rows="3" maxlength="3000"><?= e($profile['family_background'] ?? '') ?></textarea></label>
    <label>Future goals<textarea name="future_goals" rows="3" maxlength="3000"><?= e($profile['future_goals'] ?? '') ?></textarea></label>
    <label>About me<textarea name="about" rows="5" maxlength="3000"><?= e($profile['about'] ?? '') ?></textarea></label>
    <label>Partner preferences<textarea name="spouse_requirements" rows="4" maxlength="3000"><?= e($profile['spouse_requirements'] ?? '') ?></textarea></label>
    <label>Partner expectations<textarea name="partner_expectations" rows="4" maxlength="3000"><?= e($profile['partner_expectations'] ?? '') ?></textarea></label>
    <label>Profile state<select name="profile_status"><?php foreach (['draft'=>'Draft','active'=>'Active','hidden'=>'Hidden'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= ($profile['profile_status'] ?? 'draft') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <h2>Who can view my approved profile?</h2>
    <p><a class="button secondary" href="invite-wali.php">Manage wali invitations</a></p>
    <label class="check"><input type="checkbox" name="visible_to_members" value="1" <?= !empty($profile['visible_to_members'])?'checked':'' ?>> Members with an active Rishtaywaali membership</label>
    <label class="check"><input type="checkbox" name="visible_to_partners" value="1" <?= !empty($profile['visible_to_partners'])?'checked':'' ?>> Approved partners with an eligible active plan (Level 2 and 3)</label>
    <label class="check"><input type="checkbox" name="visible_to_wali" value="1" <?= !empty($profile['visible_to_wali'])?'checked':'' ?>> Walis I have invited and who accepted</label>
    <p class="small muted">Level 2 partners do not see your phone number. Level 3 may see it<?= phone_verification_enabled() ? ' after phone verification' : '' ?>. Audience changes are reviewed before they take effect.</p>
    <button class="button" type="submit">Save profile</button>
  </form>
</section>
<section class="form-card">
  <h2>Profile photos</h2>
  <p class="notice">Profile photos stay private until an administrator approves them. A private selfie can be submitted for a manual photo-verification review; selfies are never shown on your profile. This is not government ID verification. Contact details in photos are prohibited.</p>
  <label class="check"><input type="checkbox" form="profile-form" name="blur_photos" value="1" <?= !empty($profile['blur_photos'])?'checked':'' ?>> Blur my approved photos for viewers</label>
  <label class="check"><input type="checkbox" form="profile-form" name="hide_photos" value="1" <?= !empty($profile['hide_photos'])?'checked':'' ?>> Hide my photos from everyone except me</label>
  <p>ID verification: <?= e(ucfirst($profile['verification_status'] ?? 'unverified')) ?> · Photo verification: <?= e(ucfirst($profile['photo_verification_status'] ?? 'unverified')) ?></p>
  <?php if (phone_verification_enabled()): ?>
  <?php if (isset($_GET['phone_verified'])): ?><p class="success">Phone verified. Your profile is queued for review.</p><?php endif; ?>
  <?php if (isset($_GET['phone_error'])): ?><p class="alert"><?php $phoneErrors=['missing'=>'Save a phone number first.','wait'=>'Wait one minute before requesting another code.','unconfigured'=>'SMS delivery is not configured; no code was sent.','format'=>'Use an international number such as +923001234567.','delivery'=>'SMS delivery failed; try again later.']; echo e($phoneErrors[(string)$_GET['phone_error']] ?? 'Phone verification could not be started.'); ?></p><?php endif; ?>
  <?php if (empty($profile['phone_verified_at'])): ?><p>Phone status: not verified.</p><form method="post" action="request-phone-otp.php"><?= csrf_field() ?><button class="button secondary" type="submit">Send phone verification code</button></form><?php else: ?><p class="success">Phone verified.</p><?php endif; ?>
  <?php else: ?><p class="notice">Mobile verification is waiting for SMS delivery setup. Phone OTP is unavailable until a provider is configured.</p><?php endif; ?>
  <?php if ($photoCount >= 5): ?><p>You have reached the five-photo limit.</p><?php else: ?>
  <form method="post" action="upload-profile-photo.php" enctype="multipart/form-data">
    <?= csrf_field() ?><label>Choose a JPG, PNG, or WebP image<input id="profile-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
    <button class="button" type="submit">Upload for review</button>
  </form><?php endif; ?>
  <?php if ($photos): ?><ul><?php foreach ($photos as $photo): ?><li>Photo <?= (int)$photo['id'] ?> — <?= e(ucfirst($photo['review_status'])) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<section class="form-card">
  <h2>Selfie verification</h2>
  <p class="small muted">Upload a current selfie for a private manual comparison with your approved profile photo. It will not be shown on your profile.</p>
  <?php if (($profile['photo_verification_status'] ?? '') === 'verified'): ?>
    <p class="success">Photo verification complete.</p>
  <?php elseif ($selfie && ($selfie['review_status'] === 'pending' || ($selfie['review_status'] === 'approved' && $selfie['verification_status'] === 'pending'))): ?>
    <p class="notice">Your selfie is in the administrator review queue.</p>
  <?php elseif (!$hasApprovedProfilePhoto): ?>
    <p class="notice">Upload a profile photo and wait for approval before submitting a selfie for comparison.</p>
  <?php else: ?>
    <?php if (isset($_GET['selfie_error'])): ?><p class="alert"><?= ($_GET['selfie_error'] ?? '') === 'profile_photo' ? 'An approved profile photo is required before selfie verification.' : 'The selfie could not be uploaded. Choose a clear JPG, PNG, or WebP image and try again.' ?></p><?php endif; ?>
    <form method="post" action="upload-verification-selfie.php" enctype="multipart/form-data">
      <?= csrf_field() ?><label>Choose a current selfie<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
      <button class="button secondary" type="submit">Submit selfie for verification</button>
    </form>
  <?php endif; ?>
</section>
<script>
const completionFields = ['date_of_birth','city','country','education','profession','sect_madhab','practice_level','marital_status','family_background','future_goals'];
const completionInputs = completionFields.map(name => document.querySelector(`[name="${name}"]`)).filter(Boolean);
const photoInput = document.querySelector('#profile-photo-input');
const savedPhoto = <?= $photoCount > 0 ? 'true' : 'false' ?>;
const updateCompletion = () => {
  const filled = completionInputs.filter(el => el.value.trim() !== '').length;
  const preferences = ['spouse_requirements','partner_expectations'].some(name => (document.querySelector(`[name="${name}"]`)?.value.trim() ?? '') !== '');
  const photo = savedPhoto || (photoInput && photoInput.files.length > 0);
  const value = Math.round((filled + Number(preferences) + Number(photo)) * 100 / 12);
  document.querySelector('#completion-label').textContent = value + '%';
  document.querySelector('#completion-bar').style.width = value + '%';
  document.querySelector('.meter').setAttribute('aria-valuenow', value);
};
completionInputs.forEach(el => el.addEventListener('input', updateCompletion));
['spouse_requirements','partner_expectations'].forEach(name => document.querySelector(`[name="${name}"]`)?.addEventListener('input', updateCompletion));
photoInput?.addEventListener('change', updateCompletion);
</script>
<?php page_end(); ?>
