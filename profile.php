<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
$profileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$query = $pdo->prepare("SELECT mp.*, u.account_status, u.email_verified_at FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE mp.user_id=? LIMIT 1");
$query->execute([$profileId]);
$profile = $query->fetch();
if (!$profile) { http_response_code(404); exit('This profile is unavailable.'); }
$isOwner = (int)$user['id'] === $profileId;
if (!$isOwner && !can_view_member_profile($pdo, $user, $profile)) { http_response_code(404); exit('This profile is unavailable.'); }
if (!$isOwner) { $log=$pdo->prepare('INSERT INTO profile_access_logs (actor_user_id, profile_user_id) VALUES (?, ?)'); $log->execute([(int)$user['id'], $profileId]); }
$level = partner_level($pdo, $user);
$canSeeContact = $user['role']==='admin' || ($user['role']==='partner' && $level>=3);
$photosQuery=$pdo->prepare("SELECT id FROM member_profile_photos WHERE user_id=? AND verification_selfie=0 AND review_status='approved' ORDER BY created_at ASC");
$photosQuery->execute([$profileId]); $photos=$photosQuery->fetchAll();
$showPhotos=$isOwner || $user['role']==='admin' || !(int)$profile['hide_photos'];
$viewerPlan=$user['role']==='member'?active_subscription($pdo,(int)$user['id']):null;
$canInteract=$viewerPlan && $viewerPlan['account_type']==='member';
$interestState=''; $isShortlisted=false;
if (!$isOwner && $canInteract) {
    $iq=$pdo->prepare('SELECT status FROM member_interests WHERE sender_user_id=? AND recipient_user_id=? LIMIT 1'); $iq->execute([(int)$user['id'],$profileId]); $interestState=(string)($iq->fetchColumn()?:'');
    $sq=$pdo->prepare('SELECT 1 FROM member_shortlists WHERE owner_user_id=? AND target_user_id=?'); $sq->execute([(int)$user['id'],$profileId]); $isShortlisted=(bool)$sq->fetchColumn();
}
$age=''; if (!empty($profile['date_of_birth'])) { $birthDate=new DateTimeImmutable((string)$profile['date_of_birth']); $age=(string)$birthDate->diff(new DateTimeImmutable('today'))->y; }
page_start('Profile', $user);
?>
<section class="form-card">
<?php if (isset($_GET['reported'])): ?><p class="success">Your report was sent to the moderation queue.</p><?php endif; ?>
<p class="eyebrow">Rishtaywaali profile</p><h1><?= e($profile['display_name']) ?></h1>
<div class="verification-badges" aria-label="Verification badges">
<?php if (!empty($profile['email_verified_at'])): ?><span class="verification-badge">✓ Email verified</span><?php endif; ?>
<?php if (!empty($profile['phone_verified_at'])): ?><span class="verification-badge">✓ Phone verified</span><?php endif; ?>
<?php if (($profile['photo_verification_status']??'')==='verified'): ?><span class="verification-badge">✓ Photo verified</span><?php endif; ?>
<?php if (($profile['verification_status']??'')==='verified'): ?><span class="verification-badge">✓ ID verified</span><?php endif; ?>
</div>
<?php if ($isOwner && ($profile['moderation_status']??'')!=='approved'): ?><p class="notice">Your profile is <?= e((string)$profile['moderation_status']) ?> and is not visible to others until approved.</p><?php endif; ?>
<div class="profile-details">
<?php foreach (['gender'=>'Gender','height_cm'=>'Height (cm)','marital_status'=>'Marital status','children_status'=>'Children','sect_madhab'=>'Sect / madhab','practice_level'=>'Prayer / practice level','languages'=>'Languages','nationality'=>'Nationality','residence_country'=>'Country of residence','city'=>'City','country'=>'Country','education'=>'Education','profession'=>'Profession','income_range'=>'Income range','marriage_timeline'=>'Marriage timeline','relocation_willingness'=>'Relocation willingness'] as $field=>$label): ?><?php if (!empty($profile[$field])): ?><p><strong><?= e($label) ?>:</strong> <?= e((string)$profile[$field]) ?></p><?php endif; ?><?php endforeach; ?>
<?php if ($age!==''): ?><p><strong>Age:</strong> <?= e($age) ?></p><?php endif; ?></div>
<?php if ($showPhotos && $photos): ?><h2>Photos</h2><div class="cards"><?php foreach($photos as $photo): ?><img src="profile-photo.php?id=<?= (int)$photo['id'] ?>" alt="Member profile photo" style="display:block;width:min(100%,320px);height:auto;border-radius:10px;<?= !$isOwner && (int)$profile['blur_photos']?'filter:blur(12px)':'' ?>"><?php endforeach; ?></div><?php elseif (!$showPhotos): ?><p class="notice">This member has hidden their photos.</p><?php endif; ?>
<?php foreach(['family_background'=>'Family background','future_goals'=>'Future goals','about'=>'About me','spouse_requirements'=>'Partner preferences','partner_expectations'=>'Partner expectations'] as $field=>$label): ?><?php if(!empty($profile[$field])): ?><h2><?= e($label) ?></h2><p><?= nl2br(e($profile[$field])) ?></p><?php endif; ?><?php endforeach; ?>
<?php if ($canSeeContact && !empty($profile['phone'])): ?><div class="notice"><strong>Contact:</strong> <?= e($profile['phone']) ?></div><?php elseif ($user['role']==='partner'): ?><div class="notice">Phone number is available only to an approved, active Level 3 partner.</div><?php endif; ?>
<?php if ($isOwner && $user['role']==='member'): ?><div class="notice"><a href="interests.php">Interest inbox</a> · <a href="shortlist.php">My shortlist</a> · <a href="who-viewed-me.php">Who viewed me</a> · <a href="messages.php">My conversations</a></div><?php elseif (!$isOwner && $canInteract): ?><div class="form-grid"><form method="post" action="interest-action.php"><?= csrf_field() ?><input type="hidden" name="target_id" value="<?= $profileId ?>"><input type="hidden" name="action" value="send_interest"><?php if ($interestState==='accepted'): ?><p class="success">Interest accepted · <a href="messages.php">Open conversations</a></p><?php elseif ($interestState==='pending'): ?><p>Interest sent · <a href="interests.php?tab=sent">View sent interests</a></p><?php else: ?><label class="check"><input type="checkbox" name="wali_preview_allowed" value="1"> I allow the recipient’s wali to review my profile for this introduction</label><button class="button" type="submit">Send interest</button><?php endif; ?></form><form method="post" action="interest-action.php"><?= csrf_field() ?><input type="hidden" name="target_id" value="<?= $profileId ?>"><input type="hidden" name="action" value="<?= $isShortlisted?'shortlist_remove':'shortlist_add' ?>"><button class="button secondary" type="submit"><?= $isShortlisted?'Remove from shortlist':'Add to shortlist' ?></button></form></div><?php endif; ?>
<?php if (!$isOwner && $user['role']!=='admin'): ?><div class="form-grid"><form method="post" action="profile-action.php"><?= csrf_field() ?><input type="hidden" name="target_id" value="<?= $profileId ?>"><input type="hidden" name="action" value="report"><label>Report this profile<select name="reason"><option value="inappropriate">Inappropriate content</option><option value="contact_sharing">Contact details</option><option value="fake_profile">Fake profile</option><option value="harassment">Harassment</option><option value="other">Other</option></select></label><label>Details<textarea name="details" maxlength="1000"></textarea></label><button class="button secondary" type="submit">Send report</button></form><form method="post" action="profile-action.php"><?= csrf_field() ?><input type="hidden" name="target_id" value="<?= $profileId ?>"><input type="hidden" name="action" value="block"><p>Block this member to hide each other’s profiles.</p><button class="button secondary" type="submit">Block member</button></form></div><?php endif; ?>
<p class="small muted">Profile views are logged.</p><a href="profiles.php">← Back to profiles</a>
</section><?php page_end(); ?>
