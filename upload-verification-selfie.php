<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if ($user['role'] !== 'member' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Member selfie verification is unavailable.');
}
require_valid_csrf();

$profileQuery = $pdo->prepare('SELECT photo_verification_status FROM member_profiles WHERE user_id=? LIMIT 1');
$profileQuery->execute([(int)$user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Member profile was not found.');
}
if (($profile['photo_verification_status'] ?? '') === 'verified') {
    header('Location: edit-profile.php?selfie_verified=1');
    exit;
}
$approvedPhotoQuery = $pdo->prepare("SELECT COUNT(*) FROM member_profile_photos WHERE user_id=? AND verification_selfie=0 AND review_status='approved'");
$approvedPhotoQuery->execute([(int)$user['id']]);
if ((int)$approvedPhotoQuery->fetchColumn() < 1) {
    header('Location: edit-profile.php?selfie_error=profile_photo');
    exit;
}
$pendingQuery = $pdo->prepare("SELECT id FROM member_profile_photos WHERE user_id=? AND verification_selfie=1 AND (review_status='pending' OR (review_status='approved' AND verification_status='pending')) LIMIT 1");
$pendingQuery->execute([(int)$user['id']]);
if ($pendingQuery->fetchColumn()) {
    header('Location: edit-profile.php?selfie_pending=1');
    exit;
}

$file = $_FILES['photo'] ?? null;
if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)$file['size'] > 5 * 1024 * 1024 || !is_uploaded_file((string)$file['tmp_name'])) {
    header('Location: edit-profile.php?selfie_error=upload');
    exit;
}
$imageInfo = @getimagesize($file['tmp_name']);
if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
    || $imageInfo[0] > 5000 || $imageInfo[1] > 5000 || $imageInfo[0] * $imageInfo[1] > 20000000
    || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
    header('Location: edit-profile.php?selfie_error=format');
    exit;
}
$imageBytes = file_get_contents($file['tmp_name']);
$image = $imageBytes === false ? false : @imagecreatefromstring($imageBytes);
if (!$image) {
    header('Location: edit-profile.php?selfie_error=format');
    exit;
}

$storageDirectory = dirname(__DIR__) . '/amanah-private/profile-photos';
if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0700, true) && !is_dir($storageDirectory)) {
    imagedestroy($image);
    http_response_code(503);
    exit('Private photo storage is unavailable.');
}
$uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', random_int(0, 65535), random_int(0, 65535), random_int(0, 65535), random_int(0, 4095) | 0x4000, random_int(0, 16383) | 0x8000, random_int(0, 65535), random_int(0, 65535), random_int(0, 65535));
$storageKey = strtolower($uuid);
$targetPath = $storageDirectory . '/' . $storageKey . '.jpg';
$canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
$white = imagecolorallocate($canvas, 255, 255, 255);
imagefill($canvas, 0, 0, $white);
imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
imagedestroy($image);
$saved = imagejpeg($canvas, $targetPath, 88);
imagedestroy($canvas);
if (!$saved) {
    http_response_code(503);
    exit('The selfie could not be saved.');
}
chmod($targetPath, 0600);

try {
    $insert = $pdo->prepare("INSERT INTO member_profile_photos (user_id, storage_key, review_status, verification_status, verification_selfie) VALUES (?, ?, 'pending', 'pending', 1)");
    $insert->execute([(int)$user['id'], $storageKey]);
} catch (Throwable $exception) {
    @unlink($targetPath);
    error_log('Rishtaywaali selfie verification upload failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('The selfie could not be queued for review.');
}

header('Location: edit-profile.php?selfie_pending=1');
