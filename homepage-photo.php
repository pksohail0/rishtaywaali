<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/homepage-previews.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
$key = $_GET['key'] ?? '';
if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key) || !homepage_previews_available($pdo)) {
    http_response_code(404);
    exit;
}
$query = $pdo->prepare('SELECT photo.jpeg ' . HOMEPAGE_PROFILE_PREVIEWS . ' AND hp.public_key = ?');
$query->execute([$key]);
$photo = $query->fetchColumn();
if ($photo === false) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
echo $photo;
