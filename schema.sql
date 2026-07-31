-- ============================================================================
-- SecureVault Database Schema
-- ============================================================================
-- A modern, secure password manager application.
--
-- Database : securevault
-- Engine   : InnoDB
-- Charset  : utf8mb4
--
-- This file defines the complete database structure for SecureVault.
-- It is kept in sync with the inline schema in src/Database.php.
--
-- Usage:
--   1. Create the database:
--        CREATE DATABASE securevault CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   2. Import this schema:
--        mysql -u root -p securevault < schema.sql
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Database: securevault
-- ----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `securevault`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `securevault`;

-- ----------------------------------------------------------------------------
-- Table: users
-- ----------------------------------------------------------------------------
-- Stores user account credentials and two-factor authentication settings.
-- Passwords are hashed using PHP's password_hash() (bcrypt/argon2).
-- Two-factor recovery codes are stored as JSON-encoded password hashes.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`                  VARCHAR(255) NOT NULL,
    `password_hash`             VARCHAR(255) NOT NULL,
    `two_factor_secret`         VARCHAR(64) NULL DEFAULT NULL,
    `two_factor_enabled`        TINYINT(1) NOT NULL DEFAULT 0,
    `two_factor_recovery_codes` TEXT NULL DEFAULT NULL,
    `two_factor_confirmed_at`   TIMESTAMP NULL DEFAULT NULL,
    `last_login_at`             TIMESTAMP NULL DEFAULT NULL,
    `created_at`                TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`),
    KEY `idx_users_last_login` (`last_login_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='User accounts and 2FA settings';

-- ----------------------------------------------------------------------------
-- Table: categories
-- ----------------------------------------------------------------------------
-- Organizes vault entries into user-defined categories (e.g., "Work",
-- "Personal"). Each category belongs to exactly one user.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `name`       VARCHAR(100) NOT NULL,
    `icon`       VARCHAR(50) NOT NULL DEFAULT 'fa-folder',
    `color`      VARCHAR(20) NOT NULL DEFAULT 'gray',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_categories_user_name` (`user_id`, `name`),
    KEY `idx_categories_user` (`user_id`),
    CONSTRAINT `fk_categories_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='User-defined entry categories';

-- ----------------------------------------------------------------------------
-- Table: entries
-- ----------------------------------------------------------------------------
-- The core vault table. Stores encrypted passwords, usernames, and notes.
-- All sensitive fields (username, password, notes) are encrypted at rest
-- using AES-256-CBC before being written to the database.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `entries` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NULL DEFAULT NULL,
    `title`      VARCHAR(255) NOT NULL,
    `username`   TEXT NULL DEFAULT NULL,
    `password`   TEXT NULL DEFAULT NULL,
    `notes`      TEXT NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_entries_user` (`user_id`),
    KEY `idx_entries_category` (`category_id`),
    KEY `idx_entries_updated` (`updated_at`),
    CONSTRAINT `fk_entries_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_entries_category`
        FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Encrypted vault entries (passwords, usernames, notes)';

-- ----------------------------------------------------------------------------
-- Table: webauthn_credentials
-- ----------------------------------------------------------------------------
-- Stores WebAuthn / Windows Hello credentials for passwordless and
-- biometric authentication. Each credential stores the public key
-- (PEM-encoded) and a sign counter for replay protection.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `webauthn_credentials` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `credential_id` VARCHAR(255) NOT NULL,
    `public_key`    TEXT NOT NULL,
    `sign_count`    INT NOT NULL DEFAULT 0,
    `transports`    VARCHAR(255) NULL DEFAULT NULL,
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_webauthn_credential_id` (`credential_id`),
    KEY `idx_webauthn_user` (`user_id`),
    CONSTRAINT `fk_webauthn_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='WebAuthn / Windows Hello credentials';

-- ============================================================================
-- End of Schema
-- ============================================================================
