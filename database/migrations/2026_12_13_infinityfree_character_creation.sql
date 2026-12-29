-- Execute este arquivo no phpMyAdmin do InfinityFree.
-- Banco: selecione o banco da campanha antes de importar.

ALTER TABLE characters
    ADD COLUMN IF NOT EXISTS portrait VARCHAR(255) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER status,
    ADD COLUMN IF NOT EXISTS life_current INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS life_max INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS vigor_current INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS vigor_max INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS strength INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS defense INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS accuracy INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS intelligence INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS perception INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS determination INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS initiative INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS mobility INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS resistance INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS luck INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS stealth INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS sanity_current INT UNSIGNED NOT NULL DEFAULT 100,
    ADD COLUMN IF NOT EXISTS sanity_max INT UNSIGNED NOT NULL DEFAULT 100,
    ADD COLUMN IF NOT EXISTS faith INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS fury_current INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS fury_max INT UNSIGNED NOT NULL DEFAULT 100;

SET @character_unique_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'characters'
      AND index_name = 'uq_characters_campaign_user'
);
SET @add_character_unique_sql = IF(
    @character_unique_exists = 0,
    'ALTER TABLE characters ADD UNIQUE KEY uq_characters_campaign_user (campaign_id, user_id)',
    'SELECT 1'
);
PREPARE add_character_unique_statement FROM @add_character_unique_sql;
EXECUTE add_character_unique_statement;
DEALLOCATE PREPARE add_character_unique_statement;

CREATE TABLE IF NOT EXISTS character_critical_wounds (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    character_id INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL,
    severity ENUM('leve','moderada','grave','critica') NOT NULL DEFAULT 'leve',
    effects TEXT,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_wounds_character (character_id),
    CONSTRAINT fk_wounds_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE,
    CONSTRAINT fk_wounds_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_wounds_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS character_status_history (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    character_id INT UNSIGNED NOT NULL,
    changed_by INT UNSIGNED NOT NULL,
    field_name VARCHAR(60) NOT NULL,
    old_value TEXT,
    new_value TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_history_character (character_id, created_at),
    CONSTRAINT fk_status_history_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_status_history_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE,
    CONSTRAINT fk_status_history_user FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;
