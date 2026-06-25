-- ============================================================
-- ANII Gold Scheme Admin Dashboard — Database Schema
-- Engine: InnoDB | Charset: UTF8MB4 | MySQL 8+
-- ============================================================

CREATE DATABASE IF NOT EXISTS `anii_admin`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `anii_admin`;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. ADMINS
-- ============================================================
CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('superadmin','manager','support') DEFAULT 'support',
  `avatar_url`    VARCHAR(300) DEFAULT NULL,
  `is_active`     TINYINT(1) DEFAULT 1,
  `last_login`    DATETIME DEFAULT NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_email`     (`email`),
  INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. CUSTOMERS
-- ============================================================
CREATE TABLE IF NOT EXISTS `customers` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `full_name`       VARCHAR(150) NOT NULL,
  `email`           VARCHAR(150) UNIQUE NOT NULL,
  `phone`           VARCHAR(20) DEFAULT NULL,
  `dob`             DATE DEFAULT NULL,
  `address`         TEXT DEFAULT NULL,
  `id_proof_type`   ENUM('Aadhaar','PAN','Passport','VoterID') DEFAULT NULL,
  `id_proof_number` VARCHAR(50) DEFAULT NULL,
  `kyc_status`      ENUM('pending','verified','rejected') DEFAULT 'pending',
  `is_active`       TINYINT(1) DEFAULT 1,
  `joined_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `profile_photo`   VARCHAR(300) DEFAULT NULL,
  `photo_path`      VARCHAR(300) DEFAULT NULL,
  `id_doc_path`     VARCHAR(300) DEFAULT NULL,
  INDEX `idx_email`      (`email`),
  INDEX `idx_phone`      (`phone`),
  INDEX `idx_kyc_status` (`kyc_status`),
  INDEX `idx_is_active`  (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. SCHEMES
-- ============================================================
CREATE TABLE IF NOT EXISTS `schemes` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `scheme_name`     VARCHAR(100) NOT NULL,
  `duration_months` INT NOT NULL,
  `monthly_amount`  DECIMAL(10,2) NOT NULL,
  `bonus_month`     INT DEFAULT 1,
  `description`     TEXT DEFAULT NULL,
  `is_active`       TINYINT(1) DEFAULT 1,
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. SUBSCRIPTIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `scheme_id`   INT NOT NULL,
  `start_date`  DATE NOT NULL,
  `end_date`    DATE DEFAULT NULL,
  `status`      ENUM('active','completed','cancelled','paused') DEFAULT 'active',
  `auto_renew`  TINYINT(1) DEFAULT 0,
  `notes`       TEXT DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`scheme_id`)   REFERENCES `schemes`(`id`),
  INDEX `idx_customer_id` (`customer_id`),
  INDEX `idx_scheme_id`   (`scheme_id`),
  INDEX `idx_status`      (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. PAYMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `payments` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `subscription_id` INT NOT NULL,
  `customer_id`     INT NOT NULL,
  `amount`          DECIMAL(10,2) NOT NULL,
  `paid_at`         DATETIME DEFAULT NULL,
  `due_date`        DATE NOT NULL,
  `status`          ENUM('paid','pending','overdue','failed') DEFAULT 'pending',
  `payment_method`  ENUM('cash','UPI','bank_transfer','card','wallet') DEFAULT NULL,
  `transaction_ref` VARCHAR(100) DEFAULT NULL,
  `receipt_url`     VARCHAR(300) DEFAULT NULL,
  `month_number`    INT DEFAULT NULL,
  `collected_by`    INT DEFAULT NULL,
  `remarks`         TEXT DEFAULT NULL,
  FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`)     REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`collected_by`)    REFERENCES `admins`(`id`) ON DELETE SET NULL,
  INDEX `idx_subscription_id` (`subscription_id`),
  INDEX `idx_customer_id`     (`customer_id`),
  INDEX `idx_status`          (`status`),
  INDEX `idx_due_date`        (`due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. NOTIFICATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `target_type`  ENUM('all','customer','admin') DEFAULT 'all',
  `target_id`    INT DEFAULT NULL,
  `title`        VARCHAR(200) DEFAULT NULL,
  `body`         TEXT DEFAULT NULL,
  `channel`      SET('push','sms','email','whatsapp') DEFAULT NULL,
  `status`       ENUM('draft','sent','failed') DEFAULT 'draft',
  `scheduled_at` DATETIME DEFAULT NULL,
  `sent_at`      DATETIME DEFAULT NULL,
  `created_by`   INT DEFAULT NULL,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_status`      (`status`),
  INDEX `idx_created_by`  (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. AUDIT LOG
-- ============================================================
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id`   INT DEFAULT NULL,
  `action`     VARCHAR(100) DEFAULT NULL,
  `module`     VARCHAR(50) DEFAULT NULL,
  `record_id`  INT DEFAULT NULL,
  `old_value`  JSON DEFAULT NULL,
  `new_value`  JSON DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin_id`  (`admin_id`),
  INDEX `idx_module`    (`module`),
  INDEX `idx_created_at`(`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. SETTINGS
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key`   VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT DEFAULT NULL,
  `updated_by`    INT DEFAULT NULL,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. PASSWORD RESETS
-- ============================================================
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id`   INT NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used`       TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE,
  INDEX `idx_token`   (`token_hash`(64)),
  INDEX `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Seed Admin: superadmin / password: Admin@1234
INSERT INTO `admins` (`name`, `email`, `password_hash`, `role`, `is_active`) VALUES
('Arun Kumar',   'admin@anii.com',   '$2y$12$jyhf8Edw7R6ZdgsRbvX6eu0ThaL8TIal6KBjVQu0ozNzEPV8kJW42', 'superadmin', 1),
('Priya Sharma', 'manager@anii.com', '$2y$12$jyhf8Edw7R6ZdgsRbvX6eu0ThaL8TIal6KBjVQu0ozNzEPV8kJW42', 'manager',    1),
('Rahul Singh',  'support@anii.com', '$2y$12$jyhf8Edw7R6ZdgsRbvX6eu0ThaL8TIal6KBjVQu0ozNzEPV8kJW42', 'support',    1);

-- Seed Customers
INSERT INTO `customers` (`full_name`, `email`, `phone`, `dob`, `address`, `id_proof_type`, `id_proof_number`, `kyc_status`, `is_active`) VALUES
('Meena Devi',       'meena@example.com',   '9876543210', '1985-03-15', '12 MG Road, Bangalore, Karnataka', 'Aadhaar', '1234 5678 9012', 'verified', 1),
('Suresh Babu',      'suresh@example.com',  '9876543211', '1990-07-22', '45 Anna Salai, Chennai, Tamil Nadu',  'PAN',     'ABCDE1234F',    'verified', 1),
('Kavitha Reddy',    'kavitha@example.com', '9876543212', '1988-11-08', '78 Jubilee Hills, Hyderabad, TS',     'Aadhaar', '9876 5432 1098', 'pending',  1),
('Mohammed Rizwan',  'rizwan@example.com',  '9876543213', '1995-04-30', '23 Brigade Road, Bangalore, KA',      'Passport','P1234567',       'verified', 1),
('Lakshmi Priya',    'lakshmi@example.com', '9876543214', '1992-09-18', '56 Park Street, Kolkata, WB',         'VoterID', 'WB/01/234/123456','pending', 1);

-- Seed Schemes
INSERT INTO `schemes` (`scheme_name`, `duration_months`, `monthly_amount`, `bonus_month`, `description`, `is_active`) VALUES
('Silver Sparkle',    11, 1000.00, 1, 'Save ₹1,000 per month for 11 months and receive 12 months of gold value. Perfect for first-time savers.',         1),
('Golden Heritage',   22, 2500.00, 2, 'Premium 22-month scheme with 2 bonus months. Best value for serious gold investors.',                              1),
('Diamond Elite',     11, 5000.00, 1, 'High-value scheme for ₹5,000 per month. Receive gold worth 12 installments at maturity.',                          1),
('Pearl Starter',     11,  500.00, 1, 'Entry-level gold savings scheme. Ideal for students and beginners. Just ₹500/month.',                             0);

-- Seed Subscriptions
INSERT INTO `subscriptions` (`customer_id`, `scheme_id`, `start_date`, `end_date`, `status`, `auto_renew`) VALUES
(1, 1, '2024-01-01', '2024-11-30', 'active',    0),
(2, 2, '2024-03-01', '2025-12-31', 'active',    1),
(3, 1, '2024-06-01', '2025-04-30', 'active',    0),
(4, 3, '2024-02-01', '2024-12-31', 'active',    1),
(5, 2, '2023-01-01', '2024-10-31', 'completed', 0);

-- Seed Payments (sample installments for subscription 1 — Meena Devi, Silver Sparkle)
INSERT INTO `payments` (`subscription_id`, `customer_id`, `amount`, `paid_at`, `due_date`, `status`, `payment_method`, `transaction_ref`, `month_number`, `collected_by`) VALUES
(1, 1, 1000.00, '2024-01-05 10:30:00', '2024-01-01', 'paid',    'UPI',  'UPI202401051234', 1, 1),
(1, 1, 1000.00, '2024-02-04 11:15:00', '2024-02-01', 'paid',    'cash', NULL,              2, 2),
(1, 1, 1000.00, '2024-03-03 09:45:00', '2024-03-01', 'paid',    'UPI',  'UPI202403031567', 3, 1),
(1, 1, 1000.00, NULL,                  '2024-04-01', 'overdue', NULL,   NULL,              4, NULL),
(1, 1, 1000.00, NULL,                  '2024-05-01', 'pending', NULL,   NULL,              5, NULL),
(1, 1, 1000.00, NULL,                  '2024-06-01', 'pending', NULL,   NULL,              6, NULL),
(1, 1, 1000.00, NULL,                  '2024-07-01', 'pending', NULL,   NULL,              7, NULL),
(1, 1, 1000.00, NULL,                  '2024-08-01', 'pending', NULL,   NULL,              8, NULL),
(1, 1, 1000.00, NULL,                  '2024-09-01', 'pending', NULL,   NULL,              9, NULL),
(1, 1, 1000.00, NULL,                  '2024-10-01', 'pending', NULL,   NULL,              10, NULL),
(1, 1, 1000.00, NULL,                  '2024-11-01', 'pending', NULL,   NULL,              11, NULL);

-- Seed Payments for subscription 2 (Suresh Babu, Golden Heritage)
INSERT INTO `payments` (`subscription_id`, `customer_id`, `amount`, `paid_at`, `due_date`, `status`, `payment_method`, `month_number`, `collected_by`) VALUES
(2, 2, 2500.00, '2024-03-02 14:00:00', '2024-03-01', 'paid', 'bank_transfer', 1, 1),
(2, 2, 2500.00, '2024-04-01 16:30:00', '2024-04-01', 'paid', 'UPI',           2, 1),
(2, 2, 2500.00, NULL,                  '2024-05-01', 'overdue', NULL,          3, NULL),
(2, 2, 2500.00, NULL,                  '2024-06-01', 'pending', NULL,          4, NULL);

-- Seed Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('app_name',              'ANII Gold Scheme'),
('app_logo',              ''),
('contact_email',         'admin@anii.com'),
('support_phone',         '+91 98765 43210'),
('currency_symbol',       '₹'),
('timezone',              'Asia/Kolkata'),
('maintenance_mode',      '0'),
('allow_registrations',   '1'),
('login_max_attempts',    '5'),
('login_lockout_minutes', '15');

-- Seed Notifications
INSERT INTO `notifications` (`target_type`, `title`, `body`, `channel`, `status`, `sent_at`, `created_by`) VALUES
('all',      'Welcome toANII Gold Scheme!',     'Start your gold savings journey today. Enroll in a scheme that fits your budget.',  'push,email', 'sent', '2024-01-01 09:00:00', 1),
('customer', 'Payment Reminder',                  'Your monthly installment of ₹1,000 is due on April 1st. Please pay on time.',        'sms,whatsapp','sent','2024-03-25 10:00:00', 2);
