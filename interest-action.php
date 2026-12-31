<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login($pdo);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $user['role'] !== 'member') { http_response_code(403); exit('Member interest action unavailable.'); }
require_valid_csrf();
$action = (string)($_POST['action'] ?? '');
if (in_array($action, ['accept','decline'], true)) {
    $interestId = filter_input(INPUT_POST, 'interest_id', FILTER_VALIDATE_INT) ?: 0;
    try {
        $pdo->beginTransaction();
        $q=$pdo->prepare("SELECT id,sender_user_id,recipient_user_id,status FROM member_interests WHERE id=? AND recipient_user_id=? FOR UPDATE");
        $q->execute([$interestId,(int)$user['id']]); $interest=$q->fetch();
        if (!$interest || $interest['status']!=='pending') throw new RuntimeException('This interest is no longer pending.');
        $approval=$pdo->prepare('SELECT wali_approval_status FROM member_interests WHERE id=?');$approval->execute([$interestId]);$waliApproval=(string)$approval->fetchColumn();
        if ($action==='accept' && in_array($waliApproval,['pending','declined'],true)) throw new RuntimeException($waliApproval==='pending'?'Your wali must review this introduction first.':'Your wali did not approve this introduction.');
        if ($action==='decline') {
            $q=$pdo->prepare("UPDATE member_interests SET status='declined',responded_at=UTC_TIMESTAMP() WHERE id=?"); $q->execute([$interestId]);
            $pdo->commit(); header('Location: interests.php?tab=received&updated=declined'); exit;
        }
        $senderId=(int)$interest['sender_user_id'];
        $senderUserQ=$pdo->prepare('SELECT id,email,role,account_status,email_verified_at FROM users WHERE id=? LIMIT 1'); $senderUserQ->execute([$senderId]); $senderUser=$senderUserQ->fetch();
        $ownQ=$pdo->prepare('SELECT mp.*,u.account_status,u.email_verified_at,u.id AS user_id FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE mp.user_id=? LIMIT 1'); $ownQ->execute([(int)$user['id']]); $own=$ownQ->fetch();
        $senderProfileQ=$pdo->prepare('SELECT mp.*,u.account_status,u.email_verified_at,u.id AS user_id FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE mp.user_id=? LIMIT 1'); $senderProfileQ->execute([$senderId]); $senderProfile=$senderProfileQ->fetch();
        $acceptPlan=active_subscription($pdo,(int)$user['id']);
        if (!$senderUser || $senderUser['role']!=='member' || !$senderProfile || !$own || !$acceptPlan || $acceptPlan['account_type']!=='member' || $own['account_status']!=='active' || empty($own['email_verified_at']) || (phone_verification_enabled() && empty($own['phone_verified_at'])) || $own['profile_status']!=='active' || $own['moderation_status']!=='approved' || !can_view_member_profile($pdo,$user,$senderProfile) || !can_view_member_profile($pdo,$senderUser,$own) || profile_pair_is_blocked($pdo,$senderId,(int)$user['id'])) throw new RuntimeException('Mutual profile access is no longer available.');
        $q=$pdo->prepare("UPDATE member_interests SET status='accepted',responded_at=UTC_TIMESTAMP() WHERE id=?"); $q->execute([$interestId]);
        $q=$pdo->prepare("UPDATE member_interests SET status='accepted',responded_at=UTC_TIMESTAMP() WHERE sender_user_id=? AND recipient_user_id=? AND status='pending'"); $q->execute([(int)$user['id'],$senderId]);
        $one=min($senderId,(int)$user['id']); $two=max($senderId,(int)$user['id']);
        $q=$pdo->prepare('INSERT IGNORE INTO member_conversations(interest_id,member_one_id,member_two_id) VALUES(?,?,?)'); $q->execute([$interestId,$one,$two]);
        $pdo->commit(); header('Location: messages.php?new=1'); exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $message=$exception instanceof RuntimeException ? $exception->getMessage() : 'The interest could not be updated.';
        if (!$exception instanceof RuntimeException) error_log('Rishtaywaali interest action failed: '.$exception->getMessage());
        header('Location: interests.php?tab=received&error='.rawurlencode($message)); exit;
    }
}
$targetId = filter_input(INPUT_POST, 'target_id', FILTER_VALIDATE_INT) ?: 0;
if ($targetId < 1 || $targetId === (int)$user['id']) { http_response_code(400); exit('Invalid profile.'); }
$targetQuery = $pdo->prepare("SELECT mp.*,u.account_status,u.email_verified_at,u.id AS user_id,u.email,u.role FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE mp.user_id=? AND u.role='member' LIMIT 1");
$targetQuery->execute([$targetId]); $target=$targetQuery->fetch();
$ownQuery = $pdo->prepare("SELECT mp.*,u.account_status,u.email_verified_at,u.id AS user_id,u.email,u.role FROM member_profiles mp JOIN users u ON u.id=mp.user_id WHERE mp.user_id=? AND u.role='member' LIMIT 1");
$ownQuery->execute([(int)$user['id']]); $own=$ownQuery->fetch();
if (!$target || !$own || !can_view_member_profile($pdo,$user,$target)) { http_response_code(404); exit('Profile unavailable.'); }
$plan=active_subscription($pdo,(int)$user['id']);
if (!$plan || $plan['account_type']!=='member' || $own['account_status']!=='active' || empty($own['email_verified_at']) || (phone_verification_enabled() && empty($own['phone_verified_at'])) || $own['moderation_status']!=='approved') { http_response_code(403); exit('A verified, approved member profile and active member plan are required.'); }
if ($action==='shortlist_add' || $action==='shortlist_remove') {
    if ($action==='shortlist_add') { $q=$pdo->prepare('INSERT IGNORE INTO member_shortlists(owner_user_id,target_user_id) VALUES(?,?)'); $q->execute([(int)$user['id'],$targetId]); }
    else { $q=$pdo->prepare('DELETE FROM member_shortlists WHERE owner_user_id=? AND target_user_id=?'); $q->execute([(int)$user['id'],$targetId]); }
    header('Location: shortlist.php'); exit;
}
if ($action==='send_interest') {
    if (!can_view_member_profile($pdo,$target,$own) || profile_pair_is_blocked($pdo,(int)$user['id'],$targetId)) { http_response_code(403); exit('Interest cannot be sent for this member.'); }
    $count=$pdo->prepare('SELECT COUNT(*) FROM member_interests WHERE sender_user_id=? AND created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE)'); $count->execute([(int)$user['id']]);
    if ((int)$count->fetchColumn()>=10) { header('Location: profile.php?id='.$targetId.'&interest=rate'); exit; }
    $q=$pdo->prepare('SELECT id,status FROM member_interests WHERE sender_user_id=? AND recipient_user_id=? LIMIT 1'); $q->execute([(int)$user['id'],$targetId]); $row=$q->fetch();
    if ($row && $row['status']==='accepted') { header('Location: interests.php?tab=accepted'); exit; }
    if ($row && $row['status']==='pending') { header('Location: interests.php?tab=sent'); exit; }
    $previewAllowed=isset($_POST['wali_preview_allowed'])?1:0;
    $waliApproval='not_required';
    if($previewAllowed){$w=$pdo->prepare('SELECT 1 FROM wali_profile_access WHERE member_user_id=? AND accepted_at IS NOT NULL AND revoked_at IS NULL AND can_approve_introductions=1 LIMIT 1');$w->execute([$targetId]);if($w->fetchColumn())$waliApproval='pending';}
    if ($row) { $q=$pdo->prepare("UPDATE member_interests SET status='pending',wali_preview_allowed=?,wali_approval_status=?,wali_reviewed_by=NULL,wali_reviewed_at=NULL,responded_at=NULL,created_at=UTC_TIMESTAMP() WHERE id=?"); $q->execute([$previewAllowed,$waliApproval,(int)$row['id']]); }
    else { $q=$pdo->prepare("INSERT INTO member_interests(sender_user_id,recipient_user_id,status,wali_preview_allowed,wali_approval_status) VALUES(?,?,'pending',?,?)"); $q->execute([(int)$user['id'],$targetId,$previewAllowed,$waliApproval]); }
    header('Location: interests.php?tab=sent'); exit;
}
http_response_code(400); exit('Invalid action.');
