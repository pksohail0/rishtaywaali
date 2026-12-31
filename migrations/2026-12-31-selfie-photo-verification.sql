ALTER TABLE member_profile_photos
  ADD COLUMN verification_selfie TINYINT(1) NOT NULL DEFAULT 0 AFTER verification_status;
