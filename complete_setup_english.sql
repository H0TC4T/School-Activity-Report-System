-- Complete School Activity Report System Database Setup
-- This SQL file contains all necessary code for creating the database, tables, and user accounts

-- Create database
CREATE DATABASE IF NOT EXISTS school_activity_system;
USE school_activity_system;

-- Create table structure

-- Students table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    class VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Teachers table
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Activities table
CREATE TABLE IF NOT EXISTS activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    activity_type VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    teacher_id INT,
    is_public BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
);

-- Activity participants table (students in activities)
CREATE TABLE IF NOT EXISTS activity_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_id INT NOT NULL,
    student_id INT NOT NULL,
    remarks TEXT,
    participation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE(activity_id, student_id)
);

-- Teacher groups table
CREATE TABLE IF NOT EXISTS teacher_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Group members table (teachers in groups)
CREATE TABLE IF NOT EXISTS group_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    teacher_id INT NOT NULL,
    FOREIGN KEY (group_id) REFERENCES teacher_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE(group_id, teacher_id)
);

-- Reports table
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    created_by INT NOT NULL,
    is_public BOOLEAN DEFAULT FALSE,
    report_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES teachers(id) ON DELETE CASCADE
);

-- Create user accounts

-- Create admin account (password: admin123)
INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) 
VALUES ('ADMIN001', 'Admin', 'User', 'admin@example.com', '$2y$10$T0VUPmGpAaUbsUoyTvhSvecbYKcU7oW3/xNZSxtPYt8gplEVMu9SC', 1);

-- Create regular teacher account (password: teacher123)
INSERT INTO teachers (teacher_id, first_name, last_name, email, password, is_admin) 
VALUES ('T001', 'John', 'Smith', 'teacher@example.com', '$2y$10$vC7rvlzMeZ6KTeKjAUWQCe.Cw2mVzCJVC0jyJQI3XS3ZmJg.UW3ce', 0);

-- Create sample data (optional)

-- Add some students
INSERT INTO students (student_id, first_name, last_name, class) VALUES
('S001', 'Li', 'Ming', 'Class 10(1)'),
('S002', 'Wang', 'Hua', 'Class 10(1)'),
('S003', 'Zhang', 'Jun', 'Class 10(2)'),
('S004', 'Liu', 'Fang', 'Class 10(2)'),
('S005', 'Chen', 'Hong', 'Class 11(1)');

-- Add some activities
INSERT INTO activities (title, description, activity_type, start_date, end_date, teacher_id) VALUES
('Science Competition', 'Annual science knowledge competition', 'academic', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1),
('Basketball Tournament', 'School basketball league', 'sports', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 2),
('Art Exhibition', 'Student artwork showcase', 'arts', DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 1);

-- Add student participation in activities
INSERT INTO activity_participants (activity_id, student_id, remarks) VALUES
(1, 1, 'Excellent performance'),
(1, 2, 'Active participation'),
(2, 3, 'Team captain'),
(2, 4, 'Substitute player'),
(3, 5, 'Exhibited three paintings');

-- Login information:
-- Admin: admin@example.com / admin123
-- Teacher: teacher@example.com / teacher123 