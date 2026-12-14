<?php

declare(strict_types=1);

final class CampaignInventory
{
    public function items(): array
    {
        return Database::connection()->query('SELECT * FROM items ORDER BY category, name')->fetchAll();
    }

    public function characters(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, name FROM characters WHERE campaign_id = :campaign_id AND status <> "dead" ORDER BY name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function inventory(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ch.id AS character_id, ch.name AS character_name, i.id AS item_id, i.name AS item_name,
                    i.category, ci.quantity, ci.equipped
             FROM characters ch
             JOIN character_inventory ci ON ci.character_id = ch.id
             JOIN items i ON i.id = ci.item_id
             WHERE ch.campaign_id = :campaign_id
             ORDER BY ch.name, i.category, i.name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function createItem(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO items (name, category, description, weight, effects, modifiers, requirements, quantity)
             VALUES (:name, :category, :description, :weight, :effects, :modifiers, :requirements, 1)'
        );
        $statement->execute($data);
        return (int) Database::connection()->lastInsertId();
    }

    public function grant(int $campaignId, int $characterId, int $itemId, int $quantity, int $userId): void
    {
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT inventory_grant');
        }
        try {
            $check = $db->prepare('SELECT id FROM characters WHERE id = :character_id AND campaign_id = :campaign_id FOR UPDATE');
            $check->execute(['character_id' => $characterId, 'campaign_id' => $campaignId]);
            if (!$check->fetchColumn()) {
                throw new DomainException('Personagem não pertence a esta mesa.');
            }
            $itemCheck = $db->prepare('SELECT id FROM items WHERE id = :item_id');
            $itemCheck->execute(['item_id' => $itemId]);
            if (!$itemCheck->fetchColumn()) {
                throw new DomainException('Equipamento não encontrado.');
            }

            $grant = $db->prepare(
                'INSERT INTO character_inventory (character_id, item_id, quantity)
                 VALUES (:character_id, :item_id, :quantity)
                 ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
            );
            $grant->execute(['character_id' => $characterId, 'item_id' => $itemId, 'quantity' => $quantity]);

            $event = $db->prepare(
                'INSERT INTO inventory_events (character_id, item_id, user_id, action, quantity)
                 VALUES (:character_id, :item_id, :user_id, "granted", :quantity)'
            );
            $event->execute([
                'character_id' => $characterId,
                'item_id' => $itemId,
                'user_id' => $userId,
                'quantity' => $quantity,
            ]);
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT inventory_grant');
            }
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT inventory_grant');
                $db->exec('RELEASE SAVEPOINT inventory_grant');
            }
            throw $exception;
        }
    }

    public function update(int $campaignId, int $characterId, int $itemId, int $quantity, bool $equipped, int $userId): bool
    {
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT inventory_update');
        }
        try {
            $statement = $db->prepare(
                'UPDATE character_inventory ci
                 JOIN characters ch ON ch.id = ci.character_id
                 SET ci.quantity = :quantity, ci.equipped = :equipped
                 WHERE ch.campaign_id = :campaign_id AND ci.character_id = :character_id AND ci.item_id = :item_id'
            );
            $statement->execute([
                'quantity' => $quantity,
                'equipped' => $equipped,
                'campaign_id' => $campaignId,
                'character_id' => $characterId,
                'item_id' => $itemId,
            ]);
            $changed = $statement->rowCount() > 0;
            if (!$changed) {
                $check = $db->prepare(
                    'SELECT 1 FROM character_inventory ci
                     JOIN characters ch ON ch.id = ci.character_id
                     WHERE ch.campaign_id = :campaign_id AND ci.character_id = :character_id AND ci.item_id = :item_id'
                );
                $check->execute([
                    'campaign_id' => $campaignId,
                    'character_id' => $characterId,
                    'item_id' => $itemId,
                ]);
                if (!$check->fetchColumn()) {
                    if ($ownsTransaction) {
                        $db->rollBack();
                    } else {
                        $db->exec('ROLLBACK TO SAVEPOINT inventory_update');
                        $db->exec('RELEASE SAVEPOINT inventory_update');
                    }
                    return false;
                }
            }
            if ($changed) {
                $event = $db->prepare(
                    'INSERT INTO inventory_events (character_id, item_id, user_id, action, quantity)
                     VALUES (:character_id, :item_id, :user_id, "updated", :quantity)'
                );
                $event->execute([
                    'character_id' => $characterId,
                    'item_id' => $itemId,
                    'user_id' => $userId,
                    'quantity' => $quantity,
                ]);
            }
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT inventory_update');
            }
            return true;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT inventory_update');
                $db->exec('RELEASE SAVEPOINT inventory_update');
            }
            throw $exception;
        }
    }

    public function remove(int $campaignId, int $characterId, int $itemId, int $userId): bool
    {
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT inventory_remove');
        }
        try {
            $find = $db->prepare(
                'SELECT ci.quantity FROM character_inventory ci
                 JOIN characters ch ON ch.id = ci.character_id
                 WHERE ch.campaign_id = :campaign_id AND ci.character_id = :character_id AND ci.item_id = :item_id
                 FOR UPDATE'
            );
            $find->execute([
                'campaign_id' => $campaignId,
                'character_id' => $characterId,
                'item_id' => $itemId,
            ]);
            $quantity = $find->fetchColumn();
            if ($quantity === false) {
                if ($ownsTransaction) {
                    $db->rollBack();
                } else {
                    $db->exec('ROLLBACK TO SAVEPOINT inventory_remove');
                    $db->exec('RELEASE SAVEPOINT inventory_remove');
                }
                return false;
            }
            $event = $db->prepare(
                'INSERT INTO inventory_events (character_id, item_id, user_id, action, quantity)
                 VALUES (:character_id, :item_id, :user_id, "removed", :quantity)'
            );
            $event->execute([
                'character_id' => $characterId,
                'item_id' => $itemId,
                'user_id' => $userId,
                'quantity' => $quantity,
            ]);
            $delete = $db->prepare('DELETE FROM character_inventory WHERE character_id = :character_id AND item_id = :item_id');
            $delete->execute(['character_id' => $characterId, 'item_id' => $itemId]);
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT inventory_remove');
            }
            return true;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT inventory_remove');
                $db->exec('RELEASE SAVEPOINT inventory_remove');
            }
            throw $exception;
        }
    }

    public function history(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ie.*, ch.name AS character_name, i.name AS item_name, u.name AS user_name
             FROM inventory_events ie
             JOIN characters ch ON ch.id = ie.character_id
             JOIN items i ON i.id = ie.item_id
             JOIN users u ON u.id = ie.user_id
             WHERE ch.campaign_id = :campaign_id
             ORDER BY ie.created_at DESC, ie.id DESC LIMIT 20'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }
}
