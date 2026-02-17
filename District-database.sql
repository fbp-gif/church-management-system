-- database/District-database.sql
CREATE DATABASE IF NOT EXISTS district_church_management;
USE district_church_management;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(100),
    role ENUM('admin', 'district_manager', 'center_manager', 'church_admin') DEFAULT 'church_admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Centers table
CREATE TABLE centers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    center_name VARCHAR(100) NOT NULL,
    center_code VARCHAR(20) UNIQUE,
    description TEXT,
    address TEXT,
    contact_person VARCHAR(100),
    contact_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Branches/Churches table
CREATE TABLE branches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    center_id INT NOT NULL,
    branch_name VARCHAR(100) NOT NULL,
    branch_code VARCHAR(20) UNIQUE,
    district VARCHAR(100),
    circuit VARCHAR(100),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    founded_date DATE,
    pastor_name VARCHAR(100),
    membership_count INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (center_id) REFERENCES centers(id) ON DELETE CASCADE
);

-- Members table
CREATE TABLE members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    member_number VARCHAR(50) UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    date_of_birth DATE,
    gender ENUM('Male', 'Female'),
    marital_status VARCHAR(20),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    occupation VARCHAR(100),
    baptism_status ENUM('baptized', 'not_baptized', 'pending') DEFAULT 'pending',
    baptism_date DATE,
    join_date DATE,
    status ENUM('active', 'inactive', 'transferred', 'deceased') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
);

-- Import history table
CREATE TABLE import_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    file_name VARCHAR(255),
    import_type VARCHAR(50),
    records_imported INT,
    imported_by INT,
    import_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (imported_by) REFERENCES users(id)
);

-- Insert sample data
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$10$YourHashedPasswordHere', 'System Administrator', 'admin');

-- Insert centers
INSERT INTO centers (center_name, center_code, description) VALUES
('Ditenteng Center', 'DIT001', 'Ditenteng District Center'),
('Mabitsela Center', 'MAB001', 'Mabitsela District Center');

-- Insert churches for Ditenteng Center
INSERT INTO branches (center_id, branch_name, branch_code, district, circuit, pastor_name) VALUES
(1, 'Rankhuwe ZCC', 'RAN001', 'Ditenteng', 'Ditenteng Circuit', 'Pastor T. Rankhuwe'),
(1, 'Rammetlwana ZCC', 'RAM001', 'Ditenteng', 'Ditenteng Circuit', 'Pastor M. Rammetlwana');

-- Insert churches for Mabitsela Center
INSERT INTO branches (center_id, branch_name, branch_code, district, circuit, pastor_name) VALUES
(2, 'Phago ZCC', 'PHA001', 'Mabitsela', 'Mabitsela Circuit', 'Pastor S. Phago'),
(2, 'Mabitsela ZCC', 'MAB002', 'Mabitsela', 'Mabitsela Circuit', 'Pastor J. Mabitsela');