-- ============================================================
-- Portfolio Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portfolio_db;

-- Admin users table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Projects table
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    client_name VARCHAR(150),
    project_date DATE,
    tags VARCHAR(500),
    thumbnail VARCHAR(500),
    is_featured TINYINT(1) DEFAULT 0,
    is_published TINYINT(1) DEFAULT 1,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Project media (images + videos)
CREATE TABLE IF NOT EXISTS project_media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    media_type ENUM('image','video') NOT NULL DEFAULT 'image',
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255),
    file_size INT,
    is_primary TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

-- Contact messages table
CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(250),
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sessions table (for secure admin sessions)
CREATE TABLE IF NOT EXISTS admin_sessions (
    id VARCHAR(128) PRIMARY KEY,
    admin_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

-- ============================================================
-- Migrations (Safe schema updates)
-- ============================================================

-- Add phone column to admins if it doesn't exist
ALTER TABLE admins MODIFY COLUMN email VARCHAR(100) NOT NULL;
ALTER TABLE admins ADD COLUMN IF NOT EXISTS phone VARCHAR(20);
ALTER TABLE admins ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- ============================================================
-- Seed Data
-- ============================================================

-- Default categories
INSERT INTO categories (name, slug) VALUES
('Branding', 'branding'),
('UI/UX Design', 'ui-ux'),
('Print Design', 'print'),
('Motion Graphics', 'motion'),
('Illustration', 'illustration'),
('Photography', 'photography'),
('Social Media', 'social-media'),
('Packaging', 'packaging')
ON DUPLICATE KEY UPDATE id=id;

-- Sample projects
INSERT INTO projects (title, description, category_id, client_name, project_date, tags, is_featured, is_published) VALUES
('Brand Identity – Nexus Tech', 'Complete brand identity system including logo, color palette, typography, and brand guidelines for a cutting-edge technology startup.', 1, 'Nexus Technologies', '2024-08-15', 'branding,logo,identity,tech', 1, 1),
('Lumina App UI', 'Mobile-first UI/UX design for a wellness and meditation app with custom illustration system and micro-interactions.', 2, 'Lumina Wellness', '2024-06-20', 'ui,ux,mobile,app,wellness', 1, 1),
('Zest Magazine – Print', 'Full editorial design for a quarterly lifestyle magazine including layout, typography, and photo direction.', 3, 'Zest Media Group', '2024-04-10', 'editorial,print,magazine,layout', 0, 1)
ON DUPLICATE KEY UPDATE id=id;
