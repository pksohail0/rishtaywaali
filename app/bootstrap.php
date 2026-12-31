<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

$privateConfigPath = dirname(__DIR__, 2) . '/amanah-private/database.php';
if (!is_file($privateConfigPath)) {
    http_response_code(503);
    exit('Rishtaywaali is not configured. Place database.php in the private amanah-private folder beside public_html.');
}

$privateConfig = require $privateConfigPath;
$dbConfig = $privateConfig['database'] ?? [];
$dbHost = base64_decode((string)($dbConfig['host_b64'] ?? ''), true);
$dbName = base64_decode((string)($dbConfig['name_b64'] ?? ''), true);
$dbUser = base64_decode((string)($dbConfig['user_b64'] ?? ''), true);
$dbPass = base64_decode((string)($dbConfig['pass_b64'] ?? ''), true);
if (!$dbHost || !$dbName || !$dbUser || $dbPass === false) {
    http_response_code(503);
    exit('Rishtaywaali database configuration is incomplete.');
}

try {
    $pdo = new PDO(
        'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4',
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Rishtaywaali database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Rishtaywaali could not connect to its database. Check the private database configuration.');
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function member_profile_completion(array $profile, bool $hasProfilePhoto): array
{
    $sections = [
        'photo' => $hasProfilePhoto,
        'age' => trim((string)($profile['date_of_birth'] ?? '')) !== '',
        'city' => trim((string)($profile['city'] ?? '')) !== '',
        'country' => trim((string)($profile['country'] ?? '')) !== '',
        'education' => trim((string)($profile['education'] ?? '')) !== '',
        'profession' => trim((string)($profile['profession'] ?? '')) !== '',
        'sect' => trim((string)($profile['sect_madhab'] ?? '')) !== '',
        'practice' => trim((string)($profile['practice_level'] ?? '')) !== '',
        'marital_status' => trim((string)($profile['marital_status'] ?? '')) !== '',
        'family_background' => trim((string)($profile['family_background'] ?? '')) !== '',
        'future_goals' => trim((string)($profile['future_goals'] ?? '')) !== '',
        'partner_preferences' => trim((string)($profile['spouse_requirements'] ?? '')) !== ''
            || trim((string)($profile['partner_expectations'] ?? '')) !== '',
    ];
    $filled = count(array_filter($sections));
    $total = count($sections);

    return [
        'filled' => $filled,
        'total' => $total,
        'percent' => (int)round(($filled / $total) * 100),
    ];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function require_valid_csrf(): void
{
    $provided = (string)($_POST['csrf_token'] ?? '');
    if ($provided === '' || !hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('This form expired. Go back, refresh the page, and try again.');
    }
}

function public_base_url(): string
{
    global $privateConfig;
    $configured = trim((string)($privateConfig['public_base_url'] ?? ''));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL) && strncmp($configured, 'https://', 8) === 0) {
        return rtrim($configured, '/');
    }

    return 'https://rishtaywaali.com';
}

function send_transactional_email(string $to, string $subject, string $text, ?string $replyTo = null): bool
{
    global $privateConfig;
    $from = trim((string)($privateConfig['email_from'] ?? 'no-reply@rishtaywaali.com'));
    if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $headers = [
        'From' => 'Rishtaywaali <' . $from . '>',
        'Content-Type' => 'text/plain; charset=UTF-8',
    ];
    if ($replyTo !== null) {
        if (!filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $headers['Reply-To'] = $replyTo;
    }
    if (!mail($to, $subject, $text, $headers)) {
        error_log('Rishtaywaali: PHP mail did not accept a transactional email.');
        return false;
    }

    return true;
}

function send_account_verification_email(PDO $pdo, int $userId, string $email): bool
{
    $baseUrl = public_base_url();
    if ($baseUrl === '') return false;
    $token = bin2hex(random_bytes(32));
    $update = $pdo->prepare('UPDATE users SET email_verification_token_hash=?, email_verification_expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE), email_verification_sent_at=UTC_TIMESTAMP() WHERE id=? AND email_verified_at IS NULL');
    $update->execute([hash('sha256', $token), $userId]);
    $subject = 'Verify your Rishtaywaali email';
    $body = "Use this link within 30 minutes to verify your Rishtaywaali email address:\n\n" . $baseUrl . '/verify-email.php?token=' . rawurlencode($token) . "\n\nIf you did not create this account, you can ignore this email.";
    $sent = send_transactional_email($email, $subject, $body);
    if (!$sent) {
        $clear = $pdo->prepare('UPDATE users SET email_verification_token_hash=NULL, email_verification_expires_at=NULL WHERE id=? AND email_verified_at IS NULL');
        $clear->execute([$userId]);
    }
    return $sent;
}

function current_user(PDO $pdo): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId < 1) {
        return null;
    }
    $query = $pdo->prepare('SELECT id, email, role, account_status, email_verified_at, phone_e164, phone_verified_at FROM users WHERE id = ? LIMIT 1');
    $query->execute([$userId]);
    $user = $query->fetch() ?: null;
    if (!$user || $user['account_status'] === 'suspended') {
        unset($_SESSION['user_id']);
        return null;
    }
    $activity = $pdo->prepare('UPDATE users SET last_active_at=UTC_TIMESTAMP() WHERE id=? AND (last_active_at IS NULL OR last_active_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE))');
    $activity->execute([(int)$user['id']]);
    return $user;
}

function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function active_subscription(PDO $pdo, int $userId): ?array
{
    $query = $pdo->prepare(
        "SELECT s.id, s.plan_code, s.starts_at, s.ends_at, p.title, p.account_type, p.access_level, p.monthly_price_pkr
         FROM subscriptions s
         JOIN plans p ON p.code = s.plan_code
         WHERE s.user_id = ? AND s.status = 'active'
           AND s.starts_at <= UTC_TIMESTAMP() AND s.ends_at > UTC_TIMESTAMP() AND p.active = 1
         ORDER BY s.ends_at DESC LIMIT 1"
    );
    $query->execute([$userId]);
    return $query->fetch() ?: null;
}

function can_browse_profiles(PDO $pdo, array $user): bool
{
    if ($user['role'] === 'admin') {
        return true;
    }
    $subscription = active_subscription($pdo, (int)$user['id']);
    if ($user['role'] === 'member') {
        if ($subscription && $subscription['account_type'] === 'member') return true;
        $waliAccess = $pdo->prepare('SELECT 1 FROM wali_profile_access WHERE wali_user_id=? AND accepted_at IS NOT NULL AND revoked_at IS NULL LIMIT 1');
        $waliAccess->execute([(int)$user['id']]);
        return (bool)$waliAccess->fetchColumn();
    }
    if (!$subscription && $user['role'] !== 'wali') return false;
    if ($user['role'] === 'partner') {
        $partner = $pdo->prepare('SELECT approval_status FROM partner_accounts WHERE user_id = ? LIMIT 1');
        $partner->execute([(int)$user['id']]);
        $account = $partner->fetch();
        return $account
            && $account['approval_status'] === 'approved'
            && $subscription['account_type'] === 'partner'
            && (int)$subscription['access_level'] >= 2;
    }
    if ($user['role'] === 'wali') {
        $query = $pdo->prepare('SELECT 1 FROM wali_profile_access WHERE wali_user_id=? AND accepted_at IS NOT NULL AND revoked_at IS NULL LIMIT 1');
        $query->execute([(int)$user['id']]);
        return (bool)$query->fetchColumn();
    }
    return false;
}

function has_wali_profile_access(PDO $pdo, int $memberId, int $waliUserId): bool
{
    $grant = $pdo->prepare('SELECT 1 FROM wali_profile_access WHERE member_user_id=? AND wali_user_id=? AND accepted_at IS NOT NULL AND revoked_at IS NULL LIMIT 1');
    $grant->execute([$memberId, $waliUserId]);
    return (bool)$grant->fetchColumn();
}

function has_wali_introduction_review_access(PDO $pdo, int $waliUserId, int $candidateId): bool
{
    $query=$pdo->prepare("SELECT 1 FROM member_interests i JOIN wali_profile_access wa ON wa.member_user_id=i.recipient_user_id WHERE i.sender_user_id=? AND i.status='pending' AND i.wali_preview_allowed=1 AND i.wali_approval_status='pending' AND wa.wali_user_id=? AND wa.accepted_at IS NOT NULL AND wa.revoked_at IS NULL AND wa.can_approve_introductions=1 AND NOT EXISTS(SELECT 1 FROM user_blocks b WHERE (b.blocker_user_id=i.sender_user_id AND b.blocked_user_id=i.recipient_user_id) OR (b.blocker_user_id=i.recipient_user_id AND b.blocked_user_id=i.sender_user_id)) LIMIT 1");
    $query->execute([$candidateId,$waliUserId]);
    return (bool)$query->fetchColumn();
}

function wali_can_supervise_conversation(PDO $pdo, int $waliUserId, int $familyMemberId, array $conversation): bool
{
    $memberOne=(int)($conversation['member_one_id']??0);$memberTwo=(int)($conversation['member_two_id']??0);
    if (!in_array($familyMemberId,[$memberOne,$memberTwo],true)) return false;
    $otherId=$familyMemberId===$memberOne?$memberTwo:$memberOne;
    $own=$pdo->prepare('SELECT 1 FROM wali_profile_access WHERE member_user_id=? AND wali_user_id=? AND accepted_at IS NOT NULL AND revoked_at IS NULL AND can_join_chat=1 LIMIT 1');$own->execute([$familyMemberId,$waliUserId]);
    if (!$own->fetchColumn()) return false;
    $other=$pdo->prepare('SELECT 1 FROM wali_profile_access WHERE member_user_id=? AND accepted_at IS NOT NULL AND revoked_at IS NULL AND can_join_chat=1 LIMIT 1');$other->execute([$otherId]);
    return (bool)$other->fetchColumn();
}

function profile_pair_is_blocked(PDO $pdo, int $firstUserId, int $secondUserId): bool
{
    $query = $pdo->prepare('SELECT 1 FROM user_blocks WHERE (blocker_user_id=? AND blocked_user_id=?) OR (blocker_user_id=? AND blocked_user_id=?) LIMIT 1');
    $query->execute([$firstUserId, $secondUserId, $secondUserId, $firstUserId]);
    return (bool)$query->fetchColumn();
}

function contains_contact_details(string $text): bool
{
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text)) return true;
    if (preg_match('/(?:https?:\/\/|www\.)\S+|\b(?:wa\.me|t\.me)\b/i', $text)) return true;
    if (preg_match('/(?:instagram|facebook|tiktok|snapchat|telegram|twitter|linkedin|youtube|discord|whatsapp|wechat)\s*(?:id|handle|username|:|=)/i', $text)) return true;
    if (preg_match('/@[A-Z0-9_.]{2,}/i', $text)) return true;
    return (bool)preg_match('/(?<!\d)\+?(?:\d[\s().-]*){8,15}(?!\d)/', $text);
}

function contains_abusive_content(string $text): bool
{
    // Lightweight English-language screening. Reports and human moderation remain necessary.
    return (bool)preg_match('/\b(?:fuck(?:ing|ed)?|shit(?:ty)?|bitch(?:es)?|asshole(?:s)?|bastard(?:s)?|cunt(?:s)?|kill you|hurt you|blackmail|threaten(?:ing)?|send nudes|sexual favors?)\b/i', $text);
}

function phone_verification_enabled(): bool
{
    global $privateConfig;
    return is_callable($privateConfig['sms_sender'] ?? null);
}

function can_view_member_profile(PDO $pdo, array $viewer, array $profile): bool
{
    $memberId = (int)($profile['user_id'] ?? 0);
    if ($memberId < 1) return false;
    if ($viewer['role'] === 'admin' || ((int)$viewer['id'] === $memberId && $viewer['role'] === 'member')) return true;
    if (profile_pair_is_blocked($pdo, (int)$viewer['id'], $memberId)) return false;
    if (($profile['account_status'] ?? '') !== 'active'
        || ($profile['profile_status'] ?? '') !== 'active'
        || ($profile['moderation_status'] ?? '') !== 'approved'
        || empty($profile['email_verified_at'])
        || (phone_verification_enabled() && empty($profile['phone_verified_at']))) return false;
    if ($viewer['role'] === 'partner') return can_browse_profiles($pdo, $viewer) && !empty($profile['visible_to_partners']) && !empty($profile['partner_sharing']);
    if ($viewer['role'] === 'member') {
        $subscription = active_subscription($pdo, (int)$viewer['id']);
        $memberAccess = $subscription && $subscription['account_type'] === 'member' && !empty($profile['visible_to_members']);
        $waliAccess = !empty($profile['visible_to_wali']) && has_wali_profile_access($pdo, $memberId, (int)$viewer['id']);
        $introReviewAccess = has_wali_introduction_review_access($pdo,(int)$viewer['id'],$memberId);
        return (bool)($memberAccess || $waliAccess || $introReviewAccess);
    }
    if ($viewer['role']==='wali') return (!empty($profile['visible_to_wali']) && has_wali_profile_access($pdo,$memberId,(int)$viewer['id'])) || has_wali_introduction_review_access($pdo,(int)$viewer['id'],$memberId);
    return false;
}

function partner_level(PDO $pdo, array $user): int
{
    if ($user['role'] !== 'partner') {
        return 0;
    }
    $subscription = active_subscription($pdo, (int)$user['id']);
    if (!$subscription || $subscription['account_type'] !== 'partner') {
        return 0;
    }
    $partner = $pdo->prepare('SELECT approval_status FROM partner_accounts WHERE user_id = ? LIMIT 1');
    $partner->execute([(int)$user['id']]);
    $account = $partner->fetch();
    return $account && $account['approval_status'] === 'approved'
        ? (int)$subscription['access_level']
        : 0;
}

function page_start(string $title, ?array $user = null, string $brand = 'Rishtaywaali'): void
{
    $safeTitle = e($title);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . $safeTitle . ' — ' . e($brand) . '</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    $version = e(trim(file_get_contents(__DIR__ . '/release-version.txt')));
    echo '<header class="top"><div class="header-branding">'
        . '<a class="brand brand-logo-link" href="index.php"><img class="brand-logo" src="assets/rishtaywaali-logo.png" alt="Rishtaywaali Muslim Matrimonials"></a>'
        . '<span class="release-version">' . $version . '</span></div><nav>';
    if ($user) {
        echo '<a href="dashboard.php">Dashboard</a><a href="profiles.php">Profiles</a><a href="edit-profile.php">My profile</a>';
        if ($user['role'] === 'member') echo '<a href="interests.php">Interests</a><a href="messages.php">Chats</a>';
        if (in_array($user['role'], ['member','wali'], true)) echo '<a href="wali-dashboard.php">Wali view</a>';
        if ($user['role'] === 'admin') {
            echo '<a href="admin.php">Admin</a>';
        }
        echo '<a href="contact.php">Contact Us</a><a href="logout.php">Log out</a>';
    } else {
        echo '<a href="index.php#plans">Plans</a><a href="contact.php">Contact Us</a><a href="login.php">Log in</a><a class="nav-join" href="register.php">Join</a>';
    }
    echo '</nav></header><main class="container">';
}

function page_end(string $brand = 'Rishtaywaali'): void
{
    echo '</main><footer class="footer"><div>' . e($brand) . ' &middot; Trust, respect, and meaningful introductions</div><nav class="footer-links" aria-label="Policies and support">'
        . site_footer_links() . '</nav></footer></body></html>';
}

function site_footer_links(): string
{
    $links = [
        'Terms' => '/info.php?page=terms',
        'Privacy' => '/info.php?page=privacy',
        'Refunds' => '/info.php?page=refunds',
        'Contact Us' => '/contact.php',
        'Help / FAQ' => '/info.php?page=help',
        'Safety Center' => '/info.php?page=safety',
        'Community Guidelines' => '/info.php?page=guidelines',
        'Administration' => '/admin.php',
    ];

    $items = '';
    foreach ($links as $label => $href) {
        $items .= '<a href="' . e($href) . '">' . e($label) . '</a>';
    }

    return $items;
}
