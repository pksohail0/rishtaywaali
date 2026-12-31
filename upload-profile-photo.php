<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if ($user['role'] !== 'member' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Member photo upload is unavailable.');
}
require_valid_csrf();
$file = $_FILES['photo'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
    header('Location: edit-profile.php?photo_error=upload');
    exit;
}
$imageInfo = @getimagesize($file['tmp_name']);
if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
    || $imageInfo[0] > 5000 || $imageInfo[1] > 5000 || $imageInfo[0] * $imageInfo[1] > 20000000
    || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
    header('Location: edit-profile.php?photo_error=format');
    exit;
}
$count = $pdo->prepare("SELECT COUNT(*) FROM member_profile_photos WHERE user_id=? AND verification_selfie=0 AND review_status IN ('pending','approved')");
$count->execute([(int)$user['id']]);
if ((int)$count->fetchColumn() >= 5) {
    header('Location: edit-profile.php?photo_error=limit');
    exit;
}
$imageBytes = file_get_contents($file['tmp_name']);
$image = $imageBytes === false ? false : @imagecreatefromstring($imageBytes);
if (!$image) {
    header('Location: edit-profile.php?photo_error=format');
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
    exit('The photo could not be saved.');
}
chmod($targetPath, 0600);
try {
    $insert = $pdo->prepare("INSERT INTO member_profile_photos (user_id, storage_key, review_status) VALUES (?, ?, 'pending')");
    $insert->execute([(int)$user['id'], $storageKey]);
} catch (Throwable $exception) {
    @unlink($targetPath);
    error_log('Rishtaywaali profile photo metadata insert failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('The photo could not be queued for review.');
}
header('Location: edit-profile.php?photo_uploaded=1');
