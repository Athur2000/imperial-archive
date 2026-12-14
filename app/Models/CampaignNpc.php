<?php

declare(strict_types=1);

final class CampaignNpc
{
    public function all(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT n.*, f.name AS faction_name FROM npcs n
             LEFT JOIN factions f ON f.id = n.faction_id
             WHERE n.campaign_id = :campaign_id
             ORDER BY n.name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function create(int $campaignId, array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO npcs
             (campaign_id, faction_id, name, npc_type, description, history, personality,
              objectives, skills, equipment, status, visibility)
             VALUES
             (:campaign_id, :faction_id, :name, :npc_type, :description, :history, :personality,
              :objectives, :skills, :equipment, :status, :visibility)'
        );
        $statement->execute($data + ['campaign_id' => $campaignId]);
        return (int) Database::connection()->lastInsertId();
    }

    public function setStatus(int $campaignId, int $npcId, string $status): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE npcs SET status = :status WHERE id = :npc_id AND campaign_id = :campaign_id'
        );
        $statement->execute([
            'status' => $status,
            'npc_id' => $npcId,
            'campaign_id' => $campaignId,
        ]);
        return $statement->rowCount() > 0 || $this->existsInCampaign($campaignId, $npcId);
    }

    public function update(int $campaignId, int $npcId, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE npcs SET faction_id = :faction_id, name = :name, npc_type = :npc_type,
                description = :description, history = :history, personality = :personality,
                objectives = :objectives, skills = :skills, equipment = :equipment,
                visibility = :visibility
             WHERE id = :npc_id AND campaign_id = :campaign_id'
        );
        $statement->execute($data + ['npc_id' => $npcId, 'campaign_id' => $campaignId]);
        return $statement->rowCount() > 0 || $this->existsInCampaign($campaignId, $npcId);
    }

    public function factions(): array
    {
        return Database::connection()->query(
            'SELECT id, name FROM factions WHERE status IN ("available", "restricted") ORDER BY name'
        )->fetchAll();
    }

    private function existsInCampaign(int $campaignId, int $npcId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM npcs WHERE id = :npc_id AND campaign_id = :campaign_id'
        );
        $statement->execute(['npc_id' => $npcId, 'campaign_id' => $campaignId]);
        return (bool) $statement->fetchColumn();
    }
}
