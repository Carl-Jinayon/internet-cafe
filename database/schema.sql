-- ============================================================
-- Internet Cafe System - Database Schema
-- ============================================================
-- Run this file to create the database and all required tables.
-- Command: mysql -u root -p < database/schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `internet_cafe_data`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `internet_cafe_data`;

-- --------------------------------------------------------
-- Table: users
-- Stores both admin and customer accounts
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `user_id`    INT(11)      NOT NULL AUTO_INCREMENT,
    `username`   VARCHAR(50)  NOT NULL UNIQUE,
    `password`   VARCHAR(255) NOT NULL,           -- bcrypt hashed
    `full_name`  VARCHAR(100) NOT NULL,
    `email`      VARCHAR(100)          DEFAULT NULL,
    `user_type`  ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    `balance`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    INDEX `idx_username` (`username`),
    INDEX `idx_user_type` (`user_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: stations
-- Represents individual computer stations in the cafe
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stations` (
    `station_id`   INT(11)     NOT NULL AUTO_INCREMENT,
    `station_name` VARCHAR(50) NOT NULL,
    `status`       ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available',
    `hourly_rate`  DECIMAL(10,2) NOT NULL DEFAULT 30.00,
    `created_at`   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`station_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: sessions
-- Tracks active and completed internet sessions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
    `session_id`  INT(11)    NOT NULL AUTO_INCREMENT,
    `user_id`     INT(11)    NOT NULL,
    `station_id`  INT(11)    NOT NULL,
    `start_time`  TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `end_time`    TIMESTAMP           DEFAULT NULL,
    `duration`    INT(11)             DEFAULT NULL COMMENT 'Duration in minutes',
    `cost`        DECIMAL(10,2)       DEFAULT NULL,
    `status`      ENUM('active','completed','terminated') NOT NULL DEFAULT 'active',
    `created_at`  TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`session_id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_station_id` (`station_id`),
    INDEX `idx_status` (`status`),
    CONSTRAINT `fk_sessions_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sessions_station` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: payments
-- Records all payment transactions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
    `payment_id`     INT(11)       NOT NULL AUTO_INCREMENT,
    `user_id`        INT(11)       NOT NULL,
    `session_id`     INT(11)                DEFAULT NULL,
    `amount`         DECIMAL(10,2) NOT NULL,
    `payment_type`   ENUM('top_up','session_charge') NOT NULL,
    `payment_method` VARCHAR(50)            DEFAULT 'cash',
    `notes`          TEXT                   DEFAULT NULL,
    `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`payment_id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_session_id` (`session_id`),
    CONSTRAINT `fk_payments_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`    (`user_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payments_session` FOREIGN KEY (`session_id`) REFERENCES `sessions` (`session_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Seed Data
-- ============================================================

-- Default admin account
-- Password: admin123 (change this immediately after first login!)
INSERT IGNORE INTO `users` (`username`, `password`, `full_name`, `user_type`, `balance`)
VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'System Administrator',
    'admin',
    0.00
);

-- Sample stations
INSERT IGNORE INTO `stations` (`station_name`, `status`, `hourly_rate`) VALUES
    ('Station 01', 'available', 30.00),
    ('Station 02', 'available', 30.00),
    ('Station 03', 'available', 30.00),
    ('Station 04', 'available', 30.00),
    ('Station 05', 'available', 30.00),
    ('Station 06', 'available', 30.00),
    ('Station 07', 'available', 30.00),
    ('Station 08', 'available', 30.00),
    ('Station 09', 'available', 30.00),
    ('Station 10', 'available', 30.00);
