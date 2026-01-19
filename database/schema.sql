-- Create Database
CREATE DATABASE IF NOT EXISTS elearning_db;
USE elearning_db;

-- Drop existing tables to ensure a clean slate
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS certificate_templates;
DROP TABLE IF EXISTS dynamic_notifications;
DROP TABLE IF EXISTS course_materials;
DROP TABLE IF EXISTS quiz_options;
DROP TABLE IF EXISTS quiz_questions;
DROP TABLE IF EXISTS certificates;
DROP TABLE IF EXISTS instructor_applications;
DROP TABLE IF EXISTS submissions;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS quizzes;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS user_profiles;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') DEFAULT 'student',
    status ENUM('active', 'suspended', 'pending') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. User Profiles Table (Extended Info)
CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT PRIMARY KEY,
    bio TEXT,
    avatar VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    skills TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. Course Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT
);

-- 4. Courses Table
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT,
    instructor_id INT,
    price DECIMAL(10, 2) DEFAULT 0.00,
    thumbnail VARCHAR(255),
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Enrollments Table
CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    course_id INT,
    status ENUM('enrolled', 'completed', 'cancelled') DEFAULT 'enrolled',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- 6. Quizzes Table
CREATE TABLE IF NOT EXISTS quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- 7. Quiz Questions Table
CREATE TABLE IF NOT EXISTS quiz_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'true_false', 'short_answer') DEFAULT 'multiple_choice',
    points INT DEFAULT 1,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
);

-- 8. Quiz Options Table
CREATE TABLE IF NOT EXISTS quiz_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT,
    option_text TEXT NOT NULL,
    is_correct BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
);

-- 9. Assignments Table
CREATE TABLE IF NOT EXISTS assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    due_date DATETIME,
    max_points INT DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- 10. Submissions Table
CREATE TABLE IF NOT EXISTS submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT,
    student_id INT,
    file_path VARCHAR(255),
    grade DECIMAL(5, 2),
    feedback TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 11. Instructor Applications Table
CREATE TABLE IF NOT EXISTS instructor_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    resume_path VARCHAR(255),
    expertise VARCHAR(255),
    linkedin_url VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 12. Certificates Table
CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    course_id INT,
    certificate_url VARCHAR(255),
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- 13. Course Materials Table
CREATE TABLE IF NOT EXISTS course_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    title VARCHAR(255) NOT NULL,
    content_type VARCHAR(100), -- e.g., 'pdf', 'video', 'link'
    file_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- 14. Certificate Templates Table
CREATE TABLE IF NOT EXISTS certificate_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    content TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 15. Notifications Table
CREATE TABLE IF NOT EXISTS dynamic_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    message TEXT NOT NULL,
    link VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ==========================================
-- SEED DATA
-- ==========================================

-- Categories
INSERT INTO categories (id, name, description) VALUES 
(1, 'Computer Science', 'Courses related to programming, hardware, and algorithms.'),
(2, 'Mathematics', 'Calculus, Algebra, and Statistics.'),
(3, 'Languages', 'English, Spanish, and French learning.');

-- Admin Users
INSERT INTO users (id, name, email, password, role) VALUES 
(1, 'System Admin', 'admin@elearning.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Teacher Users
INSERT INTO users (id, name, email, password, role) VALUES 
(2, 'Dr. Emily Carter', 'emily@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher'),
(3, 'Prof. John Doe', 'john@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher');

-- Student Users
INSERT INTO users (id, name, email, password, role) VALUES 
(4, 'Alice Student', 'alice@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student'),
(5, 'Bob Smith', 'bob@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

-- Profiles
INSERT INTO user_profiles (user_id, bio, skills) VALUES 
(1, 'Head of System Operations', 'Server Management, Security'),
(2, 'Passionated Computer Scientist', 'PHP, Laravel, MySQL'),
(3, 'Expert Mathematician', 'Calculus, Linear Algebra'),
(4, 'Eager Learner', 'Web Design'),
(5, 'Computer Science Major', 'Python, Java');

-- Courses
INSERT INTO courses (id, title, description, category_id, instructor_id, price, status) VALUES 
(1, 'Web Development with PHP', 'Learn how to build dynamic websites using PHP and MySQL.', 1, 2, 49.99, 'published'),
(2, 'Advanced Calculus', 'Master the concepts of integration and differentiation.', 2, 3, 29.99, 'published');

-- Enrollments
INSERT INTO enrollments (id, student_id, course_id, status) VALUES 
(1, 4, 1, 'enrolled'),
(2, 5, 1, 'enrolled');

-- Quizzes
INSERT INTO quizzes (id, course_id, title, description) VALUES 
(1, 1, 'PHP Basics Quiz', 'Test your knowledge on basic PHP syntax and variables.');

-- Quiz Questions
INSERT INTO quiz_questions (id, quiz_id, question_text, question_type, points) VALUES 
(1, 1, 'What does PHP stand for?', 'multiple_choice', 1);

-- Quiz Options
INSERT INTO quiz_options (id, question_id, option_text, is_correct) VALUES 
(1, 1, 'Personal Home Page', FALSE),
(2, 1, 'PHP: Hypertext Preprocessor', TRUE),
(3, 1, 'Private Hypertext Processor', FALSE);

-- Assignments
INSERT INTO assignments (id, course_id, title, description, due_date) VALUES 
(1, 1, 'Create a Login System', 'Use PHP and MySQL to create a functional login system.', '2026-02-15 23:59:59');

-- Certificate Templates
INSERT INTO certificate_templates (id, name, status) VALUES 
(1, 'Certificate of Completion', 'active'),
(2, 'Certificate of Achievement', 'inactive');
