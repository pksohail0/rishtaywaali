-- Upgrade an existing Amanah MVP database once.
-- Fresh installs should import install/amanah-schema.sql instead.
ALTER TABLE member_profiles
  ADD COLUMN height_cm SMALLINT UNSIGNED NULL AFTER date_of_birth,
  ADD COLUMN marital_status VARCHAR(60) NULL AFTER height_cm,
  ADD COLUMN children_status VARCHAR(80) NULL AFTER marital_status,
  ADD COLUMN sect_madhab VARCHAR(120) NULL AFTER children_status,
  ADD COLUMN practice_level VARCHAR(120) NULL AFTER sect_madhab,
  ADD COLUMN languages VARCHAR(300) NULL AFTER practice_level,
  ADD COLUMN nationality VARCHAR(120) NULL AFTER languages,
  ADD COLUMN residence_country VARCHAR(120) NULL AFTER nationality,
  ADD COLUMN income_range VARCHAR(120) NULL AFTER profession,
  ADD COLUMN family_background TEXT NULL AFTER income_range,
  ADD COLUMN marriage_timeline VARCHAR(120) NULL AFTER family_background,
  ADD COLUMN relocation_willingness VARCHAR(80) NULL AFTER marriage_timeline,
  ADD COLUMN spouse_requirements TEXT NULL AFTER relocation_willingness,
  ADD COLUMN partner_expectations TEXT NULL AFTER about;

CREATE TABLE IF NOT EXISTS member_profile_photos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  storage_key CHAR(36) NOT NULL,
  review_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_profile_photo_storage (storage_key),
  KEY idx_profile_photo_owner_status (user_id, review_status),
  KEY idx_profile_photo_review_status (review_status, created_at),
  CONSTRAINT fk_profile_photo_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_profile_photo_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
