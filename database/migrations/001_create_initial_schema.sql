-- e2060 SCHOOL - Initial Database Schema
-- This migration creates all foundation tables

-- Roles table
CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
    INDEX idx_email (email),
    INDEX idx_role_id (role_id),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions table
CREATE TABLE IF NOT EXISTS permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_key VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    category VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_permission_key (permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role-Permission mapping
CREATE TABLE IF NOT EXISTS role_permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role_id, permission_id),
    INDEX idx_role_id (role_id),
    INDEX idx_permission_id (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    metadata JSON NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default roles
INSERT INTO roles (name, description) VALUES
('Super Admin', 'Full system access'),
('Admin', 'Administrative access'),
('Teacher', 'Teacher access'),
('Student', 'Student access'),
('Parent', 'Parent/Guardian access')
ON DUPLICATE KEY UPDATE name = name;

-- Insert core permissions
INSERT INTO permissions (permission_key, name, description, category) VALUES
-- System permissions
('system.view_dashboard', 'View Dashboard', 'Access main dashboard', 'System'),
('system.view_settings', 'View Settings', 'View system settings', 'System'),
('system.manage_settings', 'Manage Settings', 'Modify system settings', 'System'),

-- User management
('users.view', 'View Users', 'View user list', 'Users'),
('users.create', 'Create Users', 'Add new users', 'Users'),
('users.edit', 'Edit Users', 'Modify user details', 'Users'),
('users.delete', 'Delete Users', 'Remove users', 'Users'),

-- Role management
('roles.view', 'View Roles', 'View roles and permissions', 'Roles'),
('roles.manage', 'Manage Roles', 'Create and modify roles', 'Roles'),

-- Audit logs
('audit.view', 'View Audit Logs', 'Access audit trail', 'Audit')
ON DUPLICATE KEY UPDATE permission_key = permission_key;

-- Assign all permissions to Super Admin
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'Super Admin'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Assign basic permissions to Admin
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'Admin'
AND p.permission_key IN (
    'system.view_dashboard',
    'system.view_settings',
    'users.view',
    'users.create',
    'users.edit',
    'audit.view'
)
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Assign dashboard permission to Teacher
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'Teacher'
AND p.permission_key = 'system.view_dashboard'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Assign dashboard permission to Student
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'Student'
AND p.permission_key = 'system.view_dashboard'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Assign dashboard permission to Parent
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'Parent'
AND p.permission_key = 'system.view_dashboard'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Create default Super Admin user
-- Password: admin123 (MUST BE CHANGED IN PRODUCTION)
INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_active)
SELECT 
    'admin@e2060.com',
    '$argon2id$v=19$m=65536,t=4,p=1$QWVQZ3dxekMzLmdkZ2hlNg$va2l3p2oyCOhiKdfrrsGzU9OXYmOlcGFuYOGOtcWjvM',
    'System',
    'Administrator',
    r.id,
    TRUE
FROM roles r
WHERE r.name = 'Super Admin'
ON DUPLICATE KEY UPDATE email = email;
