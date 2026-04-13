-- Create Database
CREATE DATABASE IF NOT EXISTS bedrijfs_planner CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bedrijfs_planner;

-- Create Users Table with role support
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Tasks Table with assigned_to support
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_by INT NOT NULL,
    assigned_to INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    task_date DATE NOT NULL,
    task_time TIME NOT NULL,
    reminder_time DATETIME DEFAULT NULL,
    reminder_sent TINYINT(1) DEFAULT 0,
    is_completed TINYINT(1) DEFAULT 0,
    completed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create Messages Table for team chat
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add last_read_at to users for chat badge
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_read_at DATETIME DEFAULT NULL;

-- Indexes
CREATE INDEX IF NOT EXISTS idx_tasks_assigned ON tasks(assigned_to);
CREATE INDEX IF NOT EXISTS idx_tasks_date ON tasks(task_date);
CREATE INDEX IF NOT EXISTS idx_tasks_reminder ON tasks(reminder_time, reminder_sent);

-- Insert admin account
INSERT INTO users (username, email, password, role) VALUES
('akkari', 'i.akkari@halaloffice.com', '$2y$10$placeholder_admin', 'admin')
ON DUPLICATE KEY UPDATE email = VALUES(email);

-- Insert staff accounts
INSERT INTO users (username, email, password, role) VALUES
('safwan', 'safwan@halalqualitycontrol.com', '$2y$10$placeholder_safwan', 'staff'),
('ghassan', 'ghassan@halaloffice.com', '$2y$10$placeholder_ghassan', 'staff'),
('nurita', 'nurita@halaloffice.com', '$2y$10$placeholder_nurita', 'staff'),
('a.alchaman', 'a.alchaman@halaloffice.com', '$2y$10$placeholder_alchaman', 'staff'),
('laila', 'laila@halaloffice.com', '$2y$10$placeholder_laila', 'staff')
ON DUPLICATE KEY UPDATE email = VALUES(email);
