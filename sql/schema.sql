CREATE DATABASE IF NOT EXISTS visitor_mgmt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE visitor_mgmt;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visitors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  company VARCHAR(120) DEFAULT NULL,
  purpose VARCHAR(255) DEFAULT NULL,
  host_name VARCHAR(120) DEFAULT NULL,
  qr_code VARCHAR(64) NOT NULL UNIQUE,
  notes TEXT DEFAULT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_visitors_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visitor_id INT UNSIGNED NOT NULL,
  check_in_at DATETIME NOT NULL,
  check_out_at DATETIME DEFAULT NULL,
  entrance VARCHAR(80) DEFAULT 'Main Entrance',
  status ENUM('inside','checked_out','pending') NOT NULL DEFAULT 'inside',
  checked_in_by INT UNSIGNED DEFAULT NULL,
  notes VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_visits_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
  CONSTRAINT fk_visits_user FOREIGN KEY (checked_in_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_visits_status (status),
  INDEX idx_visits_checkin (check_in_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blacklist (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  reason VARCHAR(255) NOT NULL,
  created_by INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_blacklist_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(80) NOT NULL,
  details TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_logs_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL
) ENGINE=InnoDB;

INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$o83QdUl0kqgpQ.TqcKNFV.VR4p7KhOQSKbpYyThd/mqGVLXXvsFua', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE password = VALUES(password), full_name = VALUES(full_name), role = VALUES(role);

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'GateKeep Visitor'),
('company_name', 'Acme Facilities'),
('timezone', 'Asia/Kuala_Lumpur'),
('default_entrance', 'Main Entrance'),
('require_checkout', '1'),
('language', 'en')
ON DUPLICATE KEY UPDATE setting_key = setting_key;