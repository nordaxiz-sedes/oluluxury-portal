-- OLH Portal — database schema
-- Target: MariaDB 10.4+ / MySQL 8.0+
-- Run on phpMyAdmin or `mysql -u root -p olh_portal < schema.sql`

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- USERS
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name          VARCHAR(120) NOT NULL,
    role          ENUM('owner','editor') NOT NULL DEFAULT 'editor',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- LOGIN ATTEMPTS (rate-limit + audit)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS login_attempts;
CREATE TABLE login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    success      TINYINT(1)   NOT NULL,
    attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_la_email (email, attempted_at),
    INDEX idx_la_ip    (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- MEDIA (library)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS media;
CREATE TABLE media (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    content_hash  CHAR(64) NOT NULL,
    filename      VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type     VARCHAR(80)  NOT NULL,
    width         INT UNSIGNED NULL,
    height        INT UNSIGNED NULL,
    byte_size     INT UNSIGNED NOT NULL,
    alt_text      VARCHAR(255) NULL,
    caption       VARCHAR(500) NULL,
    storage_path  VARCHAR(500) NOT NULL,
    thumb_path    VARCHAR(500) NULL,
    public_path   VARCHAR(500) NULL,
    uploaded_by   INT UNSIGNED NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_media_hash (content_hash),
    INDEX idx_media_uploader (uploaded_by),
    CONSTRAINT fk_media_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- PAGES
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS pages;
CREATE TABLE pages (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug             VARCHAR(60)  NOT NULL,
    title            VARCHAR(120) NOT NULL,
    meta_title       VARCHAR(190) NULL,
    meta_description VARCHAR(300) NULL,
    og_image_id      INT UNSIGNED NULL,
    is_published     TINYINT(1)   NOT NULL DEFAULT 1,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pages_slug (slug),
    CONSTRAINT fk_pages_og FOREIGN KEY (og_image_id) REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- BLOCKS
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS blocks;
CREATE TABLE blocks (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_id    INT UNSIGNED NOT NULL,
    block_key  VARCHAR(80)  NOT NULL,
    block_type VARCHAR(60)  NOT NULL,
    kind       ENUM('singleton','collection') NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_visible TINYINT(1)   NOT NULL DEFAULT 1,
    content    JSON NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blocks_page_key (page_id, block_key),
    INDEX idx_blocks_page (page_id, sort_order),
    CONSTRAINT fk_blocks_page FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- BLOCK ITEMS (rows inside collection blocks)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS block_items;
CREATE TABLE block_items (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    block_id   INT UNSIGNED NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_visible TINYINT(1)   NOT NULL DEFAULT 1,
    data       JSON NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_items_block (block_id, sort_order),
    CONSTRAINT fk_items_block FOREIGN KEY (block_id) REFERENCES blocks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- SETTINGS (global key/value)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
    `key`      VARCHAR(80) NOT NULL PRIMARY KEY,
    value      JSON NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- AUDIT LOG
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS audit_log;
CREATE TABLE audit_log (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(60) NOT NULL,
    entity     VARCHAR(60) NULL,
    entity_id  INT UNSIGNED NULL,
    payload    JSON NULL,
    ip         VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_user   (user_id, created_at),
    INDEX idx_audit_entity (entity, entity_id),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- REVISIONS (content history; optional restore source)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS revisions;
CREATE TABLE revisions (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entity     ENUM('block','block_item','settings') NOT NULL,
    entity_id  INT UNSIGNED NOT NULL,
    snapshot   JSON NOT NULL,
    user_id    INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rev_entity (entity, entity_id, created_at),
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- SEED — pages (the four CMS-managed pages exist from day one; blocks added later)
-- ----------------------------------------------------------------------------
INSERT INTO pages (slug, title) VALUES
    ('home',     'Home'),
    ('services', 'Services'),
    ('fleet',    'Fleet'),
    ('contact',  'Contact')
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- Default global settings (empty objects; populated via Settings page)
INSERT INTO settings (`key`, value) VALUES
    ('brand.contact', JSON_OBJECT('phone', '', 'email', '', 'whatsapp', '', 'address_locality', 'Lagos', 'address_country', 'NG', 'full_address', '')),
    ('brand.social',  JSON_ARRAY()),
    ('brand.footer',  JSON_OBJECT('tagline', '', 'copyright_year', YEAR(NOW())))
ON DUPLICATE KEY UPDATE value = VALUES(value);
