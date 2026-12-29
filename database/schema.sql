CREATE TABLE IF NOT EXISTS roles (
    id SMALLINT UNSIGNED PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id SMALLINT UNSIGNED NOT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS factions (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL UNIQUE,
    category VARCHAR(40) NOT NULL,
    description TEXT NOT NULL,
    history TEXT,
    ideology TEXT,
    abilities TEXT,
    specialties TEXT,
    equipment TEXT,
    strengths TEXT,
    limitations TEXT,
    image_path VARCHAR(255),
    status ENUM('available','restricted','forbidden','npc_only') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_factions_category (category),
    INDEX idx_factions_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS campaigns (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    cover_image VARCHAR(255),
    game_master_id INT UNSIGNED NOT NULL,
    status ENUM('active','paused','archived','completed') NOT NULL DEFAULT 'active',
    rules_json JSON,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_campaigns_master FOREIGN KEY (game_master_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS campaign_players (
    campaign_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (campaign_id, user_id),
    CONSTRAINT fk_campaign_players_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_campaign_players_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS characters (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NOT NULL,
    faction_id INT UNSIGNED,
    name VARCHAR(120) NOT NULL,
    portrait VARCHAR(255),
    origin VARCHAR(150),
    role_name VARCHAR(150),
    rank_name VARCHAR(150),
    age VARCHAR(30),
    backstory TEXT,
    personality TEXT,
    objectives TEXT,
    status ENUM('active','injured','missing','dead') NOT NULL DEFAULT 'active',
    approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    wound_points INT DEFAULT 0,
    corruption_points INT DEFAULT 0,
    experience_points INT DEFAULT 0,
    life_current INT UNSIGNED NULL,
    life_max INT UNSIGNED NULL,
    vigor_current INT UNSIGNED NULL,
    vigor_max INT UNSIGNED NULL,
    strength INT UNSIGNED NOT NULL DEFAULT 0,
    defense INT UNSIGNED NOT NULL DEFAULT 0,
    accuracy INT UNSIGNED NOT NULL DEFAULT 0,
    intelligence INT UNSIGNED NOT NULL DEFAULT 0,
    perception INT UNSIGNED NOT NULL DEFAULT 0,
    determination INT UNSIGNED NOT NULL DEFAULT 0,
    initiative INT UNSIGNED NOT NULL DEFAULT 0,
    mobility INT UNSIGNED NOT NULL DEFAULT 0,
    resistance INT UNSIGNED NOT NULL DEFAULT 0,
    luck INT UNSIGNED NOT NULL DEFAULT 0,
    stealth INT UNSIGNED NOT NULL DEFAULT 0,
    sanity_current INT UNSIGNED NOT NULL DEFAULT 100,
    sanity_max INT UNSIGNED NOT NULL DEFAULT 100,
    faith INT UNSIGNED NOT NULL DEFAULT 0,
    fury_current INT UNSIGNED NOT NULL DEFAULT 0,
    fury_max INT UNSIGNED NOT NULL DEFAULT 100,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_characters_status (status),
    UNIQUE KEY uq_characters_campaign_user (campaign_id, user_id),
    CONSTRAINT fk_characters_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_characters_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_characters_faction FOREIGN KEY (faction_id) REFERENCES factions(id)
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS character_attributes (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    character_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    value INT NOT NULL DEFAULT 0,
    minimum_value INT,
    maximum_value INT,
    modifier INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_attributes_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_attributes_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS character_skills (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    character_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    rank_value INT NOT NULL DEFAULT 0,
    specialization VARCHAR(150),
    CONSTRAINT fk_character_skills_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS locations (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED,
    name VARCHAR(150) NOT NULL,
    type VARCHAR(80),
    description TEXT,
    visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_locations_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    role_id SMALLINT UNSIGNED NOT NULL,
    permission_key VARCHAR(100) NOT NULL,
    is_allowed BOOLEAN NOT NULL DEFAULT TRUE,
    UNIQUE KEY uq_role_permission (role_id, permission_key),
    CONSTRAINT fk_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS missions (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(50),
    description TEXT,
    objective TEXT,
    secondary_objectives TEXT,
    location VARCHAR(200),
    threat_level VARCHAR(40),
    enemy_faction_id INT UNSIGNED,
    rewards TEXT,
    consequences TEXT,
    result TEXT,
    status ENUM('pending','active','completed','failed','archived') NOT NULL DEFAULT 'pending',
    visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_missions_status (status),
    INDEX idx_missions_visibility (visibility),
    CONSTRAINT fk_missions_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_missions_enemy FOREIGN KEY (enemy_faction_id) REFERENCES factions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mission_participants (
    mission_id INT UNSIGNED NOT NULL,
    character_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (mission_id, character_id),
    CONSTRAINT fk_mission_participants_mission FOREIGN KEY (mission_id) REFERENCES missions(id) ON DELETE CASCADE,
    CONSTRAINT fk_mission_participants_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS items (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    image_path VARCHAR(255),
    category VARCHAR(50) NOT NULL,
    description TEXT,
    weight DECIMAL(8,2),
    effects TEXT,
    modifiers TEXT,
    requirements TEXT,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS character_inventory (
    character_id INT UNSIGNED NOT NULL,
    item_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    equipped BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (character_id, item_id),
    CONSTRAINT fk_inventory_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE,
    CONSTRAINT fk_inventory_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS npcs (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    faction_id INT UNSIGNED,
    name VARCHAR(120) NOT NULL,
    image_path VARCHAR(255),
    npc_type VARCHAR(50),
    description TEXT,
    history TEXT,
    personality TEXT,
    objectives TEXT,
    attributes_json JSON,
    skills TEXT,
    equipment TEXT,
    status VARCHAR(30) NOT NULL DEFAULT 'active',
    visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_npcs_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_npcs_faction FOREIGN KEY (faction_id) REFERENCES factions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mission_npcs (
    mission_id INT UNSIGNED NOT NULL,
    npc_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (mission_id, npc_id),
    CONSTRAINT fk_mission_npcs_mission FOREIGN KEY (mission_id) REFERENCES missions(id) ON DELETE CASCADE,
    CONSTRAINT fk_mission_npcs_npc FOREIGN KEY (npc_id) REFERENCES npcs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lore_entries (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(50) NOT NULL,
    content TEXT NOT NULL,
    source_type ENUM('official','campaign') NOT NULL DEFAULT 'campaign',
    visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lore_category (category),
    INDEX idx_lore_visibility (visibility)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dice_rolls (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED,
    expression VARCHAR(100) NOT NULL,
    dice_type VARCHAR(10) NOT NULL,
    dice_count TINYINT UNSIGNED NOT NULL,
    modifier SMALLINT NOT NULL DEFAULT 0,
    mode VARCHAR(20) NOT NULL DEFAULT 'normal',
    visibility ENUM('public','private','gm') NOT NULL DEFAULT 'public',
    individual_results JSON NOT NULL,
    total INT NOT NULL,
    rolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dice_user_time (user_id, rolled_at),
    INDEX idx_dice_campaign_time (campaign_id, rolled_at),
    INDEX idx_dice_visibility (visibility),
    CONSTRAINT fk_dice_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_dice_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sessions (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    session_date DATE,
    summary TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sessions_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS session_logs (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    session_id INT UNSIGNED NOT NULL,
    log_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    is_secret BOOLEAN NOT NULL DEFAULT FALSE,
    visibility ENUM('public','participants','gm') NOT NULL DEFAULT 'participants',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_session_logs_session FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS campaign_secret_messages (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    campaign_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    recipient_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_secret_messages_recipient (campaign_id, recipient_id, created_at),
    INDEX idx_secret_messages_campaign_date (campaign_id, created_at),
    CONSTRAINT fk_secret_messages_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_secret_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_secret_messages_recipient FOREIGN KEY (campaign_id, recipient_id)
        REFERENCES campaign_players(campaign_id, user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS character_deaths (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    character_id INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NOT NULL,
    death_date DATE,
    circumstances TEXT,
    last_words TEXT,
    deeds TEXT,
    portrait VARCHAR(255),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_deaths_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE,
    CONSTRAINT fk_deaths_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
