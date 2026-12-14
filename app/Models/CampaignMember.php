<?php

declare(strict_types=1);

final class CampaignMember
{
    public function findForPlayer(int $campaignId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.id, c.name, c.description, c.status, gm.name AS game_master_name
             FROM campaign_players cp
             JOIN campaigns c ON c.id = cp.campaign_id
             JOIN users gm ON gm.id = c.game_master_id
             WHERE cp.campaign_id = :campaign_id AND cp.user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['campaign_id' => $campaignId, 'user_id' => $userId]);
        $campaign = $statement->fetch();
        return $campaign ?: null;
    }

    public function campaignsForPlayer(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.id, c.name, c.description, c.status, gm.name AS game_master_name,
                    (SELECT COUNT(*) FROM characters ch
                     WHERE ch.campaign_id = c.id AND ch.user_id = cp.user_id) AS character_count
             FROM campaign_players cp
             JOIN campaigns c ON c.id = cp.campaign_id
             JOIN users gm ON gm.id = c.game_master_id
             WHERE cp.user_id = :user_id
             ORDER BY c.updated_at DESC, c.id DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function charactersForPlayer(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ch.id, ch.campaign_id, ch.name, ch.status, ch.approval_status,
                    f.name AS faction_name
             FROM characters ch
             LEFT JOIN factions f ON f.id = ch.faction_id
             JOIN campaign_players cp ON cp.campaign_id = ch.campaign_id AND cp.user_id = ch.user_id
             WHERE ch.user_id = :user_id
             ORDER BY ch.name'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function all(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.id, u.name, u.email, cp.joined_at,
                    (SELECT COUNT(*) FROM characters ch WHERE ch.user_id = u.id AND ch.campaign_id = cp.campaign_id) AS character_count
             FROM campaign_players cp JOIN users u ON u.id = cp.user_id
             WHERE cp.campaign_id = :campaign_id ORDER BY u.name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function addByEmail(int $campaignId, string $email): void
    {
        $find = Database::connection()->prepare(
            'SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND u.active = TRUE AND r.name = "player" LIMIT 1'
        );
        $find->execute(['email' => mb_strtolower($email)]);
        $userId = $find->fetchColumn();
        if (!$userId) {
            throw new DomainException('Não foi encontrado um jogador ativo com esse e-mail.');
        }
        $statement = Database::connection()->prepare(
            'INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)'
        );
        $statement->execute(['campaign_id' => $campaignId, 'user_id' => $userId]);
    }

    public function remove(int $campaignId, int $userId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM campaign_players WHERE campaign_id = :campaign_id AND user_id = :user_id'
        );
        $statement->execute(['campaign_id' => $campaignId, 'user_id' => $userId]);
        return $statement->rowCount() > 0;
    }

    public function invite(int $campaignId, int $createdBy): string
    {
        $token = bin2hex(random_bytes(16));
        $statement = Database::connection()->prepare(
            'INSERT INTO campaign_invites (campaign_id, token_hash, created_by, expires_at)
             VALUES (:campaign_id, :token_hash, :created_by, DATE_ADD(NOW(), INTERVAL 7 DAY))'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'token_hash' => hash('sha256', $token),
            'created_by' => $createdBy,
        ]);
        return $token;
    }

    public function joinByInvite(string $token, int $userId): int
    {
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT campaign_invite_join');
        }
        try {
            $find = $db->prepare(
                'SELECT ci.id, ci.campaign_id
                 FROM campaign_invites ci
                 WHERE ci.token_hash = :token_hash
                   AND ci.used_at IS NULL
                   AND ci.expires_at > NOW()
                 FOR UPDATE'
            );
            $find->execute(['token_hash' => hash('sha256', $token)]);
            $invite = $find->fetch();
            if (!$invite) {
                throw new DomainException('O convite é inválido, expirou ou já foi usado.');
            }
            $role = $db->prepare(
                'SELECT r.name FROM users u JOIN roles r ON r.id = u.role_id
                 WHERE u.id = :user_id AND u.active = TRUE'
            );
            $role->execute(['user_id' => $userId]);
            if ($role->fetchColumn() !== 'player') {
                throw new DomainException('Somente contas de jogador podem entrar por convite.');
            }
            $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
                ->execute(['campaign_id' => $invite['campaign_id'], 'user_id' => $userId]);
            $db->prepare('UPDATE campaign_invites SET used_at = NOW() WHERE id = :id')
                ->execute(['id' => $invite['id']]);
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT campaign_invite_join');
            }
            return (int) $invite['campaign_id'];
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT campaign_invite_join');
                $db->exec('RELEASE SAVEPOINT campaign_invite_join');
            }
            throw $exception;
        }
    }
}
