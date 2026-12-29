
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
