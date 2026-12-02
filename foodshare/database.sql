-- ============================================================
-- FoodShare Database Schema & Seed Data
-- Database: foodshare_db
-- Compatible with MySQL 5.7+ / MariaDB 10.4+ (XAMPP)
-- ============================================================

CREATE DATABASE IF NOT EXISTS foodshare_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE foodshare_db;

-- Drop tables in reverse dependency order for clean re-import
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS pickups;
DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS donations;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS TABLE
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    role ENUM('DONOR', 'RECEIVER', 'ADMIN') NOT NULL,
    status ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB;

-- 2. DONATIONS TABLE
CREATE TABLE donations (
    donation_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    food_name VARCHAR(100) NOT NULL,
    quantity INT NOT NULL,
    category VARCHAR(50),
    description TEXT,
    pickup_location VARCHAR(255) NOT NULL,
    available_until DATETIME NOT NULL,
    status ENUM('AVAILABLE', 'RESERVED', 'COMPLETED', 'EXPIRED', 'REMOVED') DEFAULT 'AVAILABLE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_donations_status_until (status, available_until),
    INDEX idx_donations_donor (donor_id),
    INDEX idx_donations_category (category),
    CONSTRAINT fk_donations_donor FOREIGN KEY (donor_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. REQUESTS TABLE
CREATE TABLE requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    receiver_id INT NOT NULL,
    quantity INT NOT NULL,
    status ENUM('PENDING', 'ACCEPTED', 'REJECTED', 'COMPLETED') DEFAULT 'PENDING',
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_requests_donation_status (donation_id, status),
    INDEX idx_requests_receiver_status (receiver_id, status),
    CONSTRAINT fk_requests_donation FOREIGN KEY (donation_id) REFERENCES donations(donation_id) ON DELETE CASCADE,
    CONSTRAINT fk_requests_receiver FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. PICKUPS TABLE
CREATE TABLE pickups (
    pickup_id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNIQUE NOT NULL,
    pickup_code VARCHAR(20) NOT NULL,
    pickup_status ENUM('PENDING', 'COLLECTED') DEFAULT 'PENDING',
    collected_at DATETIME NULL,
    CONSTRAINT fk_pickups_request FOREIGN KEY (request_id) REFERENCES requests(request_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. REPORTS TABLE
CREATE TABLE reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    reported_by INT NOT NULL,
    donation_id INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('OPEN', 'RESOLVED') DEFAULT 'OPEN',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reports_status (status),
    CONSTRAINT fk_reports_user FOREIGN KEY (reported_by) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_donation FOREIGN KEY (donation_id) REFERENCES donations(donation_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DEMO SEED DATA
-- Admin fixed login: admin@gmail.com / admin123
-- Donor & NGO demo password: Password@123
-- ============================================================
INSERT INTO users (name, email, password, phone, address, role, status) VALUES
('FoodShare Admin', 'admin@gmail.com', '$2y$10$E4ZSrEUz4NgNWg2JZQRaq.543P3dGX2uD0Yj2eaMWTQdcV1V9R3I6', '9000000001', 'FoodShare HQ, MG Road, Bengaluru', 'ADMIN', 'ACTIVE'),
('Grand Horizon Hotel', 'donor@foodshare.local', '$2y$10$hekNJC9fPmOVf/C63ocOnuoQyElFhnfR.a9Pb2aPT9EtQFRmNAqXK', '9876543210', '42 Residency Road, Bengaluru', 'DONOR', 'ACTIVE'),
('Spice Garden Restaurant', 'spice@foodshare.local', '$2y$10$hekNJC9fPmOVf/C63ocOnuoQyElFhnfR.a9Pb2aPT9EtQFRmNAqXK', '9876501234', '18 Indiranagar 100ft Road, Bengaluru', 'DONOR', 'ACTIVE'),
('HopeHands NGO', 'ngo@foodshare.local', '$2y$10$hekNJC9fPmOVf/C63ocOnuoQyElFhnfR.a9Pb2aPT9EtQFRmNAqXK', '9123456780', '77 Koramangala 4th Block, Bengaluru', 'RECEIVER', 'ACTIVE'),
('Annapurna Care Trust', 'care@foodshare.local', '$2y$10$hekNJC9fPmOVf/C63ocOnuoQyElFhnfR.a9Pb2aPT9EtQFRmNAqXK', '9988776655', '12 Jayanagar 3rd Block, Bengaluru', 'RECEIVER', 'ACTIVE');

-- Sample donations using future timestamps so they are immediately available
INSERT INTO donations (donor_id, food_name, quantity, category, description, pickup_location, available_until, status) VALUES
(2, 'Veg Pulao & Raita', 35, 'Vegetarian', 'Freshly prepared event surplus packed in hygienic food-grade containers.', 'Grand Horizon Hotel, Back Service Gate', DATE_ADD(NOW(), INTERVAL 18 HOUR), 'AVAILABLE'),
(3, 'Assorted Bakery Rolls & Bread', 25, 'Bakery', 'Same-day baked whole wheat loaves and dinner rolls from evening buffet.', 'Spice Garden Reception Desk', DATE_ADD(NOW(), INTERVAL 12 HOUR), 'AVAILABLE'),
(2, 'Paneer Butter Masala Meal Boxes', 40, 'Packed Meals', 'Individual sealed meal boxes with jeera rice and 2 rotis each.', 'Grand Horizon Hotel, Banquet Entrance', DATE_ADD(NOW(), INTERVAL 8 HOUR), 'RESERVED'),
(3, 'Steamed Idli & Sambar Packs', 50, 'Vegetarian', 'Morning breakfast surplus kept warm in insulated carriers.', 'Spice Garden Kitchen Gate', DATE_SUB(NOW(), INTERVAL 4 HOUR), 'COMPLETED');

-- Sample requests
INSERT INTO requests (donation_id, receiver_id, quantity, status) VALUES
(1, 4, 30, 'PENDING'),
(3, 4, 40, 'ACCEPTED'),
(3, 5, 25, 'REJECTED'),
(4, 5, 50, 'COMPLETED');

-- Sample pickups
INSERT INTO pickups (request_id, pickup_code, pickup_status, collected_at) VALUES
(2, 'FS4821', 'PENDING', NULL),
(4, 'FS3190', 'COLLECTED', DATE_SUB(NOW(), INTERVAL 5 HOUR));

-- Sample report
INSERT INTO reports (reported_by, donation_id, reason, status) VALUES
(5, 2, 'Please confirm allergen labeling for nuts in bakery items.', 'OPEN');
