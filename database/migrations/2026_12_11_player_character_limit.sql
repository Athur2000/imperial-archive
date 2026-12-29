
ALTER TABLE characters
    ADD UNIQUE KEY uq_characters_campaign_user (campaign_id, user_id);
