-- Apply once after the Phase 5 interest-messaging migration.
ALTER TABLE users
  ADD COLUMN phone_e164 VARCHAR(40) NULL AFTER email_verification_sent_at,
  ADD COLUMN phone_verified_at DATETIME NULL AFTER phone_e164,
  ADD UNIQUE KEY uq_users_phone (phone_e164);

ALTER TABLE wali_profile_access
  MODIFY invited_email VARCHAR(190) NULL,
  ADD COLUMN invite_channel ENUM('email','phone') NOT NULL DEFAULT 'email' AFTER wali_user_id,
  ADD COLUMN invited_phone VARCHAR(40) NULL AFTER invited_email,
  ADD COLUMN can_view_shortlist TINYINT(1) NOT NULL DEFAULT 0 AFTER revoked_at,
  ADD COLUMN can_approve_introductions TINYINT(1) NOT NULL DEFAULT 0 AFTER can_view_shortlist,
  ADD COLUMN can_join_chat TINYINT(1) NOT NULL DEFAULT 0 AFTER can_approve_introductions;

ALTER TABLE member_interests
  ADD COLUMN wali_preview_allowed TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
  ADD COLUMN wali_approval_status ENUM('not_required','pending','approved','declined') NOT NULL DEFAULT 'not_required' AFTER wali_preview_allowed,
  ADD COLUMN wali_reviewed_by BIGINT UNSIGNED NULL AFTER wali_approval_status,
  ADD COLUMN wali_reviewed_at DATETIME NULL AFTER wali_reviewed_by,
  ADD CONSTRAINT fk_interest_wali_reviewer FOREIGN KEY (wali_reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
