CREATE DATABASE IF NOT EXISTS phplab03_foundit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE phplab03_foundit;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    avatar VARCHAR(100) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(30) NOT NULL,
    location VARCHAR(100) NOT NULL,
    found_date DATE NOT NULL,
    status ENUM('open','returned') NOT NULL DEFAULT 'open',
    photo VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_items_owner FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status_date (status, found_date, id),
    INDEX idx_category_status_date (category, status, found_date),
    INDEX idx_owner (user_id)
) ENGINE=InnoDB;

INSERT INTO users (username, email, full_name, password_hash, role)
SELECT 'admin', 'admin@foundit.local', 'Quản trị viên', '$2y$10$H3i8p9WAfTAABA6GIui7keCO0j2aHf0yDslF80j25CBntxjXme1dW', 'admin'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

INSERT INTO users (username, email, full_name, password_hash, role)
SELECT 'student', 'student@foundit.local', 'Nguyễn Văn An', '$2y$10$BiemtRLqmh8nfSXrosxyY.b/WoFqLv18IQMvugfBTfate0Loyy526', 'user'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'student');

INSERT INTO users (username, email, full_name, password_hash, role)
SELECT 'student_b', 'student_b@foundit.local', 'Trần Thị Bình', '$2y$10$/j75Ui5suEhmKo1JrLdM7eF2YQ3uD4tOa50PX1xfdrqOdiCd6i9vK', 'user'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'student_b');
