CREATE DATABASE IF NOT EXISTS yobeagile;
USE yobeagile;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Roles table
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- User roles mapping table
CREATE TABLE user_roles (
    user_id INT,
    role_id INT,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);

-- Pages/Permissions table
CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Role permissions mapping table
CREATE TABLE role_permissions (
    role_id INT,
    permission_id INT,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Insert superadmin role
INSERT INTO roles (name, description) VALUES ('superadmin', 'Super Administrator with full system access');

-- Insert superadmin user with hashed password
INSERT INTO users (username, password, email) 
VALUES ('superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin@yobeagile.com');

-- Assign superadmin role to superadmin user
INSERT INTO user_roles (user_id, role_id)
SELECT 
    (SELECT id FROM users WHERE username = 'superadmin'),
    (SELECT id FROM roles WHERE name = 'superadmin');

-- Insert basic permissions
INSERT INTO permissions (name, description) VALUES
('manage_users', 'Can manage users'),
('manage_roles', 'Can manage roles'),
('view_dashboard', 'Can view dashboard'),
('manage_enrollment', 'Can manage enrollment'),
('view_reports', 'Can view reports'),
('manage_attendance', 'Can manage attendance'),
('manage_cards', 'Can manage ATM & ID cards'),
('manage_payments', 'Can manage payments'),
('view_audit', 'Can view audit trail'),
('manage_academic_sessions', 'Can manage academic sessions'),
('manage_cohort', 'Can manage cohorts'),
('manage_settings', 'Can manage system settings');

-- Assign all permissions to superadmin role
INSERT INTO role_permissions (role_id, permission_id)
SELECT 
    (SELECT id FROM roles WHERE name = 'superadmin'),
    id
FROM permissions;


-- Students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cohort VARCHAR(50) NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    student_hash VARCHAR(255) NOT NULL UNIQUE,
    submission_id VARCHAR(36) NOT NULL,
    zone VARCHAR(50),
    lga VARCHAR(50),
    school VARCHAR(100),
    enumerator_name VARCHAR(100),
    enumerator_phone VARCHAR(20),
    student_class VARCHAR(20),
    gps_coordinates VARCHAR(100),
    student_name VARCHAR(100),
    student_nin VARCHAR(20),
    student_picture_url TEXT,
    gender VARCHAR(10),
    date_of_birth DATE,
    is_disabled BOOLEAN DEFAULT FALSE,
    disability_type VARCHAR(50),
    visual_impairment BOOLEAN DEFAULT FALSE,
    hearing_impairment BOOLEAN DEFAULT FALSE,
    physical_impairment BOOLEAN DEFAULT FALSE,
    intellectual_impairment BOOLEAN DEFAULT FALSE,
    communication_impairment BOOLEAN DEFAULT FALSE,
    school_distance VARCHAR(20),
    has_textbooks BOOLEAN DEFAULT FALSE,
    has_uniform BOOLEAN DEFAULT FALSE,
    has_writing_materials BOOLEAN DEFAULT FALSE,
    has_school_bag BOOLEAN DEFAULT FALSE,
    caregiver_name VARCHAR(100),
    caregiver_phone VARCHAR(20),
    caregiver_address TEXT,
    caregiver_community TEXT,
    caregiver_gender VARCHAR(10),
    caregiver_qualification VARCHAR(50),
    caregiver_employment_status VARCHAR(50),
    student_id VARCHAR(50) NOT NULL,
    account_number VARCHAR(50),
    bank_name VARCHAR(50),
    caregiver_picture_url TEXT,
    caregiver_nin VARCHAR(20),
    caregiver_bvn VARCHAR(20),
    UNIQUE KEY unique_student (student_id, cohort)
);

CREATE TABLE `academic_session` (
  `id` int(11) NOT NULL,
  `cohort` int(11) NOT NULL,
  `term` enum('1st','2nd','3rd') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `session` varchar(9) NOT NULL,
  `creation_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_updated_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `manage_cohort` (
  `id` int(11) NOT NULL,
  `academic_session_id` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` enum('Active','Completed') NOT NULL DEFAULT 'Completed',
  `creation_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_updated_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;