-- Apply once after the profile-fields-photos and search-saved-searches migrations.
ALTER TABLE users
  MODIFY role ENUM('member','partner','wali','admin') NOT NULL,
  ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL AFTER account_status,
  ADD COLUMN email_verification_token_hash CHAR(64) NULL AFTER email_verified_at,
  ADD COLUMN email_verification_expires_at DATETIME NULL AFTER email_verification_token_hash,
  ADD COLUMN email_verification_sent_at DATETIME NULL AFTER email_verification_expires_at;

ALTER TABLE member_profiles
  ADD COLUMN photo_verification_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified' AFTER verification_status,
  ADD COLUMN phone_verified_at DATETIME NULL AFTER phone,
  ADD COLUMN phone_otp_hash VARCHAR(255) NULL AFTER phone_verified_at,
  ADD COLUMN phone_otp_expires_at DATETIME NULL AFTER phone_otp_hash,
  ADD COLUMN phone_otp_sent_at DATETIME NULL AFTER phone_otp_expires_at,
  ADD COLUMN phone_otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER phone_otp_sent_at,
  ADD COLUMN moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER profile_status,
  ADD COLUMN moderation_note VARCHAR(500) NULL AFTER moderation_status,
  ADD COLUMN moderated_by BIGINT UNSIGNED NULL AFTER moderation_note,
  ADD COLUMN moderated_at DATETIME NULL AFTER moderated_by,
  ADD COLUMN visible_to_members TINYINT(1) NOT NULL DEFAULT 0 AFTER partner_sharing,
  ADD COLUMN visible_to_partners TINYINT(1) NOT NULL DEFAULT 0 AFTER visible_to_members,
  ADD COLUMN visible_to_wali TINYINT(1) NOT NULL DEFAULT 0 AFTER visible_to_partners,
  ADD COLUMN blur_photos TINYINT(1) NOT NULL DEFAULT 0 AFTER visible_to_wali,
  ADD COLUMN hide_photos TINYINT(1) NOT NULL DEFAULT 0 AFTER blur_photos,
  ADD KEY idx_profiles_moderation (moderation_status, profile_status),
  ADD CONSTRAINT fk_profile_moderator FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL;

UPDATE member_profiles SET visible_to_partners=partner_sharing;

ALTER TABLE member_profile_photos
  ADD COLUMN verification_status ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified' AFTER review_status,
  ADD COLUMN verification_reviewed_by BIGINT UNSIGNED NULL AFTER reviewed_at,
  ADD COLUMN verification_reviewed_at DATETIME NULL AFTER verification_reviewed_by,
  ADD KEY idx_profile_photo_verification (verification_status),
  ADD CONSTRAINT fk_profile_photo_verification_reviewer FOREIGN KEY (verification_reviewed_by) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS wali_profile_access (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  member_user_id BIGINT UNSIGNED NOT NULL,
  wali_user_id BIGINT UNSIGNED NULL,
  invited_email VARCHAR(190) NOT NULL,
  invitation_token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  accepted_at DATETIME NULL,
  revoked_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_wali_invitation_hash (invitation_token_hash),
  KEY idx_wali_access_member (member_user_id, revoked_at), KEY idx_wali_access_user (wali_user_id, revoked_at),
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
  PRIMARY KEY (id), KEY idx_profile_reports_status_created (status, created_at), KEY idx_profile_reports_target (reported_user_id, status),
  CONSTRAINT fk_profile_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_report_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_blocks (
  blocker_user_id BIGINT UNSIGNED NOT NULL,
  blocked_user_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (blocker_user_id, blocked_user_id), KEY idx_user_blocks_target (blocked_user_id, blocker_user_id),
  CONSTRAINT fk_user_block_blocker FOREIGN KEY (blocker_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_block_blocked FOREIGN KEY (blocked_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
