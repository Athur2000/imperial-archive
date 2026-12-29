<?php

declare(strict_types=1);

final class DiceRoll
{
    public function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO dice_rolls
             (user_id, campaign_id, expression, dice_type, dice_count, modifier, mode, visibility, individual_results, total, rolled_at)
             VALUES
             (:user_id, :campaign_id, :expression, :dice_type, :dice_count, :modifier, :mode, :visibility, :individual_results, :total, CURRENT_TIMESTAMP)'
        );
        $statement->execute([
            'user_id' => $data['user_id'],
            'campaign_id' => $data['campaign_id'],
            'expression' => $data['expression'],
            'dice_type' => $data['dice_type'],
            'dice_count' => $data['dice_count'],
            'modifier' => $data['modifier'],
            'mode' => $data['mode'],
            'visibility' => $data['visibility'],
            'individual_results' => json_encode($data['individual_results'], JSON_UNESCAPED_UNICODE),
            'total' => $data['total'],
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function recentForUser(int $userId, int $limit = 20): array
    {
        $statement = Database::connection()->prepare(
            'SELECT dr.*, u.name AS user_name
             FROM dice_rolls dr
             JOIN users u ON u.id = dr.user_id
             WHERE dr.campaign_id IS NULL AND (dr.visibility = "public" OR dr.user_id = :user_id)
             ORDER BY dr.rolled_at DESC LIMIT :limit'
        );
        $statement->bindValue('user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function recentForCampaign(int $campaignId, int $userId, bool $isGameMaster, int $limit = 30): array
    {
        $sql = 'SELECT dr.*, u.name AS user_name
                FROM dice_rolls dr
                JOIN users u ON u.id = dr.user_id
                WHERE dr.campaign_id = :campaign_id';
        if (!$isGameMaster) {
            $sql .= ' AND (dr.visibility = "public" OR dr.user_id = :user_id)';
        }
        $sql .= ' ORDER BY dr.rolled_at DESC LIMIT :limit';
        $statement = Database::connection()->prepare($sql);
        $statement->bindValue('campaign_id', $campaignId, PDO::PARAM_INT);
        if (!$isGameMaster) {
            $statement->bindValue('user_id', $userId, PDO::PARAM_INT);
        }
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function clearForCampaign(int $campaignId): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM dice_rolls WHERE campaign_id = :campaign_id'
        );
        $statement->execute(['campaign_id' => $campaignId]);
    }

    public function clearForUser(int $userId): void
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM dice_rolls WHERE user_id = :user_id AND campaign_id IS NULL'
        );
        $statement->execute(['user_id' => $userId]);
    }
}
