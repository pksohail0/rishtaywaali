-- Amanah MVP schema for MySQL 8 / MariaDB 10.5+
-- Import this into the database created in cPanel. It does not create a database or database user.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('member','partner','wali','admin') NOT NULL,
  account_status ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  email_verification_token_hash CHAR(64) NULL,
  email_verification_expires_at DATETIME NULL,
  email_verification_sent_at DATETIME NULL,
  phone_e164 VARCHAR(40) NULL,
  phone_verified_at DATETIME NULL,
  last_active_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_phone (phone_e164),
  KEY idx_users_role_status (role, account_status),
  KEY idx_users_last_active (last_active_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_profiles (
  user_id BIGINT UNSIGNED NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  gender VARCHAR(40) NULL,
  date_of_birth DATE NULL,
  verification_status ENUM('unverified','verified') NOT NULL DEFAULT 'unverified',
  photo_verification_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  phone_verified_at DATETIME NULL,
  phone_otp_hash VARCHAR(255) NULL,
  phone_otp_expires_at DATETIME NULL,
  phone_otp_sent_at DATETIME NULL,
  phone_otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  height_cm SMALLINT UNSIGNED NULL,
  marital_status VARCHAR(60) NULL,
  children_status VARCHAR(80) NULL,
  sect_madhab VARCHAR(120) NULL,
  practice_level VARCHAR(120) NULL,
  languages VARCHAR(300) NULL,
  nationality VARCHAR(120) NULL,
  residence_country VARCHAR(120) NULL,
  city VARCHAR(120) NULL,
  country VARCHAR(120) NOT NULL DEFAULT 'Pakistan',
  education VARCHAR(160) NULL,
  profession VARCHAR(160) NULL,
  income_range VARCHAR(120) NULL,
  family_background TEXT NULL,
  marriage_timeline VARCHAR(120) NULL,
  future_goals TEXT NULL,
  relocation_willingness VARCHAR(80) NULL,
  spouse_requirements TEXT NULL,
  about TEXT NULL,
  partner_expectations TEXT NULL,
  phone VARCHAR(40) NULL,
  profile_status ENUM('draft','active','hidden') NOT NULL DEFAULT 'draft',
  moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  moderation_note VARCHAR(500) NULL,
  moderated_by BIGINT UNSIGNED NULL,
  moderated_at DATETIME NULL,
  partner_sharing TINYINT(1) NOT NULL DEFAULT 0,
  visible_to_members TINYINT(1) NOT NULL DEFAULT 0,
  visible_to_partners TINYINT(1) NOT NULL DEFAULT 0,
  visible_to_wali TINYINT(1) NOT NULL DEFAULT 0,
  blur_photos TINYINT(1) NOT NULL DEFAULT 0,
  hide_photos TINYINT(1) NOT NULL DEFAULT 0,
  sharing_consent_at DATETIME NULL,
  sharing_notice_version VARCHAR(30) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  KEY idx_profiles_visibility (profile_status, partner_sharing, city),
  KEY idx_profiles_verification (verification_status),
  KEY idx_profiles_moderation (moderation_status, profile_status),
  CONSTRAINT fk_profile_moderator FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_searches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  criteria_json TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_saved_searches_user_updated (user_id, updated_at),
  CONSTRAINT fk_saved_search_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_profile_photos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  storage_key CHAR(36) NOT NULL,
  review_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  verification_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  verification_selfie TINYINT(1) NOT NULL DEFAULT 0,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  verification_reviewed_by BIGINT UNSIGNED NULL,
  verification_reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_profile_photo_storage (storage_key),
  KEY idx_profile_photo_owner_status (user_id, review_status),
  KEY idx_profile_photo_review_status (review_status, created_at),
  KEY idx_profile_photo_verification (verification_status),
  CONSTRAINT fk_profile_photo_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_photo_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_profile_photo_verification_reviewer FOREIGN KEY (verification_reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wali_profile_access (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_user_id BIGINT UNSIGNED NOT NULL,
  wali_user_id BIGINT UNSIGNED NULL,
  invite_channel ENUM('email','phone') NOT NULL DEFAULT 'email',
  invited_email VARCHAR(190) NULL,
  invited_phone VARCHAR(40) NULL,
  invitation_token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  accepted_at DATETIME NULL,
  revoked_at DATETIME NULL,
  can_view_shortlist TINYINT(1) NOT NULL DEFAULT 0,
  can_approve_introductions TINYINT(1) NOT NULL DEFAULT 0,
  can_join_chat TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wali_invitation_hash (invitation_token_hash),
  KEY idx_wali_access_member (member_user_id, revoked_at),
  KEY idx_wali_access_user (wali_user_id, revoked_at),
  CONSTRAINT fk_wali_access_member FOREIGN KEY (member_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wali_access_wali FOREIGN KEY (wali_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reporter_user_id BIGINT UNSIGNED NOT NULL,
  reported_user_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(80) NOT NULL,
  details TEXT NULL,
  status ENUM('pending','reviewing','resolved','dismissed') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_profile_reports_status_created (status, created_at),
  KEY idx_profile_reports_target (reported_user_id, status),
  CONSTRAINT fk_profile_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_report_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_blocks (
  blocker_user_id BIGINT UNSIGNED NOT NULL,
  blocked_user_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (blocker_user_id, blocked_user_id),
  KEY idx_user_blocks_target (blocked_user_id, blocker_user_id),
  CONSTRAINT fk_user_block_blocker FOREIGN KEY (blocker_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_block_blocked FOREIGN KEY (blocked_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_interests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sender_user_id BIGINT UNSIGNED NOT NULL,
  recipient_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined','withdrawn') NOT NULL DEFAULT 'pending',
  wali_preview_allowed TINYINT(1) NOT NULL DEFAULT 0,
  wali_approval_status ENUM('not_required','pending','approved','declined') NOT NULL DEFAULT 'not_required',
  wali_reviewed_by BIGINT UNSIGNED NULL,
  wali_reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  responded_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_member_interest_pair (sender_user_id, recipient_user_id),
  KEY idx_member_interest_inbox (recipient_user_id, status, updated_at),
  KEY idx_member_interest_sender (sender_user_id, status, updated_at),
  CONSTRAINT fk_interest_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_interest_recipient FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_interest_wali_reviewer FOREIGN KEY (wali_reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_shortlists (
  owner_user_id BIGINT UNSIGNED NOT NULL,
  target_user_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (owner_user_id, target_user_id),
  CONSTRAINT fk_shortlist_owner FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_shortlist_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_conversations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  interest_id BIGINT UNSIGNED NOT NULL,
  member_one_id BIGINT UNSIGNED NOT NULL,
  member_two_id BIGINT UNSIGNED NOT NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_conversation_interest (interest_id),
  UNIQUE KEY uq_conversation_pair (member_one_id, member_two_id),
  KEY idx_conversation_member_one (member_one_id, status),
  KEY idx_conversation_member_two (member_two_id, status),
  CONSTRAINT fk_conversation_interest FOREIGN KEY (interest_id) REFERENCES member_interests(id) ON DELETE CASCADE,
  CONSTRAINT fk_conversation_member_one FOREIGN KEY (member_one_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_conversation_member_two FOREIGN KEY (member_two_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS member_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_user_id BIGINT UNSIGNED NOT NULL,
  message_text TEXT NOT NULL,
  moderation_status ENUM('sent','pending_review','rejected') NOT NULL DEFAULT 'sent',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  moderated_by BIGINT UNSIGNED NULL,
  moderated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_messages_conversation_time (conversation_id, created_at),
  KEY idx_messages_moderation_time (moderation_status, created_at),
  CONSTRAINT fk_message_conversation FOREIGN KEY (conversation_id) REFERENCES member_conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_message_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_message_moderator FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partner_accounts (
  user_id BIGINT UNSIGNED NOT NULL,
  business_name VARCHAR(180) NOT NULL,
  requested_level TINYINT UNSIGNED NOT NULL,
  approval_status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
  approved_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  KEY idx_partner_approval (approval_status),
  CONSTRAINT fk_partner_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
  code VARCHAR(32) NOT NULL,
  title VARCHAR(100) NOT NULL,
  account_type ENUM('member','partner') NOT NULL,
  access_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
  monthly_price_pkr DECIMAL(10,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (code),
  KEY idx_plans_type_active (account_type, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO plans (code, title, account_type, access_level, monthly_price_pkr, active) VALUES
  ('member', 'Member', 'member', 0, 2000.00, 1),
  ('partner_1', 'Partner Level 1', 'partner', 1, 5000.00, 1),
  ('partner_2', 'Partner Level 2', 'partner', 2, 8000.00, 1),
  ('partner_3', 'Partner Level 3', 'partner', 3, 10000.00, 1)
ON DUPLICATE KEY UPDATE
  title = VALUES(title),
  account_type = VALUES(account_type),
  access_level = VALUES(access_level),
  monthly_price_pkr = VALUES(monthly_price_pkr),
  active = VALUES(active);

CREATE TABLE IF NOT EXISTS subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  plan_code VARCHAR(32) NOT NULL,
  status ENUM('pending_payment','active','expired','cancelled') NOT NULL DEFAULT 'pending_payment',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_subscriptions_user_status (user_id, status, ends_at),
  CONSTRAINT fk_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_subscriptions_plan FOREIGN KEY (plan_code) REFERENCES plans(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  subscription_id BIGINT UNSIGNED NOT NULL,
  amount_pkr DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(80) NULL,
  payment_reference VARCHAR(190) NULL,
  status ENUM('pending','confirmed','rejected','refunded') NOT NULL DEFAULT 'pending',
  confirmed_by BIGINT UNSIGNED NULL,
  confirmed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_payments_status_created (status, created_at),
  CONSTRAINT fk_payments_subscription FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_admin FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_access_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NOT NULL,
  profile_user_id BIGINT UNSIGNED NOT NULL,
  accessed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_access_profile_time (profile_user_id, accessed_at),
  KEY idx_access_actor_time (actor_user_id, accessed_at),
  CONSTRAINT fk_access_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_access_profile FOREIGN KEY (profile_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  target_type VARCHAR(80) NOT NULL,
  target_id BIGINT UNSIGNED NULL,
  details VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_admin_audit_time (created_at),
  CONSTRAINT fk_admin_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
