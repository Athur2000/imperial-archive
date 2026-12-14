<?php

declare(strict_types=1);

final class CampaignSecretMessage
{
    public function playersInCampaign(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.id, u.name
             FROM campaign_players cp
             JOIN users u ON u.id = cp.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE cp.campaign_id = :campaign_id AND u.active = TRUE AND r.name = "player"
             ORDER BY u.name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function sentInCampaign(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT sm.*, recipient.name AS recipient_name, sender.name AS sender_name
             FROM campaign_secret_messages sm
             JOIN users recipient ON recipient.id = sm.recipient_id
             JOIN users sender ON sender.id = sm.sender_id
             WHERE sm.campaign_id = :campaign_id
             ORDER BY sm.created_at DESC, sm.id DESC'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function receivedForPlayer(int $campaignId, int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, title, content, created_at
             FROM campaign_secret_messages
             WHERE campaign_id = :campaign_id AND recipient_id = :recipient_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['campaign_id' => $campaignId, 'recipient_id' => $userId]);
        return $statement->fetchAll();
    }

    public function create(
        int $campaignId,
        int $senderId,
        int $recipientId,
        string $title,
        string $content
    ): int {
        $recipient = Database::connection()->prepare(
            'SELECT 1
             FROM campaign_players cp
             JOIN users u ON u.id = cp.user_id
             JOIN roles r ON r.id = u.role_id
             WHERE cp.campaign_id = :campaign_id AND cp.user_id = :recipient_id
               AND u.active = TRUE AND r.name = "player"'
        );
        $recipient->execute(['campaign_id' => $campaignId, 'recipient_id' => $recipientId]);
        if (!$recipient->fetchColumn()) {
            throw new DomainException('O destinatário precisa ser um jogador ativo desta campanha.');
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO campaign_secret_messages
             (campaign_id, sender_id, recipient_id, title, content)
             VALUES (:campaign_id, :sender_id, :recipient_id, :title, :content)'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'sender_id' => $senderId,
            'recipient_id' => $recipientId,
            'title' => trim($title),
            'content' => trim($content),
        ]);
        return (int) Database::connection()->lastInsertId();
    }
}
