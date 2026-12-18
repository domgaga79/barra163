CREATE TABLE IF NOT EXISTS b163_public_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL UNIQUE,
  owner_id INT UNSIGNED NOT NULL,
  submission_hash CHAR(64) NOT NULL UNIQUE,
  request_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_public_owner (owner_id,created_at),
  INDEX idx_public_ip (ip_hash,created_at),
  CONSTRAINT fk_public_reservation FOREIGN KEY (reservation_id) REFERENCES b163_reservations(id),
  CONSTRAINT fk_public_owner FOREIGN KEY (owner_id) REFERENCES b163_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS b163_public_limits (
  ip_hash CHAR(64) PRIMARY KEY,
  touched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

