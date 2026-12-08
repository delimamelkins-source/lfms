-- ============================================================================
-- Lost and Found Management System (LFMS)
-- Database Export & Seed Data
-- Group: Angkool and Friends (BSIT - 3A, Davao Oriental State University)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `lfms`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lfms`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `school_id` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  `api_token` VARCHAR(128) DEFAULT NULL,
  `token_expires_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_api_token` (`api_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Categories Table
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Items Table
-- ----------------------------------------------------------------------------
CREATE TABLE `items` (
  `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_name` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(200) NOT NULL,
  `date_reported` DATE NOT NULL,
  `contact_info` VARCHAR(150) NOT NULL,
  `item_type` ENUM('lost', 'found') NOT NULL,
  `status` ENUM('open', 'claimed', 'returned') NOT NULL DEFAULT 'open',
  `verification_status` ENUM('pending', 'verified') NOT NULL DEFAULT 'pending',
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  KEY `idx_items_user` (`user_id`),
  KEY `idx_items_category` (`category_id`),
  KEY `idx_items_filters` (`verification_status`, `item_type`, `status`),
  CONSTRAINT `fk_items_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_items_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seed Data: Categories
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`category_id`, `category_name`) VALUES
  (1, 'Electronics'),
  (2, 'Books'),
  (3, 'Clothing'),
  (4, 'IDs and Cards'),
  (5, 'Personal Accessories'),
  (6, 'Others');

-- ----------------------------------------------------------------------------
-- Seed Data: Users
-- Default Passwords:
--   admin@dorsu.edu.ph    -> admin123
--   meljane@dorsu.edu.ph  -> student123
--   angkool@dorsu.edu.ph  -> student123
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`user_id`, `full_name`, `school_id`, `email`, `password_hash`, `role`) VALUES
  (1, 'Student Affairs Admin', 'ADMIN-001', 'admin@dorsu.edu.ph', '$2y$10$7oMU5doCNwXAJWAWYeJ8Seepgs0DhWVmwkeXUyZx4BK/bt9OITwee', 'admin'),
  (2, 'Mel Jane Mae Delima', '2024-0101', 'meljane@dorsu.edu.ph', '$2y$10$H.yMSGFACiZFDy4liFKzFu5JP0T67L5ayAPgcCnh5Qy3CfgFTg/5q', 'student'),
  (3, 'Angkool Denzelle Tagupa', '2024-0102', 'angkool@dorsu.edu.ph', '$2y$10$H.yMSGFACiZFDy4liFKzFu5JP0T67L5ayAPgcCnh5Qy3CfgFTg/5q', 'student');

-- ----------------------------------------------------------------------------
-- Seed Data: Sample Item Reports
-- ----------------------------------------------------------------------------
INSERT INTO `items` (
  `item_id`, `item_name`, `description`, `location`, `date_reported`,
  `contact_info`, `item_type`, `status`, `verification_status`, `user_id`, `category_id`
) VALUES
  (
    1,
    'Casio fx-991EX Scientific Calculator',
    'Black and white scientific calculator with a small "MJD" sticker on the back cover.',
    'IT Building, Room 203',
    '2026-12-03',
    'meljane@dorsu.edu.ph | 0917-555-0101',
    'lost',
    'open',
    'verified',
    2,
    1
  ),
  (
    2,
    'Brown Leather Bifold Wallet',
    'Found near the cafeteria cashier. Contains minor cash and receipts (no school ID inside). Surrendered to Student Affairs Office.',
    'University Cafeteria',
    '2026-12-04',
    'Student Affairs Office, Ground Floor',
    'found',
    'open',
    'verified',
    3,
    5
  ),
  (
    3,
    'DOrSU Student ID Lace and Holder',
    'Blue university lanyard with clear plastic ID case found on a bench.',
    'Main Library Entrance',
    '2026-12-04',
    'angkool@dorsu.edu.ph',
    'found',
    'claimed',
    'verified',
    3,
    4
  ),
  (
    4,
    'Database System Concepts Workbook',
    'Spiral-bound printed workbook with yellow highlighter tabs.',
    'Main Library, 2nd Floor Study Area',
    '2026-12-05',
    'meljane@dorsu.edu.ph',
    'lost',
    'returned',
    'verified',
    2,
    2
  ),
  (
    5,
    'Blue Foldable Umbrella',
    'Compact foldable umbrella with a white plastic handle and wrist strap.',
    'Library, 2nd Floor',
    '2026-12-06',
    'angkool@dorsu.edu.ph',
    'lost',
    'open',
    'pending',
    3,
    5
  );
