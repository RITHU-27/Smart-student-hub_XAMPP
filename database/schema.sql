-- Student Achievement Management System Database Schema
-- Created for MySQL/MariaDB

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS student_achievement_system;
USE student_achievement_system;

-- Users table (main authentication table)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('student', 'faculty', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Student table
CREATE TABLE student (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    register_number VARCHAR(20) UNIQUE NOT NULL,
    department ENUM('Computer Science', 'Information Technology', 'Electronics', 'Mechanical', 'Civil') NOT NULL,
    year TINYINT NOT NULL CHECK (year BETWEEN 1 AND 4),
    phone_number VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Faculty table
CREATE TABLE faculty (
    faculty_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    faculty_name VARCHAR(100) NOT NULL,
    department ENUM('Computer Science', 'Information Technology', 'Electronics', 'Mechanical', 'Civil') NOT NULL,
    designation VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Admin table
CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    admin_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Achievements table
CREATE TABLE achievements (
    achievement_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    category ENUM('Academic', 'Sports', 'Cultural', 'Technical', 'Research', 'Leadership', 'Social Service', 'Other') NOT NULL,
    description TEXT,
    certificate_path VARCHAR(255),
    date DATE NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    remarks TEXT,
    faculty_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES student(student_id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty(faculty_id) ON DELETE SET NULL
);

-- Create indexes for better performance
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);

CREATE INDEX idx_student_user_id ON student(user_id);
CREATE INDEX idx_student_register_number ON student(register_number);
CREATE INDEX idx_student_department ON student(department);

CREATE INDEX idx_faculty_user_id ON faculty(user_id);
CREATE INDEX idx_faculty_department ON faculty(department);

CREATE INDEX idx_admin_user_id ON admin(user_id);

CREATE INDEX idx_achievements_student_id ON achievements(student_id);
CREATE INDEX idx_achievements_faculty_id ON achievements(faculty_id);
CREATE INDEX idx_achievements_status ON achievements(status);
CREATE INDEX idx_achievements_category ON achievements(category);
CREATE INDEX idx_achievements_date ON achievements(date);
CREATE INDEX idx_achievements_created_at ON achievements(created_at);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@college.edu', 'admin');

-- Insert corresponding admin record
INSERT INTO admin (user_id, admin_name) VALUES 
(1, 'System Administrator');
