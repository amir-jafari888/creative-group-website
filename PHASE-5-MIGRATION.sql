-- Phase 5: link one client profile to one authenticated user.
-- Safe to re-run on MariaDB 10.4. Existing clients remain unlinked (user_id=NULL).
DELIMITER //
DROP PROCEDURE IF EXISTS migrate_phase5_client_user_link//
CREATE PROCEDURE migrate_phase5_client_user_link()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND COLUMN_NAME='user_id'
    ) THEN
        ALTER TABLE clients ADD COLUMN user_id BIGINT(20) UNSIGNED NULL AFTER id;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND INDEX_NAME='uq_clients_user_id'
    ) THEN
        ALTER TABLE clients ADD UNIQUE KEY uq_clients_user_id (user_id);
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND CONSTRAINT_NAME='fk_clients_user'
    ) THEN
        ALTER TABLE clients
            ADD CONSTRAINT fk_clients_user
            FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;
END//
CALL migrate_phase5_client_user_link()//
DROP PROCEDURE migrate_phase5_client_user_link//
DELIMITER ;
