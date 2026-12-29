
ALTER TABLE characters
    ADD COLUMN IF NOT EXISTS approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER status;

ALTER TABLE npcs
    ADD COLUMN IF NOT EXISTS visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants' AFTER status;

ALTER TABLE session_logs
    ADD COLUMN IF NOT EXISTS visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants' AFTER is_secret;

CREATE TABLE IF NOT EXISTS campaign_invites (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_by INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_campaign_invites_campaign (campaign_id),
    CONSTRAINT fk_campaign_invites_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_campaign_invites_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mission_npcs (
    mission_id INT UNSIGNED NOT NULL,
    npc_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (mission_id, npc_id),
    CONSTRAINT fk_mission_npcs_mission FOREIGN KEY (mission_id) REFERENCES missions(id) ON DELETE CASCADE,
    CONSTRAINT fk_mission_npcs_npc FOREIGN KEY (npc_id) REFERENCES npcs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory_events (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    character_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    action ENUM('granted','updated','removed') NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_inventory_events_character_date (character_id, created_at),
    CONSTRAINT fk_inventory_events_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_events_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_events_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS campaign_records (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(50) NOT NULL,
    content TEXT NOT NULL,
    visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants',
    attachment_path VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_campaign_records_campaign_date (campaign_id, created_at),
    INDEX idx_campaign_records_visibility (visibility),
    CONSTRAINT fk_campaign_records_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_campaign_records_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;
