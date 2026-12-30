-- Apply once after 2026-12-28-verification-privacy.sql.
CREATE TABLE IF NOT EXISTS member_interests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sender_user_id BIGINT UNSIGNED NOT NULL,
  recipient_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined','withdrawn') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  responded_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_member_interest_pair (sender_user_id, recipient_user_id),
  KEY idx_member_interest_inbox (recipient_user_id, status, updated_at),
  KEY idx_member_interest_sender (sender_user_id, status, updated_at),
  CONSTRAINT fk_interest_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_interest_recipient FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE CASCADE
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
