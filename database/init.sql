-- TaskTrack Database
-- Database: tasktrack_db

CREATE DATABASE IF NOT EXISTS tasktrack_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE tasktrack_db;

-- Tasks table
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,

    title VARCHAR(150) NOT NULL,

    description TEXT,

    priority ENUM('Low', 'Medium', 'High')
    NOT NULL DEFAULT 'Medium',

    status ENUM('Pending', 'In Progress', 'Completed')
    NOT NULL DEFAULT 'Pending',

    due_date DATE DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_due_date (due_date)
);