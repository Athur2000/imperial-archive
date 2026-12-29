-- Atualização de integridade e índice de performance (2026-12-29)
-- Execute com backup prévio do banco.

ALTER TABLE dice_rolls
    ADD INDEX idx_dice_campaign_time (campaign_id, rolled_at);

ALTER TABLE character_deaths
    DROP FOREIGN KEY fk_deaths_character,
    DROP FOREIGN KEY fk_deaths_campaign,
    ADD CONSTRAINT fk_deaths_character FOREIGN KEY (character_id) REFERENCES characters(id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_deaths_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE;
