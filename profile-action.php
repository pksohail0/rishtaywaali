<?php
require __DIR__ . '/app/bootstrap.php'; $user=require_login($pdo);
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit; }
require_valid_csrf(); $target=filter_input(INPUT_POST,'target_id',FILTER_VALIDATE_INT)?:0; $action=(string)($_POST['action']??'');
if ($target<1 || $target===(int)$user['id']) { http_response_code(400); exit('Invalid profile.'); }
$q=$pdo->prepare('SELECT id FROM users WHERE id=? AND role=\'member\''); $q->execute([$target]); if (!$q->fetchColumn()) { http_response_code(404); exit('Profile unavailable.'); }
if ($action==='block') { $block=$pdo->prepare('INSERT IGNORE INTO user_blocks(blocker_user_id,blocked_user_id) VALUES(?,?)'); $block->execute([(int)$user['id'],$target]); header('Location: profiles.php?blocked=1'); exit; }
if ($action==='report') { $reason=(string)($_POST['reason']??'other'); if (!in_array($reason,['inappropriate','contact_sharing','fake_profile','harassment','other'],true)) $reason='other'; $details=trim((string)($_POST['details']??'')); $report=$pdo->prepare('INSERT INTO profile_reports(reporter_user_id,reported_user_id,reason,details) VALUES(?,?,?,?)'); $report->execute([(int)$user['id'],$target,$reason,substr($details,0,1000)]); header('Location: profile.php?id='.$target.'&reported=1'); exit; }
http_response_code(400); exit('Invalid action.');

