-- Apply once to an existing database after the profile-fields-photos migration.
ALTER TABLE users
  ADD COLUMN last_active_at DATETIME NULL AFTER account_status,
  ADD KEY idx_users_last_active (last_active_at);
ALTER TABLE member_profiles
  ADD COLUMN verification_status ENUM('unverified','verified') NOT NULL DEFAULT 'unverified' AFTER date_of_birth,
  ADD KEY idx_profiles_verification (verification_status);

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
