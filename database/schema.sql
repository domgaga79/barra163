CREATE TABLE b163_meta (
  meta_key VARCHAR(60) PRIMARY KEY,
  meta_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL,
  active TINYINT NOT NULL DEFAULT 1,
  must_change_password TINYINT NOT NULL DEFAULT 0,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_guests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  document_type VARCHAR(20) NOT NULL DEFAULT 'cpf',
  document VARCHAR(60) NOT NULL DEFAULT '',
  birthdate DATE NULL,
  gender VARCHAR(20) NOT NULL DEFAULT 'nao_informado',
  nationality VARCHAR(80) NOT NULL DEFAULT 'Brasil',
  email VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  notes TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_guest_name (name), INDEX idx_guest_document (document)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  type VARCHAR(25) NOT NULL,
  floor VARCHAR(60) NOT NULL DEFAULT '',
  notes VARCHAR(255) NOT NULL DEFAULT '',
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  code VARCHAR(60) NOT NULL,
  capacity INT UNSIGNED NOT NULL DEFAULT 1,
  rate_cents BIGINT NOT NULL DEFAULT 0,
  cleaning_status VARCHAR(20) NOT NULL DEFAULT 'clean',
  cleaning_note VARCHAR(255) NOT NULL DEFAULT '',
  active TINYINT NOT NULL DEFAULT 1,
  UNIQUE KEY uniq_room_code (room_id,code),
  CONSTRAINT fk_unit_room FOREIGN KEY (room_id) REFERENCES b163_rooms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  guest_id INT UNSIGNED NOT NULL,
  checkin DATE NOT NULL,
  checkout DATE NOT NULL,
  pax INT UNSIGNED NOT NULL DEFAULT 1,
  source VARCHAR(25) NOT NULL DEFAULT 'direto',
  status VARCHAR(25) NOT NULL DEFAULT 'confirmed',
  discount_cents BIGINT NOT NULL DEFAULT 0,
  notes TEXT NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  checked_in_at DATETIME NULL,
  checked_out_at DATETIME NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reservation_dates (checkin,checkout,status),
  CONSTRAINT fk_res_guest FOREIGN KEY (guest_id) REFERENCES b163_guests(id),
  CONSTRAINT fk_res_creator FOREIGN KEY (created_by) REFERENCES b163_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_reservation_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  nightly_cents BIGINT NOT NULL,
  nights INT UNSIGNED NOT NULL,
  UNIQUE KEY uniq_res_unit (reservation_id,unit_id),
  INDEX idx_ru_unit (unit_id,reservation_id),
  CONSTRAINT fk_ru_res FOREIGN KEY (reservation_id) REFERENCES b163_reservations(id),
  CONSTRAINT fk_ru_unit FOREIGN KEY (unit_id) REFERENCES b163_units(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_reservation_guests (
  reservation_id INT UNSIGNED NOT NULL,
  guest_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (reservation_id,guest_id),
  CONSTRAINT fk_rg_res FOREIGN KEY (reservation_id) REFERENCES b163_reservations(id),
  CONSTRAINT fk_rg_guest FOREIGN KEY (guest_id) REFERENCES b163_guests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_charges (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL,
  description VARCHAR(180) NOT NULL,
  amount_cents BIGINT NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_charge_res FOREIGN KEY (reservation_id) REFERENCES b163_reservations(id),
  CONSTRAINT fk_charge_user FOREIGN KEY (created_by) REFERENCES b163_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'receive',
  amount_cents BIGINT NOT NULL,
  method VARCHAR(25) NOT NULL,
  note VARCHAR(180) NOT NULL DEFAULT '',
  idempotency_key VARCHAR(80) NOT NULL UNIQUE,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_by INT UNSIGNED NOT NULL,
  CONSTRAINT fk_payment_res FOREIGN KEY (reservation_id) REFERENCES b163_reservations(id),
  CONSTRAINT fk_payment_user FOREIGN KEY (created_by) REFERENCES b163_users(id),
  INDEX idx_payment_date (paid_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  description VARCHAR(180) NOT NULL,
  category VARCHAR(40) NOT NULL,
  amount_cents BIGINT NOT NULL,
  method VARCHAR(25) NOT NULL,
  paid_on DATE NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_expense_user FOREIGN KEY (created_by) REFERENCES b163_users(id),
  INDEX idx_expense_date (paid_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_blocks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  unit_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  reason VARCHAR(180) NOT NULL,
  cancelled TINYINT NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_block_unit FOREIGN KEY (unit_id) REFERENCES b163_units(id),
  CONSTRAINT fk_block_user FOREIGN KEY (created_by) REFERENCES b163_users(id),
  INDEX idx_blocks_period (unit_id,start_date,end_date,cancelled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  entity VARCHAR(40) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  detail TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE b163_login_attempts (
  key_hash CHAR(64) PRIMARY KEY,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  window_at DATETIME NOT NULL,
  locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

