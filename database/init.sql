-- TaskTrack Database
-- The MySQL container runs this script once, on the first start,
-- inside the database named by DB_NAME (MYSQL_DATABASE) in .env.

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
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
