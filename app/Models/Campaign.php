<?php

declare(strict_types=1);

final class Campaign
{
    public function recent(int $limit = 5): array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.*, u.name AS gm_name
             FROM campaigns c
             JOIN users u ON u.id = c.game_master_id
             WHERE c.status = "active"
             ORDER BY c.created_at DESC
             LIMIT :limit'
        );
        $statement->bindValue('limit', $limit * 4, PDO::PARAM_INT);
        $statement->execute();
        $campaigns = [];
        foreach ($statement->fetchAll() as $campaign) {
            $rules = [];
            if (is_string($campaign['rules_json'] ?? null) && $campaign['rules_json'] !== '') {
                $decoded = json_decode($campaign['rules_json'], true);
                if (is_array($decoded)) {
                    $rules = $decoded;
                }
            }
            $privacy = (string) ($rules['privacy'] ?? 'private');
            if ($privacy !== 'private' && $privacy !== 'participants') {
                $campaigns[] = $campaign;
            }
            if (count($campaigns) >= $limit) {
                break;
            }
        }
        return $campaigns;
    }

    public function managedBy(int $userId, bool $isAdmin): array
    {
        $sql = 'SELECT c.*, u.name AS gm_name,
                       (SELECT COUNT(*) FROM campaign_players cp WHERE cp.campaign_id = c.id) AS player_count
                FROM campaigns c
                JOIN users u ON u.id = c.game_master_id';
        if (!$isAdmin) {
            $sql .= ' WHERE c.game_master_id = :user_id';
        }
        $sql .= ' ORDER BY c.updated_at DESC, c.id DESC';

        $statement = Database::connection()->prepare($sql);
        if (!$isAdmin) {
            $statement->bindValue('user_id', $userId, PDO::PARAM_INT);
        }
        $statement->execute();
        return $statement->fetchAll();
    }

    public function findManaged(int $campaignId, int $userId, bool $isAdmin): ?array
    {
        $sql = 'SELECT c.*, u.name AS gm_name
                FROM campaigns c
                JOIN users u ON u.id = c.game_master_id
                WHERE c.id = :campaign_id';
        if (!$isAdmin) {
            $sql .= ' AND c.game_master_id = :user_id';
        }
        $sql .= ' LIMIT 1';

        $statement = Database::connection()->prepare($sql);
        $statement->bindValue('campaign_id', $campaignId, PDO::PARAM_INT);
        if (!$isAdmin) {
            $statement->bindValue('user_id', $userId, PDO::PARAM_INT);
        }
        $statement->execute();
        $campaign = $statement->fetch();
        return $campaign ?: null;
    }

    public function create(string $name, string $description, int $gameMasterId): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO campaigns (name, description, game_master_id, status)
             VALUES (:name, :description, :game_master_id, "active")'
        );
        $statement->execute([
            'name' => trim($name),
            'description' => trim($description),
            'game_master_id' => $gameMasterId,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function canPlayerAccess(int $campaignId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM campaign_players WHERE campaign_id = :campaign_id AND user_id = :user_id'
        );
        $statement->execute(['campaign_id' => $campaignId, 'user_id' => $userId]);
        return (bool) $statement->fetchColumn();
    }

    public function updateSettings(int $campaignId, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE campaigns
             SET name = :name, description = :description, status = :status, rules_json = :rules_json
             WHERE id = :campaign_id'
        );
        $statement->execute([
            'name' => $data['name'],
            'description' => $data['description'],
            'status' => $data['status'],
            'rules_json' => json_encode($data['rules'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'campaign_id' => $campaignId,
        ]);
    }

    public function deleteOwned(int $campaignId, int $userId, bool $isAdmin): bool
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $sql = 'DELETE FROM campaigns WHERE id = :campaign_id';
            if (!$isAdmin) {
                $sql .= ' AND game_master_id = :user_id';
            }
            $statement = $db->prepare($sql);
            $statement->bindValue('campaign_id', $campaignId, PDO::PARAM_INT);
            if (!$isAdmin) {
                $statement->bindValue('user_id', $userId, PDO::PARAM_INT);
            }
            $statement->execute();
            $deleted = $statement->rowCount() > 0;
            $db->commit();
            return $deleted;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function settings(int $campaignId): array
    {
        $statement = Database::connection()->prepare('SELECT rules_json FROM campaigns WHERE id = :campaign_id');
        $statement->execute(['campaign_id' => $campaignId]);
        $raw = $statement->fetchColumn();
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $settings = json_decode($raw, true);
        if (!is_array($settings)) {
            return [];
        }

        return $settings;
    }

    public function dashboardStats(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT
                (SELECT COUNT(*) FROM campaign_players WHERE campaign_id = :players_campaign_id) AS player_count,
                (SELECT COUNT(*) FROM characters WHERE campaign_id = :active_campaign_id AND status = "active") AS active_characters,
                (SELECT COUNT(*) FROM characters WHERE campaign_id = :injured_campaign_id AND status = "injured") AS injured_characters,
                (SELECT COUNT(*) FROM characters WHERE campaign_id = :missing_campaign_id AND status = "missing") AS missing_characters,
                (SELECT COUNT(*) FROM characters WHERE campaign_id = :dead_campaign_id AND status = "dead") AS dead_characters,
                (SELECT COUNT(*) FROM missions WHERE campaign_id = :active_missions_campaign_id AND status = "active") AS active_missions,
                (SELECT COUNT(*) FROM missions WHERE campaign_id = :completed_missions_campaign_id AND status = "completed") AS completed_missions,
                (SELECT MIN(session_date) FROM sessions WHERE campaign_id = :next_session_campaign_id AND session_date >= CURRENT_DATE) AS next_session'
        );
        $statement->execute([
            'players_campaign_id' => $campaignId,
            'active_campaign_id' => $campaignId,
            'injured_campaign_id' => $campaignId,
            'missing_campaign_id' => $campaignId,
            'dead_campaign_id' => $campaignId,
            'active_missions_campaign_id' => $campaignId,
            'completed_missions_campaign_id' => $campaignId,
            'next_session_campaign_id' => $campaignId,
        ]);
        return $statement->fetch();
    }

    public function recentActivity(int $campaignId, int $limit = 8): array
    {
        $statement = Database::connection()->prepare(
            'SELECT activity_title, activity_detail, activity_date
             FROM (
                SELECT CONCAT("Sessão: ", s.title) AS activity_title,
                       COALESCE(s.summary, "Sessão registrada") AS activity_detail,
                       s.created_at AS activity_date
                FROM sessions s
                WHERE s.campaign_id = :sessions_campaign_id
                UNION ALL
                SELECT CONCAT("Registro: ", sl.log_type),
                       sl.description,
                       sl.created_at
                FROM session_logs sl
                JOIN sessions s ON s.id = sl.session_id
                WHERE s.campaign_id = :logs_campaign_id
                UNION ALL
                SELECT CONCAT("Personagem: ", ch.name),
                       ch.status,
                       ch.created_at
                FROM characters ch
                WHERE ch.campaign_id = :characters_campaign_id
                UNION ALL
                SELECT CONCAT("Operação: ", m.name),
                       m.status,
                       m.created_at
                FROM missions m
                WHERE m.campaign_id = :missions_campaign_id
                UNION ALL
                SELECT CONCAT("Memorial: ", ch.name),
                       COALESCE(d.circumstances, "Registro de morte"),
                       d.created_at
                FROM character_deaths d
                JOIN characters ch ON ch.id = d.character_id
                WHERE d.campaign_id = :deaths_campaign_id
             ) AS activity
             ORDER BY activity_date DESC
             LIMIT :limit'
        );
        $statement->bindValue('sessions_campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('logs_campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('characters_campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('missions_campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('deaths_campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function recentRolls(int $campaignId, int $limit = 6): array
    {
        $statement = Database::connection()->prepare(
            'SELECT dr.expression, dr.total, dr.visibility, dr.rolled_at,
                    u.name AS user_name
             FROM dice_rolls dr
             JOIN users u ON u.id = dr.user_id
             WHERE dr.campaign_id = :campaign_id
             ORDER BY dr.rolled_at DESC
             LIMIT :limit'
        );
        $statement->bindValue('campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }
}
