<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if (!phone_verification_enabled()) {
    header('Location: edit-profile.php');
    exit;
}
if ($user['role'] !== 'member' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Member phone verification is unavailable.');
}
require_valid_csrf();
$q = $pdo->prepare('SELECT phone, phone_verified_at, phone_otp_sent_at FROM member_profiles WHERE user_id=?');
$q->execute([(int)$user['id']]);
$profile = $q->fetch();
if (!$profile || empty($profile['phone'])) {
    header('Location: edit-profile.php?phone_error=missing');
    exit;
}
if ($profile['phone_verified_at']) {
    header('Location: edit-profile.php?phone_verified=1');
    exit;
}
if ($profile['phone_otp_sent_at'] && strtotime((string)$profile['phone_otp_sent_at'] . ' UTC') > time() - 60) {
    header('Location: edit-profile.php?phone_error=wait');
    exit;
}
$sender = $privateConfig['sms_sender'] ?? null;
if (!is_callable($sender)) {
    header('Location: edit-profile.php?phone_error=unconfigured');
    exit;
}
if (!preg_match('/^\+[1-9][0-9]{7,14}$/', (string)$profile['phone'])) {
    header('Location: edit-profile.php?phone_error=format');
    exit;
}
$otp = (string)random_int(100000, 999999);
$sent = false;
try {
    $sent = (bool)$sender((string)$profile['phone'], 'Your Rishtaywaali verification code is ' . $otp . '. It expires in 10 minutes.');
} catch (Throwable $exception) {
    error_log('Rishtaywaali SMS delivery failed.');
}
if (!$sent) {
    header('Location: edit-profile.php?phone_error=delivery');
    exit;
}
$store = $pdo->prepare('UPDATE member_profiles SET phone_otp_hash=?, phone_otp_expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 10 MINUTE), phone_otp_sent_at=UTC_TIMESTAMP(), phone_otp_attempts=0 WHERE user_id=? AND phone_verified_at IS NULL');
$store->execute([password_hash($otp, PASSWORD_DEFAULT), (int)$user['id']]);
header('Location: verify-phone.php?sent=1');
