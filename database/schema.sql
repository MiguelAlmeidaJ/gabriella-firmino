CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questionnaire_responses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    submission_key CHAR(64) NOT NULL UNIQUE,
    bride VARCHAR(180) NOT NULL,
    groom VARCHAR(180) NOT NULL,
    wedding_date DATE NOT NULL,
    venue VARCHAR(255) NOT NULL,
    phone VARCHAR(60) NULL,
    answers JSON NOT NULL,
    read_at DATETIME NULL,
    status ENUM('new','pending','responded','accepted','declined') NOT NULL DEFAULT 'new',
    event_value DECIMAL(12,2) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wedding_date (wedding_date),
    INDEX idx_read_at (read_at),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_key CHAR(64) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
