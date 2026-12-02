-- ============================================================
-- EBAS SOFTWARES - Tenant Registry
-- Run this ONCE to create the central multitenant registry.
-- This database is separate from individual school databases.
-- ============================================================

CREATE DATABASE IF NOT EXISTS ebas_registry
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE ebas_registry;

-- ----------------------------------------------------------------
-- tenants: one row per school
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tenants (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug          VARCHAR(100) NOT NULL UNIQUE COMMENT 'URL-safe identifier, e.g. greenfield-academy',
    name          VARCHAR(255) NOT NULL              COMMENT 'Human-readable school name',
    db_name       VARCHAR(100) NOT NULL              COMMENT 'MySQL database name for this school',
    db_host       VARCHAR(255) NOT NULL DEFAULT 'localhost',
    db_port       SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
    db_username   VARCHAR(100) NOT NULL DEFAULT 'root',
    db_password   VARCHAR(255) NOT NULL DEFAULT '',
    domain        VARCHAR(255) NULL UNIQUE           COMMENT 'Custom domain, e.g. portal.greenfield.ac.ke',
    subdomain     VARCHAR(100) NULL UNIQUE           COMMENT 'Subdomain, e.g. greenfield (for greenfield.yoursaas.com)',
    plan          VARCHAR(50) NOT NULL DEFAULT 'free_trial',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    trial_ends_at TIMESTAMP NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug      (slug),
    INDEX idx_domain    (domain),
    INDEX idx_subdomain (subdomain),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- tenant_admins: super-admin accounts (not school-level users)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tenant_admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(255) NOT NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at TIMESTAMP NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- tenant_audit_log: track provisioning and admin actions
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tenant_audit_log (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id  INT UNSIGNED NULL,
    admin_id   INT UNSIGNED NULL,
    action     VARCHAR(100) NOT NULL,
    notes      TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id)  REFERENCES tenant_admins(id) ON DELETE SET NULL,
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_action    (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Seed: default super-admin  (password: Admin@2024  — CHANGE THIS)
-- Hash generated with PASSWORD_ARGON2ID
-- ----------------------------------------------------------------
INSERT INTO tenant_admins (email, password_hash, full_name)
VALUES (
    'superadmin@ebassoft.com',
    '$argon2id$v=19$m=65536,t=4,p=1$SnVBSUl1VXhXUXROOTh1Sw$P9cAWxVUCrbhPX9mU0Ti9Dxig1O4zUhkfWIHqscMbVw',
    'EBAS Super Administrator'
)
ON DUPLICATE KEY UPDATE email = email;

-- ----------------------------------------------------------------
-- Seed: migrate the existing single school as the first tenant
-- ----------------------------------------------------------------
INSERT INTO tenants (slug, name, db_name, subdomain, plan, is_active)
VALUES ('st-edmond', 'ST EDMOND PRIMARY SCHOOL', 'e2060_school', 'st-edmond', 'premium', 1)
ON DUPLICATE KEY UPDATE slug = slug;
