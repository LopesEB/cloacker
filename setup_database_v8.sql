-- CloakerPro v8 Database Setup
-- Run this SQL on your MySQL/MariaDB database

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── USERS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100) DEFAULT '',
  `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── SETUP TOKENS ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `setup_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `token` VARCHAR(100) NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `used_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── DOMAINS (CAMPAIGNS) ─────────────────────────────────
CREATE TABLE IF NOT EXISTS `domains` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `real_url` TEXT NOT NULL,
  `safe_url` TEXT NOT NULL,
  `allow_mobile` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_desktop` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_android` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_iphone` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_ipad` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_windows` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_mac` TINYINT(1) NOT NULL DEFAULT 0,
  `allow_linux` TINYINT(1) NOT NULL DEFAULT 0,
  `allowed_countries` JSON DEFAULT NULL,
  `blocked_referers` JSON DEFAULT NULL,
  `block_fb_library` TINYINT(1) NOT NULL DEFAULT 1,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── LINKS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `links` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `domain_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `code` VARCHAR(20) NOT NULL,
  `label` VARCHAR(255) DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_domain_id` (`domain_id`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── ACCESS LOGS ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `access_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `link_code` VARCHAR(20) DEFAULT NULL,
  `domain_id` INT UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `country_code` VARCHAR(5) DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `referer` VARCHAR(500) DEFAULT NULL,
  `device_type` VARCHAR(20) DEFAULT 'unknown',
  `os_type` VARCHAR(20) DEFAULT 'other',
  `is_fb_library` TINYINT(1) NOT NULL DEFAULT 0,
  `is_blocked` TINYINT(1) NOT NULL DEFAULT 0,
  `block_reason` VARCHAR(255) DEFAULT NULL,
  `destination` ENUM('real','safe','blocked') NOT NULL DEFAULT 'safe',
  `accessed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_domain_id` (`domain_id`),
  KEY `idx_accessed_at` (`accessed_at`),
  KEY `idx_destination` (`destination`),
  KEY `idx_domain_date` (`domain_id`, `accessed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── BLOCKED IPS ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `blocked_ips` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `domain_id` INT UNSIGNED DEFAULT NULL,
  `blocked_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ip_domain` (`ip`, `domain_id`),
  KEY `idx_ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── SETTINGS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `config_key` VARCHAR(100) NOT NULL,
  `config_value` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_config_key` (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── DEFAULT SETTINGS ─────────────────────────────────────
INSERT IGNORE INTO `settings` (`config_key`, `config_value`) VALUES
('default_safe_url', 'https://www.google.com'),
('timezone', 'America/Sao_Paulo'),
('site_logo', ''),
('base_url', 'https://upproclk.online');

-- ── DEFAULT SETUP TOKEN ──────────────────────────────────
INSERT IGNORE INTO `setup_tokens` (`token`, `used`, `created_by`) VALUES
('SETUP_INITIAL_2024', 0, NULL);

SET FOREIGN_KEY_CHECKS = 1;

-- ═══════════════════════════════════════════════════════════
-- MIGRATION from v4/v5: Run these if upgrading from previous version
-- ═══════════════════════════════════════════════════════════
-- ALTER TABLE `domains` ADD COLUMN `user_id` INT UNSIGNED DEFAULT NULL AFTER `id`;
-- ALTER TABLE `domains` ADD KEY `idx_user_id` (`user_id`);
-- ALTER TABLE `links` ADD COLUMN `user_id` INT UNSIGNED DEFAULT NULL AFTER `domain_id`;
-- ALTER TABLE `links` ADD KEY `idx_user_id` (`user_id`);
-- ALTER TABLE `domains` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- ═══════════════════════════════════════════════════════════
-- PERFORMANCE INDEXES for v8
-- ═══════════════════════════════════════════════════════════
-- These improve query speed for dashboard and metrics
-- NOTE: Run each ALTER separately if you get duplicate key errors
ALTER TABLE `access_logs` ADD INDEX `idx_dest_date` (`destination`, `accessed_at`);
ALTER TABLE `access_logs` ADD INDEX `idx_ip` (`ip`);
ALTER TABLE `access_logs` ADD INDEX `idx_link_code` (`link_code`);
ALTER TABLE `blocked_ips` ADD INDEX `idx_ip_domain` (`ip`, `domain_id`);
