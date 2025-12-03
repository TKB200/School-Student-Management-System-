-- Database Schema for School Management System

CREATE DATABASE IF NOT EXISTS school_db;
USE school_db;

-- Users Table (for Login)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE, -- UserID
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students Table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT, -- Linked to users table
    index_no VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    dob DATE NOT NULL,
    address TEXT,
    parent_tp VARCHAR(15),
    gmail VARCHAR(100),
    current_grade INT, -- 1 to 10
    current_class VARCHAR(5), -- A, B, C, D
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Teachers Table
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT, -- Linked to users table
    index_no VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    dob DATE NOT NULL,
    address TEXT,
    tp VARCHAR(15),
    gmail VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Subjects Table
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade INT NOT NULL,
    subject_name VARCHAR(50) NOT NULL
);

-- Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status TINYINT(1) NOT NULL, -- 1 for Present, 0 for Absent
    grade INT NOT NULL,
    class_section VARCHAR(5) NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id)
);

-- Marks Table
CREATE TABLE IF NOT EXISTS marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    year INT NOT NULL,
    semester INT NOT NULL, -- 1, 2, 3
    marks INT NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
);

-- Leaves Table (for Teachers)
CREATE TABLE IF NOT EXISTS leaves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    date DATE NOT NULL,
    reason TEXT,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)
);

-- Assignments Table
CREATE TABLE IF NOT EXISTS assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    grade INT NOT NULL,
    class_section VARCHAR(5) NOT NULL,
    subject_id INT,
    description TEXT NOT NULL,
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)
);

-- Default Admin User
-- Username: AminVNS, Password: VNS123 (Hashed password needs to be generated in PHP, but inserting plain for initial setup if logic handles it, or use a known hash)
-- For this setup, we will handle password hashing in PHP. 
-- INSERT INTO users (username, password, role) VALUES ('AminVNS', '$2y$10$YourHashedPasswordHere', 'admin');
