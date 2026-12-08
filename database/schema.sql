-- PechKompas databank
-- Uitvoeren in DBeaver (Alt+X) of importeren in phpMyAdmin.

CREATE DATABASE IF NOT EXISTS pechkompas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pechkompas;

-- Iedereen die kan inloggen: admin (medewerker), helper (pechverhelper) en customer (klant)
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    role ENUM('admin','helper','customer') NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Lidmaatschap van 1 jaar (€200 excl. btw)
CREATE TABLE IF NOT EXISTS memberships (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 200.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(100) NOT NULL,
    license_plate VARCHAR(20) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Pechoproepen (= dossiers)
CREATE TABLE IF NOT EXISTS breakdowns (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NULL,
    helper_id INT UNSIGNED NULL,
    location VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    description TEXT NULL,
    -- open = nieuw, assigned = toegewezen aan een pechverhelper, accepted = pechverhelper is onderweg
    status ENUM('open','assigned','accepted','resolved','cancelled') NOT NULL DEFAULT 'open',
    company_cost DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    customer_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at DATETIME NULL,
    resolved_at DATETIME NULL,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Testaccounts (wachtwoorden: Admin / User / Helper)
INSERT INTO users (firstname, lastname, email, password, phone, role, is_active) VALUES
('Admin', 'PechKompas', 'admin@admin.com', '$2y$10$617IuveUJZ/.uBukuf.Ene5PsvZv3uOCzjfos8HE0KortHZH5i3ve', '0800 12 345', 'admin', 1),
('Jan', 'Klant', 'user@user.com', '$2y$10$eJMnzwV8Izmldoif6mq5G.iXWNyHCJ6uLzlXUElf.zUirRfCNMmEm', '0470 12 34 56', 'customer', 1),
('Piet', 'Pechverhelper', 'helper@helper.com', '$2y$10$KwMaXDWn5T.v9P5FKmwb2uPhGi6JlOMO5b8DFdLJ5PUirVhcu..La', '0470 65 43 21', 'helper', 1);

INSERT INTO memberships (user_id, start_date, end_date)
SELECT id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR) FROM users WHERE email = 'user@user.com';

INSERT INTO vehicles (user_id, brand, model, license_plate)
SELECT id, 'Volkswagen', 'Golf', '1-ABC-123' FROM users WHERE email = 'user@user.com';
