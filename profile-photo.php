<?php
require __DIR__ . '/app/bootstrap.php';
$user=require_login($pdo); $photoId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT)?:0;
$isReview=isset($_GET['review']) && $user['role']==='admin';
$query=$pdo->prepare('SELECT ph.storage_key,ph.review_status,ph.verification_selfie,ph.user_id,mp.profile_status,mp.moderation_status,mp.partner_sharing,mp.hide_photos,mp.blur_photos,mp.visible_to_members,mp.visible_to_partners,mp.visible_to_wali,mp.phone_verified_at,u.account_status,u.email_verified_at FROM member_profile_photos ph JOIN member_profiles mp ON mp.user_id=ph.user_id JOIN users u ON u.id=ph.user_id WHERE ph.id=? LIMIT 1');
$query->execute([$photoId]); $photo=$query->fetch();
if (!$photo || (!$isReview && ($photo['review_status']!=='approved' || (int)$photo['verification_selfie']===1))) { http_response_code(404); exit; }
$isOwner=(int)$user['id']===(int)$photo['user_id'];
if ($isReview && !in_array($photo['review_status'], ['pending','approved'], true)) { http_response_code(404); exit; }
if (!$isReview && !$isOwner && $user['role']!=='admin') {
  if ((int)$photo['hide_photos'] || !can_view_member_profile($pdo,$user,$photo)) { http_response_code(404); exit; }
}
$path=dirname(__DIR__).'/amanah-private/profile-photos/'.$photo['storage_key'].'.jpg';
if (!is_file($path)) { http_response_code(404); exit; }
header('Content-Type: image/jpeg'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store, max-age=0');
$blur = !$isReview && !$isOwner && $user['role'] !== 'admin' && !empty($photo['blur_photos']);
if ($blur && function_exists('imagecreatefromjpeg')) {
    $image = @imagecreatefromjpeg($path);
    if ($image) {
        for ($i=0; $i<8; $i++) imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
        imagejpeg($image, null, 82); imagedestroy($image); exit;
    }
}
if ($blur) { http_response_code(503); exit; }
header('Content-Length: '.filesize($path)); readfile($path);
