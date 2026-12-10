-- ============================================
-- ERP System Database Setup
-- CodeIgniter 4 Application
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS erp_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE erp_system;

-- ============================================
-- Table: migrations
-- ============================================
CREATE TABLE IF NOT EXISTS migrations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  version VARCHAR(255) NOT NULL,
  class VARCHAR(255) NOT NULL,
  `group` VARCHAR(255) NOT NULL,
  namespace VARCHAR(255) NOT NULL,
  `time` INT NOT NULL,
  batch INT UNSIGNED NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Table: users
-- ============================================
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  role ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
  status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  last_login DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY username (username),
  UNIQUE KEY email (email),
  KEY idx_username (username),
  KEY idx_email (email),
  KEY idx_role (role),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insert Default Users
-- ============================================

-- Admin User (username: admin, password: admin123)
INSERT INTO users (username, email, password, full_name, phone, role, status, created_at, updated_at) VALUES
('admin', 'admin@erpsystem.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', '0812345678', 'admin', 'active', NOW(), NOW());

-- Manager User (username: manager, password: manager123)
INSERT INTO users (username, email, password, full_name, phone, role, status, created_at, updated_at) VALUES
('manager', 'manager@erpsystem.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Manager', '0812345679', 'manager', 'active', NOW(), NOW());

-- ============================================
-- Migration Record
-- ============================================
INSERT INTO migrations (version, class, `group`, namespace, `time`, batch) VALUES
('2026-12-05-045203', 'App\\Database\\Migrations\\CreateUsersTable', 'default', 'App', UNIX_TIMESTAMP(), 1);

-- ============================================
-- Success Message
-- ============================================
SELECT 'Database setup completed successfully!' AS Message;
SELECT COUNT(*) AS TotalUsers FROM users;
