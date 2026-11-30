-- Creative Group - Phase 2 authentication migration
-- Target: MariaDB 10.4.32+ / MySQL 8+
-- Safe to run on the existing creative_technology_group database.
-- Adds a per-user session version so password changes and resets revoke
-- previously issued application sessions without introducing a sessions table.

SET @ctg_session_version_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'session_version'
);

SET @ctg_session_version_sql := IF(
    @ctg_session_version_exists = 0,
    'ALTER TABLE `users` ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `last_login_at`',
    'SELECT 1'
);

PREPARE ctg_session_version_stmt FROM @ctg_session_version_sql;
EXECUTE ctg_session_version_stmt;
DEALLOCATE PREPARE ctg_session_version_stmt;
