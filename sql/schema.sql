-- Simple Journal with Mood Tracker Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS journal_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE journal_cms;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_username (username),
    INDEX idx_email (email)
);

-- Moods table (predefined mood types)
CREATE TABLE moods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE,
    color_code VARCHAR(7) NOT NULL, -- Hex color code
    emoji VARCHAR(10) NOT NULL,
    description TEXT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Journal entries table
CREATE TABLE journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    mood_id INT NOT NULL,
    entry_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_private BOOLEAN DEFAULT FALSE,
    tags VARCHAR(500) DEFAULT NULL, -- Comma-separated tags
    word_count INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (mood_id) REFERENCES moods(id) ON DELETE RESTRICT,
    INDEX idx_user_date (user_id, entry_date),
    INDEX idx_entry_date (entry_date),
    INDEX idx_mood (mood_id),
    INDEX idx_user_created (user_id, created_at),
    UNIQUE KEY unique_user_date (user_id, entry_date)
);

-- User sessions table (for session management)
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL DEFAULT (CURRENT_TIMESTAMP + INTERVAL 24 HOUR),
    ip_address VARCHAR(45),
    user_agent TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires (expires_at)
);

-- Mood statistics view (for quick mood analytics)
CREATE VIEW mood_statistics AS
SELECT 
    u.id as user_id,
    u.username,
    m.name as mood_name,
    m.color_code,
    m.emoji,
    COUNT(je.id) as entry_count,
    DATE(je.entry_date) as entry_date,
    MONTH(je.entry_date) as entry_month,
    YEAR(je.entry_date) as entry_year
FROM users u
LEFT JOIN journal_entries je ON u.id = je.user_id
LEFT JOIN moods m ON je.mood_id = m.id
GROUP BY u.id, m.id, DATE(je.entry_date);

-- User activity summary view
CREATE VIEW user_activity_summary AS
SELECT 
    u.id as user_id,
    u.username,
    u.first_name,
    u.last_name,
    COUNT(je.id) as total_entries,
    MAX(je.entry_date) as last_entry_date,
    MIN(je.entry_date) as first_entry_date,
    AVG(je.word_count) as avg_word_count,
    SUM(je.word_count) as total_words
FROM users u
LEFT JOIN journal_entries je ON u.id = je.user_id
GROUP BY u.id;

