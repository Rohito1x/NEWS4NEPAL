-- ==============================================================================
-- Migration: Add Facebook Graph API Auto-Publish Columns
-- Project: News4Nepal
-- ==============================================================================

-- 1. If your primary table is named 'news' (current project default):
ALTER TABLE `news`
ADD COLUMN `fb_post_id` VARCHAR(255) NULL DEFAULT NULL AFTER `status`,
ADD COLUMN `fb_posted_at` DATETIME NULL DEFAULT NULL AFTER `fb_post_id`,
ADD INDEX `idx_news_fb_post_id` (`fb_post_id`);

-- 2. If your database table is named 'articles' (for compatibility):
-- ALTER TABLE `articles`
-- ADD COLUMN `fb_post_id` VARCHAR(255) NULL DEFAULT NULL AFTER `status`,
-- ADD COLUMN `fb_posted_at` DATETIME NULL DEFAULT NULL AFTER `fb_post_id`,
-- ADD INDEX `idx_articles_fb_post_id` (`fb_post_id`);
