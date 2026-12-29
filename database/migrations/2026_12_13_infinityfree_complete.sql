-- Imperial Archives - migração completa para InfinityFree
-- Execute uma vez no phpMyAdmin após selecionar o banco da aplicação.
-- Baseada no schema atual da aplicação; não usa CREATE PROCEDURE.

-- ==========================================================
-- Ficha do personagem: aprovação, foto e campos do mestre
-- ==========================================================

ALTER TABLE characters
    ADD COLUMN IF NOT EXISTS portrait VARCHAR(255) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS faction_id INT UNSIGNED NULL AFTER campaign_id,
    ADD COLUMN IF NOT EXISTS approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER status,
    ADD COLUMN IF NOT EXISTS wound_points INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS corruption_points INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS experience_points INT UNSIGNED NOT NULL DEFAULT 0,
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

-- Garante que todas as facções existam e possam preencher fichas antigas.
INSERT INTO factions (name, category, description, history, ideology, specialties, equipment, strengths, limitations, image_path, status) VALUES
('Adeptus Astartes', 'Imperium da Humanidade', 'Guardioes sobre-humanos das linhagens leais do Imperium.', '', 'Dever absoluto e protecao da Humanidade.', 'Combate corpo a corpo e guerra orbital.', 'Armaduras servoassistidas e bolter.', 'Resistencia e poderio individual.', 'Efetivo limitado.', '/assets/fotos/Adeptus Astartes.webp', 'available'),
('Astra Militarum', 'Imperium da Humanidade', 'A vasta força militar convencional do Imperium.', '', 'Sacrificio coletivo.', 'Infantaria, armas combinadas e blindados.', 'Lasgun e blindados.', 'Numero e fogo concentrado.', 'Logistica e moral.', '/assets/fotos/Astra Militarum.webp', 'available'),
('Adepta Sororitas', 'Imperium da Humanidade', 'Ordens religiosas de guerreiras do culto Imperial.', '', 'Fe extrema no Imperador.', 'Combate e guerra santa.', 'Armas eclesiasticas e flamers.', 'Determinação e fé.', 'Fanatismo.', '/assets/fotos/Adepta Sororitas.jpg', 'available'),
('Adeptus Mechanicus', 'Imperium da Humanidade', 'Culto da maquina responsavel pela tecnologia do Imperium.', '', 'Preservacao do conhecimento.', 'Tecnologia, forja e robotica.', 'Exoesqueleto e servoskulls.', 'Armas avancadas.', 'Burocracia.', '/assets/fotos/Adeptus Mechanicus.jpg', 'available'),
('Adeptus Custodes', 'Imperium da Humanidade', 'Guarda pessoal de elite do Imperador.', '', 'Protecao absoluta do legado imperial.', 'Guarda de elite e combate individual.', 'Armadura dourada e armas Custodes.', 'Excelência extrema.', 'Efetivo extremamente limitado.', '/assets/fotos/Adeptus Custodes.jpg', 'restricted'),
('Inquisição', 'Imperium da Humanidade', 'Instituicao responsavel por erradicar ameaças à humanidade.', '', 'Erradicacao de heresias.', 'Investigacao e combate clandestino.', 'Agentes, armas e recursos secretos.', 'Autoridade ampla.', 'Discricão extrema.', '/assets/fotos/Inquisitor.webp', 'available'),
('Officio Assassinorum', 'Imperium da Humanidade', 'Agencia secreta de assassinos especializados.', '', 'Execucao discreta de ameacas.', 'Infiltracao e eliminacao.', 'Veneno e camuflagem.', 'Precisao e segredo.', 'Pouca força convencional.', '/assets/fotos/Officio Assassinorum.jpg', 'restricted'),
('Imperial Knights', 'Imperium da Humanidade', 'Senhores nobres que pilotam maquinas de guerra enormes.', '', 'Honra dinastica.', 'Combate mecanizado pesado.', 'Escudos ionicos e armamentos pesados.', 'Blindagem e poder de fogo.', 'Logistica dependente.', '/assets/fotos/Imperial Knights.webp', 'available'),
('Thousand Sons', 'Forças do Caos', 'Guerreiros feiticeiros marcados pela Rubrica.', '', 'Conhecimento e destino.', 'Poder psiquico e manipulação arcana.', 'Armaduras rubricas e poderes warp.', 'Magia antiga.', 'Instabilidade psiquica.', '/assets/fotos/Thousand Sons.jpg', 'available')
ON DUPLICATE KEY UPDATE
    category = VALUES(category),
    description = VALUES(description),
    image_path = VALUES(image_path),
    status = VALUES(status),
    updated_at = CURRENT_TIMESTAMP;

-- Recupera a facção de fichas antigas que possuem a função, mas não o faction_id.
UPDATE characters c
JOIN factions f ON f.name = 'Adeptus Astartes'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano — Marine de Assalto','Dano — Devastador','Defesa — Linha de frente',
    'Infiltração — Batedor ou Vanguard','Suporte — Apotecário',
    'Suporte psíquico — Bibliotecário','Suporte técnico — Tecnomarine',
    'Comando — Sargento ou Capitão'
  );

UPDATE characters c JOIN factions f ON f.name = 'Astra Militarum'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano — Infantaria','Dano — Armas pesadas','Dano — Atirador de elite',
    'Defesa — Tripulante de blindado','Reconhecimento — Batedor',
    'Suporte — Médico de campo','Comando — Oficial de regimento'
  );

UPDATE characters c JOIN factions f ON f.name = 'Adepta Sororitas'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano — Irmã de Batalha','Dano corpo a corpo — Repentia',
    'Dano pesado — Retributora','Assalto móvel — Serafim',
    'Suporte — Hospitaleira','Suporte e liderança — Dialogus ou Canonesa'
  );

UPDATE characters c JOIN factions f ON f.name = 'Adeptus Mechanicus'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND (c.role_name IN (
    'Dano à distância — Skitarii Ranger','Dano de assalto — Skitarii Vanguard',
    'Dano corpo a corpo — Sicarian ou Electro-sacerdote','Infiltração — Sicarian Infiltrador',
    'Suporte técnico — Enginseer','Comando e tecnologia — Tecno-sacerdote',
    'Dano pesado — Kataphron'
  ) OR c.role_name LIKE '%Skitarii%'
     OR c.role_name LIKE '%Skitari%'
     OR c.role_name LIKE '%Sicarian%'
     OR c.role_name LIKE '%Enginseer%'
     OR c.role_name LIKE '%Kataphron%'
  );

UPDATE characters c JOIN factions f ON f.name = 'Adeptus Custodes'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano corpo a corpo — Guarda Custódio','Defesa — Custódio Warden',
    'Dano pesado — Terminator Allarus','Comando — Shield-Captain',
    'Suporte e liderança — Vexilus Praetor'
  );

UPDATE characters c JOIN factions f ON f.name = 'Inquisição'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Comando — Inquisidor','Dano — Agente de campo',
    'Infiltração — Acólito ou Operativo','Dano psíquico — Psíquico sancionado',
    'Suporte — Especialista ou Analista','Investigação — Interrogador'
  );

UPDATE characters c JOIN factions f ON f.name = 'Officio Assassinorum'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano à distância — Vindicare','Infiltração e disfarce — Callidus',
    'Dano de assalto — Eversor','Controle antipsíquico — Culexus'
  );

UPDATE characters c JOIN factions f ON f.name = 'Imperial Knights'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano à distância — Knight Errant','Dano corpo a corpo — Knight Gallant',
    'Dano pesado — Knight Crusader','Defesa — Knight Warden',
    'Batedor móvel — Armiger','Comando — Cavaleiro nobre'
  );

UPDATE characters c JOIN factions f ON f.name = 'Thousand Sons'
SET c.faction_id = f.id
WHERE (c.faction_id IS NULL OR c.faction_id = 0)
  AND c.role_name IN (
    'Dano — Feiticeiro','Controle psíquico — Manipulador do Warp',
    'Suporte — Ritualista ou Cabalista','Dano à distância — Guerreiro Rubrica',
    'Defesa — Terminator Scarab Occult','Assalto — Mutante Tzaangor'
  );

-- Uma única ficha por jogador em cada campanha.
SET @character_unique_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'characters'
      AND index_name = 'uq_characters_campaign_user'
);
SET @character_unique_sql = IF(
    @character_unique_exists = 0,
    'ALTER TABLE characters ADD UNIQUE KEY uq_characters_campaign_user (campaign_id, user_id)',
    'SELECT 1'
);
PREPARE character_unique_statement FROM @character_unique_sql;
EXECUTE character_unique_statement;
DEALLOCATE PREPARE character_unique_statement;

-- ==========================================================
-- Ferimentos críticos e histórico das alterações da ficha
-- ==========================================================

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

-- ==========================================================
-- Convites e mensagens privadas mestre -> jogador
-- ==========================================================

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

-- ==========================================================
-- Histórico de dados mestre/jogador
-- ==========================================================

CREATE TABLE IF NOT EXISTS dice_rolls (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NULL,
    expression VARCHAR(100) NOT NULL,
    dice_type VARCHAR(10) NOT NULL,
    dice_count TINYINT UNSIGNED NOT NULL,
    modifier SMALLINT NOT NULL DEFAULT 0,
    mode VARCHAR(20) NOT NULL DEFAULT 'normal',
    visibility ENUM('public','private','gm') NOT NULL DEFAULT 'public',
    individual_results JSON NOT NULL,
    total INT NOT NULL,
    rolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dice_campaign_time (campaign_id, rolled_at),
    INDEX idx_dice_user_time (user_id, rolled_at),
    INDEX idx_dice_visibility (visibility),
    CONSTRAINT fk_dice_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_dice_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE SET NULL
) ENGINE=InnoDB;
