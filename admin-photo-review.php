<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if ($user['role'] !== 'admin') {
    http_response_code(403);
    exit('Administrator access required.');
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $photoId = filter_input(INPUT_POST, 'photo_id', FILTER_VALIDATE_INT) ?: 0;
    $decision = (string)($_POST['decision'] ?? '');
    $query = $pdo->prepare('SELECT storage_key,user_id,review_status,verification_selfie FROM member_profile_photos WHERE id=? LIMIT 1');
    $query->execute([$photoId]);
    $photo = $query->fetch();
    $deleteStoredFile = false;

    if ($photo && in_array($decision, ['approved','rejected','verify_photo','reject_verification'], true)) {
        $pdo->beginTransaction();
        if (in_array($decision, ['approved','rejected'], true) && $photo['review_status'] === 'pending') {
            $update = $pdo->prepare("UPDATE member_profile_photos SET review_status=?,verification_status=CASE WHEN ?='approved' THEN 'pending' ELSE verification_status END,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=?");
            $update->execute([$decision, $decision, (int)$user['id'], $photoId]);
            if ($decision === 'rejected') {
                $deleteStoredFile = true;
                if ((int)$photo['verification_selfie'] === 1) {
                    $pdo->prepare("UPDATE member_profiles SET photo_verification_status='rejected' WHERE user_id=?")->execute([(int)$photo['user_id']]);
                }
            }
            $message = (int)$photo['verification_selfie'] === 1
                ? 'Selfie submission ' . $decision . '.'
                : 'Profile photo ' . $decision . '.';
        } elseif ($decision === 'verify_photo' && $photo['review_status'] === 'approved') {
            $update = $pdo->prepare("UPDATE member_profile_photos SET verification_status='verified',verification_reviewed_by=?,verification_reviewed_at=UTC_TIMESTAMP() WHERE id=?");
            $update->execute([(int)$user['id'], $photoId]);
            $pdo->prepare("UPDATE member_profiles SET photo_verification_status='verified' WHERE user_id=?")->execute([(int)$photo['user_id']]);
            $deleteStoredFile = (int)$photo['verification_selfie'] === 1;
            $message = 'Photo verification badge granted after manual review.';
        } elseif ($decision === 'reject_verification' && $photo['review_status'] === 'approved') {
            $update = $pdo->prepare("UPDATE member_profile_photos SET verification_status='rejected',verification_reviewed_by=?,verification_reviewed_at=UTC_TIMESTAMP() WHERE id=?");
            $update->execute([(int)$user['id'], $photoId]);
            $pdo->prepare("UPDATE member_profiles SET photo_verification_status='rejected' WHERE user_id=?")->execute([(int)$photo['user_id']]);
            $deleteStoredFile = (int)$photo['verification_selfie'] === 1;
            $message = 'Photo verification request rejected.';
        }
        $audit = $pdo->prepare('INSERT INTO admin_audit_log(actor_user_id,action,target_type,target_id,details) VALUES(?,?,\'profile_photo\',?,?)');
        $audit->execute([(int)$user['id'], 'review_profile_photo', $photoId, ($photo['verification_selfie'] ? 'Selfie verification: ' : 'Profile photo: ') . $decision]);
        $pdo->commit();
        if ($deleteStoredFile) {
            @unlink(dirname(__DIR__) . '/amanah-private/profile-photos/' . $photo['storage_key'] . '.jpg');
        }
    }
}

$pending = $pdo->query("SELECT ph.id,ph.user_id,ph.created_at,ph.review_status,ph.verification_status,ph.verification_selfie,mp.display_name FROM member_profile_photos ph JOIN member_profiles mp ON mp.user_id=ph.user_id WHERE ph.review_status='pending' OR (ph.review_status='approved' AND ph.verification_status='pending') ORDER BY ph.created_at ASC")->fetchAll();
page_start('Photo review', $user);
?>
<section class="section">
  <p class="eyebrow">Safety review</p>
  <h1>Photo and selfie review</h1>
  <div class="notice">Profile photos stay private until approved. Selfies are private and used only for a manual comparison with the member profile photo. A photo verification badge is not government ID verification.</div>
  <?php if ($message !== ''): ?><p class="success"><?= e($message) ?></p><?php endif; ?>
  <?php if (!$pending): ?><p>No photos or selfies are waiting for review.</p><?php endif; ?>
  <div class="cards">
    <?php foreach ($pending as $photo): ?>
      <?php $isSelfie = (int)$photo['verification_selfie'] === 1; ?>
      <article class="card">
        <h2><?= e($photo['display_name']) ?></h2>
        <p><strong><?= $isSelfie ? 'Private selfie for verification' : 'Profile photo' ?></strong></p>
        <img src="profile-photo.php?id=<?= (int)$photo['id'] ?>&amp;review=1" alt="<?= $isSelfie ? 'Private selfie' : 'Profile photo' ?> for administrator review" style="width:100%;max-width:360px;height:auto;border-radius:8px">
        <p>Uploaded <?= e($photo['created_at']) ?> UTC · <?= e($photo['verification_status']) ?></p>
        <?php if ($photo['review_status'] === 'pending'): ?>
          <?php foreach (['approved' => $isSelfie ? 'Approve selfie for verification' : 'Approve profile photo', 'rejected' => 'Reject and delete'] as $decision => $label): ?>
            <form method="post" style="display:inline-block">
              <?= csrf_field() ?><input type="hidden" name="photo_id" value="<?= (int)$photo['id'] ?>">
              <button class="button <?= $decision === 'rejected' ? 'secondary' : '' ?>" name="decision" value="<?= e($decision) ?>"><?= e($label) ?></button>
            </form>
          <?php endforeach; ?>
        <?php else: ?>
          <?php foreach (['verify_photo' => $isSelfie ? 'Verify selfie and grant badge' : 'Grant photo badge', 'reject_verification' => 'Reject verification'] as $decision => $label): ?>
            <form method="post" style="display:inline-block">
              <?= csrf_field() ?><input type="hidden" name="photo_id" value="<?= (int)$photo['id'] ?>">
              <button class="button secondary" name="decision" value="<?= e($decision) ?>"><?= e($label) ?></button>
            </form>
          <?php endforeach; ?>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php page_end(); ?>
