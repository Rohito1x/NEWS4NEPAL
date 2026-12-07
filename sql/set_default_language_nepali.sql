-- ==============================================================================
-- Migration: Set Nepali (ne) as Default Site Language
-- Project: News4Nepal
-- ==============================================================================

INSERT INTO `settings` (`group`, `key`, `value`)
VALUES ('general', 'site_language', 'ne')
ON DUPLICATE KEY UPDATE `value` = 'ne', `group` = 'general';
