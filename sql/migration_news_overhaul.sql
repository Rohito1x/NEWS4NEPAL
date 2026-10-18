-- Migration: News system overhaul
-- Adds subtitle, publish_position, news_gallery, proper indexes

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Add subtitle column to news
ALTER TABLE `news`
    ADD COLUMN `subtitle` VARCHAR(500) NULL AFTER `title`,
    ADD COLUMN `sub_category_id` INT(11) NULL AFTER `category_id`,
    ADD INDEX `idx_sub_category` (`sub_category_id`),
    ADD INDEX `idx_status_published` (`status`, `published_at`),
    ADD INDEX `idx_views` (`views`),
    ADD INDEX `idx_created_at` (`created_at`),
    ADD INDEX `idx_author` (`author_id`),
    ADD INDEX `idx_editor` (`editor_id`);

-- 2. Create publish_positions table
CREATE TABLE IF NOT EXISTS `publish_positions` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `description` TEXT,
    `sort_order` INT(11) DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create news_publish_positions pivot table
CREATE TABLE IF NOT EXISTS `news_publish_positions` (
    `news_id` CHAR(36) NOT NULL,
    `position_id` INT(11) NOT NULL,
    PRIMARY KEY (`news_id`, `position_id`),
    FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`position_id`) REFERENCES `publish_positions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Seed publish positions
INSERT IGNORE INTO `publish_positions` (`name`, `slug`, `description`, `sort_order`) VALUES
('Top Banner', 'top-banner', 'Top banner section on homepage', 1),
('Breaking News', 'breaking-news', 'Breaking news ticker/section', 2),
('Hero Slider', 'hero-slider', 'Hero/main slider on homepage', 3),
('Featured News', 'featured-news', 'Featured stories section', 4),
('Trending News', 'trending-news', 'Trending/popular stories', 5),
('Latest News', 'latest-news', 'Latest news section', 6),
('Middle Section', 'middle-section', 'Middle section on homepage', 7),
('Sidebar', 'sidebar', 'Sidebar widget/area', 8),
('Footer', 'footer', 'Footer section', 9);

-- 5. Create news_gallery table for multiple images per article
CREATE TABLE IF NOT EXISTS `news_gallery` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `news_id` CHAR(36) NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `image_alt` VARCHAR(255) DEFAULT NULL,
    `image_caption` TEXT DEFAULT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_gallery_news` (`news_id`),
    FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Add FULLTEXT indexes for search
ALTER TABLE `news`
    ADD FULLTEXT INDEX `ft_search` (`title`, `excerpt`, `content`);

-- 7. Add cascade deletes to foreign keys that should cascade
ALTER TABLE `news_revisions` DROP FOREIGN KEY `news_revisions_ibfk_1`;
ALTER TABLE `news_revisions` ADD CONSTRAINT `news_revisions_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE;

ALTER TABLE `news_tags` DROP FOREIGN KEY `news_tags_ibfk_1`;
ALTER TABLE `news_tags` ADD CONSTRAINT `news_tags_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE;

ALTER TABLE `bookmarks` DROP FOREIGN KEY `bookmarks_ibfk_2`;
ALTER TABLE `bookmarks` ADD CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE;

ALTER TABLE `analytics_events` DROP FOREIGN KEY `analytics_events_ibfk_1`;
ALTER TABLE `analytics_events` ADD CONSTRAINT `analytics_events_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE SET NULL;

ALTER TABLE `comments` DROP FOREIGN KEY `comments_ibfk_1`;
ALTER TABLE `comments` ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE;

-- 8. Add sub_category foreign key
ALTER TABLE `news`
    ADD CONSTRAINT `fk_sub_category` FOREIGN KEY (`sub_category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
