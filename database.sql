-- ============================================================
-- BURA ICT Helpdesk System - Database
-- ============================================================
-- Import this file via phpMyAdmin:
--   1. Open http://localhost/phpmyadmin
--   2. Click "New" to create database OR select existing one
--   3. Click "Import" tab
--   4. Choose this file and click "Go"
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- ------------------------------------------------------------
-- Create and select database
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `bura_helpdesk`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bura_helpdesk`;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100)  NOT NULL,
  `email`       VARCHAR(100)  NOT NULL,
  `password`    VARCHAR(255)  NOT NULL,
  `role`        ENUM('admin','technician','user') NOT NULL DEFAULT 'user',
  `department`  VARCHAR(100)  DEFAULT NULL,
  `phone`       VARCHAR(20)   DEFAULT NULL,
  `status`      ENUM('active','inactive','pending') NOT NULL DEFAULT 'active',
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table: tickets
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `tickets`;
CREATE TABLE `tickets` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `ticket_number`  VARCHAR(20)  NOT NULL,
  `title`          VARCHAR(255) NOT NULL,
  `description`    TEXT         NOT NULL,
  `category`       ENUM('hardware','software','network','email','printer','other') NOT NULL,
  `priority`       ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status`         ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `user_id`        INT(11)      NOT NULL,
  `assigned_to`    INT(11)      DEFAULT NULL,
  `scheduled_at`   DATETIME     DEFAULT NULL,
  `resolved_at`    TIMESTAMP    NULL DEFAULT NULL,
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_number` (`ticket_number`),
  KEY `user_id` (`user_id`),
  KEY `assigned_to` (`assigned_to`),
  CONSTRAINT `tickets_user_fk`     FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tickets_assigned_fk` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table: ticket_comments
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `ticket_comments`;
CREATE TABLE `ticket_comments` (
  `id`         INT(11)   NOT NULL AUTO_INCREMENT,
  `ticket_id`  INT(11)   NOT NULL,
  `user_id`    INT(11)   NOT NULL,
  `comment`    TEXT      NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `comments_ticket_fk` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_user_fk`   FOREIGN KEY (`user_id`)   REFERENCES `users`   (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Table: password_resets
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `user_id`    INT(11)      NOT NULL,
  `otp_code`   VARCHAR(6)   NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `used`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `resets_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Sample Data: Users
-- All passwords are: password
-- ------------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`, `role`, `department`, `phone`, `status`) VALUES
('System Admin',    'admin@helpdesk.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',      'IT Department', '0911000001', 'active'),
('John Technician', 'tech@helpdesk.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', 'IT Support',    '0911000002', 'active'),
('Jane User',       'user@helpdesk.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',       'Finance',       '0911000003', 'active');

-- ------------------------------------------------------------
-- Sample Data: Tickets
-- ------------------------------------------------------------
INSERT INTO `tickets` (`ticket_number`, `title`, `description`, `category`, `priority`, `status`, `user_id`, `assigned_to`) VALUES
('TKT-001', 'Computer not turning on',  'My desktop computer does not power on at all. The power button has no response.',          'hardware', 'high',     'open',        3, NULL),
('TKT-002', 'Cannot access email',      'Getting an error in Outlook: Cannot connect to server. This started this morning.',        'email',    'medium',   'in_progress', 3, 2),
('TKT-003', 'Slow internet connection', 'Internet has been very slow for the past 2 days. Pages take too long to load.',            'network',  'low',      'resolved',    3, 2),
('TKT-004', 'Printer shows offline',    'The office printer on the 2nd floor shows offline and will not print any documents.',      'printer',  'medium',   'open',        3, NULL);

-- ------------------------------------------------------------
-- Sample Data: Comments
-- ------------------------------------------------------------
INSERT INTO `ticket_comments` (`ticket_id`, `user_id`, `comment`) VALUES
(2, 3, 'I have restarted Outlook several times but the issue persists.'),
(2, 2, 'I will check the mail server settings and get back to you shortly.'),
(3, 2, 'The network switch was restarted and the connection is now stable.'),
(3, 3, 'Confirmed, the internet is working fine now. Thank you.');

-- ============================================================
-- Import complete.
-- Login credentials:
--   Admin:      admin@helpdesk.com  / password
--   Technician: tech@helpdesk.com   / password
--   User:       user@helpdesk.com   / password
-- ============================================================
