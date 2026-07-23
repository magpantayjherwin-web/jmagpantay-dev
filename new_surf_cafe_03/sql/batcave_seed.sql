-- ═══════════════════════════════════════════════════════════════════
-- BAT CAVE CAFE - COMPLETE DATABASE SCHEMA
-- ═══════════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS batcafe_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE batcafe_db;

-- ═══════════════════════════════════════════════════════════════════
-- SETTINGS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    value TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (`key`, value) VALUES
('base_hourly_rate', '50'),
('minimum_fee', '75'),
('equipment_hourly_fee', '150'),
('event_hourly_rate', '1000');

-- ═══════════════════════════════════════════════════════════════════
-- ADMINS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin credentials: admin / batcave2025
INSERT INTO admins (username, password_hash, name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');

-- ═══════════════════════════════════════════════════════════════════
-- MENU ITEMS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    price_php DECIMAL(10,2) NOT NULL,
    available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO menu_items (name, category, price_php) VALUES
('Americano', 'Coffee', 75.00),
('Cappuccino', 'Coffee', 85.00),
('Latte', 'Coffee', 90.00),
('Mocha', 'Coffee', 95.00),
('Espresso', 'Coffee', 65.00),
('Iced Coffee', 'Coffee', 80.00),
('French Fries', 'Snacks', 65.00),
('Club Sandwich', 'Snacks', 120.00),
('Pasta Carbonara', 'Snacks', 150.00),
('Caesar Salad', 'Snacks', 110.00),
('Mango Shake', 'Beverages', 70.00),
('Lemon Iced Tea', 'Beverages', 60.00),
('Bottled Water', 'Beverages', 25.00);

-- ═══════════════════════════════════════════════════════════════════
-- EVENTS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO events (title, description, event_date) VALUES
('Study Night Marathon', 'Join us for an all-night study session with free coffee refills!', '2025-01-15'),
('Open Mic Night', 'Share your talents - poetry, music, or comedy welcome!', '2025-01-20'),
('Board Game Tournament', 'Compete in various board games and win prizes', '2025-01-25');

-- ═══════════════════════════════════════════════════════════════════
-- RESERVATIONS TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ref_number VARCHAR(50) NOT NULL UNIQUE,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    hours INT NOT NULL,
    purpose VARCHAR(50) NOT NULL,
    num_people INT NOT NULL,
    student_id VARCHAR(50) NULL,
    contact_email VARCHAR(100) NOT NULL,
    contact_phone VARCHAR(20) NOT NULL,
    notes TEXT NULL,
    estimated_cost DECIMAL(10,2) NOT NULL,
    status ENUM('PENDING', 'APPROVED', 'CANCELLED') DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_date (date),
    INDEX idx_status (status),
    INDEX idx_ref_number (ref_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ═══════════════════════════════════════════════════════════════════
-- RESERVATION EQUIPMENT TABLE
-- ═══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS reservation_equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    equipment_name VARCHAR(100) NOT NULL,
    hourly_fee DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



