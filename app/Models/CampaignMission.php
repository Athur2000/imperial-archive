<?php

declare(strict_types=1);

final class CampaignMission
{
    public function all(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT m.*, f.name AS enemy_faction_name,
                    (SELECT GROUP_CONCAT(mn.npc_id ORDER BY mn.npc_id SEPARATOR ",")
                     FROM mission_npcs mn WHERE mn.mission_id = m.id) AS npc_ids,
                    (SELECT GROUP_CONCAT(n.name ORDER BY n.name SEPARATOR ", ")
                     FROM mission_npcs mn JOIN npcs n ON n.id = mn.npc_id
                     WHERE mn.mission_id = m.id) AS npc_names,
                    (SELECT GROUP_CONCAT(mp.character_id ORDER BY mp.character_id SEPARATOR ",")
                     FROM mission_participants mp WHERE mp.mission_id = m.id) AS character_ids,
                    (SELECT GROUP_CONCAT(ch.name ORDER BY ch.name SEPARATOR ", ")
                     FROM mission_participants mp JOIN characters ch ON ch.id = mp.character_id
                     WHERE mp.mission_id = m.id) AS character_names
             FROM missions m
             LEFT JOIN factions f ON f.id = m.enemy_faction_id
             WHERE m.campaign_id = :campaign_id
             ORDER BY FIELD(m.status, "active", "pending", "completed", "failed", "archived"), m.updated_at DESC'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function create(int $campaignId, array $data): int
    {
        $npcIds = $data['npc_ids'] ?? [];
        $characterIds = $data['character_ids'] ?? [];
        unset($data['npc_ids'], $data['character_ids']);
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT campaign_mission_create');
        }
        try {
            $statement = $db->prepare(
                'INSERT INTO missions
                 (campaign_id, name, code, description, objective, secondary_objectives, location,
                  threat_level, enemy_faction_id, rewards, consequences, status, visibility)
                 VALUES
                 (:campaign_id, :name, :code, :description, :objective, :secondary_objectives, :location,
                  :threat_level, :enemy_faction_id, :rewards, :consequences, :status, :visibility)'
            );
            $statement->execute($data + ['campaign_id' => $campaignId]);
            $missionId = (int) $db->lastInsertId();
            $this->replaceRelations($db, $missionId, $npcIds, $characterIds);
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT campaign_mission_create');
            }
            return $missionId;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT campaign_mission_create');
                $db->exec('RELEASE SAVEPOINT campaign_mission_create');
            }
            throw $exception;
        }
    }

    public function update(int $campaignId, int $missionId, array $data): bool
    {
        $npcIds = $data['npc_ids'] ?? [];
        $characterIds = $data['character_ids'] ?? [];
        unset($data['npc_ids'], $data['character_ids']);
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT campaign_mission_update');
        }
        try {
            $statement = $db->prepare(
                'UPDATE missions SET name = :name, code = :code, description = :description,
                    objective = :objective, secondary_objectives = :secondary_objectives,
                    location = :location, threat_level = :threat_level, enemy_faction_id = :enemy_faction_id,
                    status = :status, visibility = :visibility, result = :result,
                    rewards = :rewards, consequences = :consequences
                 WHERE id = :mission_id AND campaign_id = :campaign_id'
            );
            $statement->execute($data + [
                'mission_id' => $missionId,
                'campaign_id' => $campaignId,
            ]);
            if ($statement->rowCount() > 0) {
                $exists = true;
            } else {
                $check = $db->prepare(
                    'SELECT 1 FROM missions WHERE id = :mission_id AND campaign_id = :campaign_id'
                );
                $check->execute(['mission_id' => $missionId, 'campaign_id' => $campaignId]);
                $exists = (bool) $check->fetchColumn();
            }
            if (!$exists) {
                if ($ownsTransaction) {
                    $db->rollBack();
                } else {
                    $db->exec('ROLLBACK TO SAVEPOINT campaign_mission_update');
                    $db->exec('RELEASE SAVEPOINT campaign_mission_update');
                }
                return false;
            }
            $this->replaceRelations($db, $missionId, $npcIds, $characterIds);
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT campaign_mission_update');
            }
            return true;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT campaign_mission_update');
                $db->exec('RELEASE SAVEPOINT campaign_mission_update');
            }
            throw $exception;
        }
    }

    public function factions(): array
    {
        return Database::connection()->query(
            'SELECT id, name FROM factions WHERE status IN ("available", "restricted") ORDER BY name'
        )->fetchAll();
    }

    private function replaceRelations(PDO $db, int $missionId, array $npcIds, array $characterIds): void
    {
        $db->prepare('DELETE FROM mission_npcs WHERE mission_id = :mission_id')->execute(['mission_id' => $missionId]);
        $db->prepare('DELETE FROM mission_participants WHERE mission_id = :mission_id')->execute(['mission_id' => $missionId]);
        $npcInsert = $db->prepare('INSERT INTO mission_npcs (mission_id, npc_id) VALUES (:mission_id, :related_id)');
        foreach ($npcIds as $npcId) {
            $npcInsert->execute(['mission_id' => $missionId, 'related_id' => $npcId]);
        }
        $characterInsert = $db->prepare(
            'INSERT INTO mission_participants (mission_id, character_id) VALUES (:mission_id, :related_id)'
        );
        foreach ($characterIds as $characterId) {
            $characterInsert->execute(['mission_id' => $missionId, 'related_id' => $characterId]);
        }
    }
}
