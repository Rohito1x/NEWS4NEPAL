-- SwatantraPost v2 Full Database Schema
-- Includes: RBAC (9 roles), 2FA, OTP, sessions, analytics, audit, login history

-- Database creation is handled by Hostinger or XAMPP.
-- Run this script inside your selected database (e.g. u609186578_news4nepal or news4nepal_db).


-- ============================================================
-- ROLES (RBAC — 9 roles)
-- ============================================================
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (name, slug, description) VALUES
('Super Admin', 'super-admin', 'Full system access, can manage all resources and users'),
('Editor', 'editor', 'Can create, edit, publish, and manage all articles and categories'),
('Journalist', 'journalist', 'Can create and edit own articles; submit for review'),
('Moderator', 'moderator', 'Can moderate comments, manage reports'),
('Sub-editor', 'sub-editor', 'Can edit pending articles, manage tags'),
('Contributor', 'contributor', 'Can submit articles for review, no publishing rights'),
('Ad Manager', 'ad-manager', 'Can manage advertisements and placements'),
('Analyst', 'analyst', 'Read-only access to analytics dashboards'),
('Support', 'support', 'Can manage users, newsletters, and site settings');

-- ============================================================
-- USERS (with 2FA support)
-- ============================================================
CREATE TABLE users (
    id CHAR(36) PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL DEFAULT 4,
    full_name VARCHAR(100),
    avatar VARCHAR(255),
    bio TEXT,
    email_verified_at DATETIME NULL,
    verification_token VARCHAR(100) NULL,
    two_factor_secret VARCHAR(255) NULL,
    two_factor_enabled TINYINT(1) DEFAULT 0,
    two_factor_recovery_codes TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- ============================================================
-- CATEGORIES (with SEO metadata)
-- ============================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    parent_id INT DEFAULT NULL,
    meta_title VARCHAR(255),
    meta_description TEXT,
    og_image VARCHAR(255),
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ============================================================
-- NEWS / ARTICLES (full publishing workflow)
-- ============================================================
CREATE TABLE news (
    id CHAR(36) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content LONGTEXT NOT NULL,
    excerpt TEXT,
    featured_image VARCHAR(255),
    featured_image_alt VARCHAR(255),
    featured_image_caption TEXT,
    category_id INT,
    author_id CHAR(36),
    editor_id CHAR(36) NULL,
    status ENUM('draft', 'review', 'published', 'scheduled', 'archived') DEFAULT 'draft',
    is_breaking TINYINT(1) DEFAULT 0,
    is_trending TINYINT(1) DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    is_hero TINYINT(1) DEFAULT 0,
    allow_comments TINYINT(1) DEFAULT 1,
    views INT DEFAULT 0,
    reading_time INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    og_image VARCHAR(255),
    twitter_card VARCHAR(20) DEFAULT 'summary_large_image',
    scheduled_at DATETIME NULL,
    published_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (editor_id) REFERENCES users(id) ON DELETE SET NULL,
    FULLTEXT INDEX ft_news_search (title, content, excerpt)
);

-- ============================================================
-- NEWS REVISIONS
-- ============================================================
CREATE TABLE news_revisions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id CHAR(36) NOT NULL,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT NOT NULL,
    excerpt TEXT,
    revision_by CHAR(36),
    revision_note VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (revision_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- TAGS
-- ============================================================
CREATE TABLE tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- NEWS-TAGS RELATIONSHIP
-- ============================================================
CREATE TABLE news_tags (
    news_id CHAR(36) NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (news_id, tag_id),
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

-- ============================================================
-- COMMENTS (with moderation workflow)
-- ============================================================
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id CHAR(36) NOT NULL,
    user_id CHAR(36) NULL,
    guest_name VARCHAR(100),
    guest_email VARCHAR(100),
    content TEXT NOT NULL,
    parent_id INT DEFAULT NULL,
    status ENUM('pending', 'approved', 'spam', 'deleted') DEFAULT 'pending',
    ip_address VARCHAR(45),
    user_agent TEXT,
    moderated_by CHAR(36) NULL,
    moderated_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- ADVERTISEMENTS (with scheduling and device targeting)
-- ============================================================
CREATE TABLE advertisements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    position ENUM('header', 'sidebar', 'content-top', 'content-middle', 'content-bottom', 'popup', 'footer', 'in-article', 'sticky') NOT NULL,
    type ENUM('image', 'google_adsense', 'custom_html', 'video') NOT NULL,
    content TEXT,
    link_url VARCHAR(255),
    image_url VARCHAR(255),
    image_alt VARCHAR(255),
    device_target ENUM('all', 'desktop', 'mobile', 'tablet') DEFAULT 'all',
    start_date DATETIME NULL,
    end_date DATETIME NULL,
    max_views INT DEFAULT 0,
    max_clicks INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    views INT DEFAULT 0,
    clicks INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- MEDIA LIBRARY (with folders and WebP metadata)
-- ============================================================
CREATE TABLE media (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT DEFAULT 0,
    width INT DEFAULT 0,
    height INT DEFAULT 0,
    alt_text VARCHAR(255),
    caption TEXT,
    credit VARCHAR(255),
    folder_id INT DEFAULT NULL,
    webp_path VARCHAR(255) NULL,
    thumbnail_path VARCHAR(255) NULL,
    is_optimized TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- MEDIA FOLDERS
-- ============================================================
CREATE TABLE media_folders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    parent_id INT DEFAULT NULL,
    user_id CHAR(36),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES media_folders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- BOOKMARKS / SAVED ARTICLES
-- ============================================================
CREATE TABLE bookmarks (
    user_id CHAR(36) NOT NULL,
    news_id CHAR(36) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, news_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE
);

-- ============================================================
-- NEWSLETTER SUBSCRIPTIONS
-- ============================================================
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    token VARCHAR(64) NULL,
    is_active TINYINT(1) DEFAULT 1,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME NULL
);

-- ============================================================
-- OTP TOKENS (for password reset, 2FA, email verification)
-- ============================================================
CREATE TABLE otp_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id CHAR(36) NOT NULL,
    purpose ENUM('password_reset', 'email_verification', 'two_factor', 'login') NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    is_used TINYINT(1) DEFAULT 0,
    attempts INT DEFAULT 0,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_otp_lookup (user_id, purpose, token)
);

-- ============================================================
-- SESSIONS (server-side session tracking)
-- ============================================================
CREATE TABLE sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id CHAR(36) NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload TEXT,
    last_activity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_sessions_last_activity (last_activity)
);

-- ============================================================
-- LOGIN HISTORY
-- ============================================================
CREATE TABLE login_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id CHAR(36) NULL,
    email VARCHAR(100),
    ip_address VARCHAR(45),
    user_agent TEXT,
    status ENUM('success', 'failed', 'locked', '2fa_pending') NOT NULL,
    fail_reason VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_login_history_user (user_id),
    INDEX idx_login_history_ip (ip_address)
);

-- ============================================================
-- ANALYTICS EVENTS
-- ============================================================
CREATE TABLE analytics_events (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    event_type ENUM('page_view', 'article_view', 'share', 'click', 'search', 'download') NOT NULL,
    news_id CHAR(36) NULL,
    category_id INT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    referer TEXT,
    country VARCHAR(2) NULL,
    device_type ENUM('desktop', 'mobile', 'tablet', 'unknown') DEFAULT 'unknown',
    session_id VARCHAR(128) NULL,
    metadata JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_analytics_event_type (event_type, created_at),
    INDEX idx_analytics_news (news_id)
);

-- ============================================================
-- AUDIT LOGS
-- ============================================================
CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id CHAR(36) NULL,
    action VARCHAR(255) NOT NULL,
    resource_type VARCHAR(50) NOT NULL,
    resource_id VARCHAR(36) NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_resource (resource_type, resource_id),
    INDEX idx_audit_created (created_at)
);

-- ============================================================
-- POLLS
-- ============================================================
CREATE TABLE polls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(500) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    status ENUM('active', 'closed', 'draft') DEFAULT 'draft',
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    created_by CHAR(36),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE poll_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    label VARCHAR(255) NOT NULL,
    votes INT DEFAULT 0,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
);

CREATE TABLE poll_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    option_id INT NOT NULL,
    user_id CHAR(36) NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
    FOREIGN KEY (option_id) REFERENCES poll_options(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_poll_user (poll_id, user_id)
);

-- ============================================================
-- SITE SETTINGS (key-value store)
-- ============================================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) UNIQUE NOT NULL,
    `value` LONGTEXT,
    `group` VARCHAR(50) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO settings (`key`, `value`, `group`) VALUES
('site_name', 'SwatantraPost', 'general'),
('site_tagline', 'Independent journalism with bold storytelling.', 'general'),
('site_email', 'noreply@swatantrapost.com', 'general'),
('site_timezone', 'Asia/Kathmandu', 'general'),
('site_language', 'en', 'general'),
('seo_meta_title', 'SwatantraPost | Independent News', 'seo'),
('seo_meta_description', 'SwatantraPost brings you independent journalism with bold storytelling from Nepal and around the world.', 'seo'),
('seo_og_image', '', 'seo'),
('social_twitter', '', 'social'),
('social_facebook', '', 'social'),
('social_instagram', '', 'social'),
('mail_driver', 'smtp', 'mail'),
('mail_host', '', 'mail'),
('mail_port', '587', 'mail'),
('mail_username', '', 'mail'),
('mail_password', '', 'mail'),
('mail_encryption', 'tls', 'mail'),
('recaptcha_site_key', '', 'security'),
('recaptcha_secret_key', '', 'security'),
('backup_enabled', '0', 'system'),
('backup_frequency', 'daily', 'system');
