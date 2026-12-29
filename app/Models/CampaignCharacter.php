<?php

declare(strict_types=1);

final class CampaignCharacter
{
    public function all(int $campaignId, string $search = '', string $status = '', string $approval = ''): array
    {
        $sql = 'SELECT ch.*, u.name AS player_name, f.name AS faction_name
                FROM characters ch
                JOIN users u ON u.id = ch.user_id
                LEFT JOIN factions f ON f.id = ch.faction_id
                WHERE ch.campaign_id = :campaign_id';
        $params = ['campaign_id' => $campaignId];
        if ($search !== '') {
            $sql .= ' AND (ch.name LIKE :search OR u.name LIKE :search_player)';
            $params['search'] = '%' . $search . '%';
            $params['search_player'] = '%' . $search . '%';
        }
        if (in_array($status, ['active', 'injured', 'missing', 'dead'], true)) {
            $sql .= ' AND ch.status = :status';
            $params['status'] = $status;
        }
        if (in_array($approval, ['pending', 'approved', 'rejected'], true)) {
            $sql .= ' AND ch.approval_status = :approval';
            $params['approval'] = $approval;
        }
        $sql .= ' ORDER BY FIELD(ch.approval_status, "pending", "approved", "rejected"), ch.name';
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        $characters = $statement->fetchAll();
        foreach ($characters as &$character) {
            $this->hydrateMissingFaction($campaignId, $character);
        }
        unset($character);
        return $characters;
    }

    public function players(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT u.id, u.name, u.email
             FROM campaign_players cp
             JOIN users u ON u.id = cp.user_id
             WHERE cp.campaign_id = :campaign_id AND u.active = TRUE
             ORDER BY u.name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function forPlayerInCampaign(int $campaignId, int $userId): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT ch.*, f.name AS faction_name, f.image_path AS faction_image
             FROM characters ch
             LEFT JOIN factions f ON f.id = ch.faction_id
             WHERE ch.campaign_id = :campaign_id AND ch.user_id = :user_id
             ORDER BY ch.id
             LIMIT 1'
        );
        $statement->execute(['campaign_id' => $campaignId, 'user_id' => $userId]);
        $character = $statement->fetch();
        if (!$character) {
            return null;
        }
        $this->hydrateMissingFaction($campaignId, $character);
        return $character;
    }

    public function approvedForMission(int $campaignId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT ch.id, ch.name, u.name AS player_name FROM characters ch
             JOIN users u ON u.id = ch.user_id
             WHERE ch.campaign_id = :campaign_id AND ch.approval_status = "approved"
             ORDER BY ch.name'
        );
        $statement->execute(['campaign_id' => $campaignId]);
        return $statement->fetchAll();
    }

    public function factions(): array
    {
        $factions = Database::connection()->query(
            'SELECT id, name, category FROM factions
             WHERE status IN ("available", "restricted")
             ORDER BY category, name'
        )->fetchAll();
        if ($factions !== []) {
            return $factions;
        }

        return array_map(static function (array $faction): array {
            return [
                'id' => (int) $faction['id'],
                'name' => $faction['name'],
                'category' => $faction['category'],
            ];
        }, StaticFactionCatalog::all());
    }

    private function hydrateMissingFaction(int $campaignId, array &$character): void
    {
        if ((int) ($character['faction_id'] ?? 0) > 0
            && is_string($character['faction_name'] ?? null)
            && trim($character['faction_name']) !== '') {
            return;
        }
        $roleName = trim((string) ($character['role_name'] ?? ''));
        if ($roleName === '') {
            return;
        }
        $factionName = null;
        $factionId = null;
        $roleHints = [
            'Adeptus Astartes' => ['marine', 'devastador', 'apotecário', 'apotecario', 'bibliotecário', 'bibliotecario', 'tecnomarine', 'batedor ou vanguard'],
            'Astra Militarum' => ['infantaria', 'blindado', 'lasgun', 'atirador de elite', 'oficial de regimento'],
            'Adepta Sororitas' => ['irmã', 'irma', 'repentia', 'serafim', 'hospitaleira', 'dialogus', 'canonesa', 'retributora'],
            'Adeptus Mechanicus' => ['skitarii', 'sicarian', 'enginseer', 'tecnossacerdote', 'tecno-sacerdote', 'kataphron', 'electro-sacerdote'],
            'Adeptus Custodes' => ['custódio', 'custodio', 'warden', 'allarus', 'shield-captain', 'vexilus'],
            'Inquisição' => ['inquisidor', 'interrogador', 'acólito', 'acolito', 'operativo', 'psíquico sancionado', 'psiquico sancionado'],
            'Officio Assassinorum' => ['vindicare', 'callidus', 'eversor', 'culexus'],
            'Imperial Knights' => ['knight', 'armiger'],
            'Thousand Sons' => ['feiticeiro', 'warp', 'ritualista', 'cabalista', 'rubrica', 'tzaangor', 'scarab occult'],
        ];
        $normalizedRole = mb_strtolower($roleName);
        foreach ($roleHints as $hintFactionName => $hints) {
            foreach ($hints as $hint) {
                if (str_contains($normalizedRole, mb_strtolower($hint))) {
                    foreach ($this->factions() as $faction) {
                        if ((string) $faction['name'] === $hintFactionName) {
                            $factionName = $hintFactionName;
                            $factionId = (int) $faction['id'];
                            break 2;
                        }
                    }
                }
            }
        }
        if ($factionId === null) {
        foreach ($this->factions() as $faction) {
            if (FactionRoleCatalog::allows((string) $faction['name'], $roleName)) {
                $factionName = (string) $faction['name'];
                $factionId = (int) $faction['id'];
                break;
            }
        }
        }
        if ($factionId === null) {
            return;
        }
        $statement = Database::connection()->prepare(
            'UPDATE characters SET faction_id = :faction_id
             WHERE id = :character_id AND campaign_id = :campaign_id'
        );
        $statement->execute([
            'faction_id' => $factionId,
            'character_id' => (int) $character['id'],
            'campaign_id' => $campaignId,
        ]);
        $character['faction_id'] = $factionId;
        $character['faction_name'] = $factionName;
    }

    public function create(int $campaignId, array $data): int
    {
        $db = Database::connection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) {
            $db->beginTransaction();
        } else {
            $db->exec('SAVEPOINT character_create');
        }
        try {
            $member = $db->prepare(
                'SELECT user_id FROM campaign_players
                 WHERE campaign_id = :campaign_id AND user_id = :user_id FOR UPDATE'
            );
            $member->execute(['campaign_id' => $campaignId, 'user_id' => $data['user_id']]);
            if (!$member->fetchColumn()) {
                throw new DomainException('O jogador não participa desta mesa.');
            }
            if ($this->forPlayerInCampaign($campaignId, (int) $data['user_id']) !== null) {
                throw new DomainException('Cada jogador pode ter apenas uma ficha nesta mesa.');
            }

            $factionName = is_string($data['faction_name'] ?? null) ? trim((string) $data['faction_name']) : '';
            if ($factionName !== '') {
                $factionLookup = $db->prepare(
                    'SELECT id FROM factions
                     WHERE name = :name AND status IN ("available", "restricted")
                     LIMIT 1'
                );
                $factionLookup->execute(['name' => $factionName]);
                $databaseFactionId = $factionLookup->fetchColumn();
                if ($databaseFactionId === false) {
                    $data['faction_id'] = null;
                } else {
                    $data['faction_id'] = (int) $databaseFactionId;
                }
            } elseif (!empty($data['faction_id'])) {
                $factionLookup = $db->prepare(
                    'SELECT id FROM factions
                     WHERE id = :id AND status IN ("available", "restricted")
                     LIMIT 1'
                );
                $factionLookup->execute(['id' => $data['faction_id']]);
                if (!$factionLookup->fetchColumn()) {
                    throw new DomainException('Esta facção não está disponível no banco da campanha.');
                }
            }

            $availableColumns = [];
            foreach ($db->query('SHOW COLUMNS FROM characters')->fetchAll() as $column) {
                $availableColumns[(string) $column['Field']] = true;
            }
            $values = [
                'user_id' => $data['user_id'],
                'campaign_id' => $campaignId,
                'faction_id' => $data['faction_id'],
                'name' => $data['name'],
                'portrait' => $data['portrait'] ?? null,
                'origin' => $data['origin'],
                'role_name' => $data['role_name'],
                'rank_name' => $data['rank_name'],
                'age' => $data['age'],
                'backstory' => $data['backstory'],
                'personality' => $data['personality'],
                'objectives' => $data['objectives'],
                'status' => $data['status'],
                'wound_points' => $data['wound_points'],
                'corruption_points' => $data['corruption_points'],
                'experience_points' => $data['experience_points'],
                'strength' => $data['strength'] ?? 0,
                'defense' => $data['defense'] ?? 0,
                'accuracy' => $data['accuracy'] ?? 0,
                'intelligence' => $data['intelligence'] ?? 0,
                'perception' => $data['perception'] ?? 0,
                'determination' => $data['determination'] ?? 0,
                'initiative' => $data['initiative'] ?? 0,
                'mobility' => $data['mobility'] ?? 0,
                'resistance' => $data['resistance'] ?? 0,
                'luck' => $data['luck'] ?? 0,
                'stealth' => $data['stealth'] ?? 0,
                'sanity_current' => $data['sanity_current'] ?? 100,
                'sanity_max' => $data['sanity_max'] ?? 100,
                'faith' => $data['faith'] ?? 0,
                'fury_current' => $data['fury_current'] ?? 0,
                'fury_max' => $data['fury_max'] ?? 100,
            ];
            foreach (array_keys($values) as $column) {
                if (!isset($availableColumns[$column])) {
                    unset($values[$column]);
                }
            }
            $insertColumns = array_keys($values);
            $escapedColumns = array_map(
                static fn(string $column): string => '`' . str_replace('`', '``', $column) . '`',
                $insertColumns
            );
            $placeholders = array_map(
                static fn(string $column): string => ':' . $column,
                $insertColumns
            );
            $statement = $db->prepare(
                'INSERT INTO characters (' . implode(', ', $escapedColumns)
                . ') VALUES (' . implode(', ', $placeholders) . ')'
            );
            $statement->execute($values);
            $characterId = (int) $db->lastInsertId();
            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->exec('RELEASE SAVEPOINT character_create');
            }
            return $characterId;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $db->inTransaction()) {
                $db->rollBack();
            } elseif (!$ownsTransaction) {
                $db->exec('ROLLBACK TO SAVEPOINT character_create');
                $db->exec('RELEASE SAVEPOINT character_create');
            }
            if ($exception instanceof PDOException
                && ((int) ($exception->errorInfo[1] ?? 0) === 1062)) {
                $existing = $this->forPlayerInCampaign(
                    $campaignId,
                    (int) $data['user_id']
                );
                if ($existing !== null) {
                    return (int) $existing['id'];
                }
            }
            throw $exception;
        }
    }

    public function update(int $campaignId, int $characterId, array $data): bool
    {
        $member = Database::connection()->prepare(
            'SELECT 1 FROM campaign_players WHERE campaign_id = :campaign_id AND user_id = :user_id'
        );
        $member->execute(['campaign_id' => $campaignId, 'user_id' => $data['user_id']]);
        if (!$member->fetchColumn()) {
            throw new DomainException('O jogador não participa desta mesa.');
        }
        $duplicate = Database::connection()->prepare(
            'SELECT 1 FROM characters
             WHERE campaign_id = :campaign_id AND user_id = :user_id AND id <> :character_id'
        );
        $duplicate->execute([
            'campaign_id' => $campaignId,
            'user_id' => $data['user_id'],
            'character_id' => $characterId,
        ]);
        if ($duplicate->fetchColumn()) {
            throw new DomainException('Cada jogador pode ter apenas uma ficha nesta mesa.');
        }
        $db = Database::connection();
        $vitals = $db->prepare(
            'SELECT * FROM characters
             WHERE campaign_id = :campaign_id AND id = :character_id'
        );
        $vitals->execute(['campaign_id' => $campaignId, 'character_id' => $characterId]);
        $maximums = $vitals->fetch();
        if (!$maximums) {
            return false;
        }
        $vitalValues = [];
        foreach (['life', 'vigor'] as $vital) {
            $current = $data[$vital . '_current'] ?? null;
            $maximum = $data[$vital . '_max'] ?? null;
            if (($maximum === null && $current !== null)
                || ($current === null && $maximum !== null)
                || ($maximum !== null && $current !== null && $current > (int) $maximum)) {
                throw new DomainException('O valor atual de Vida ou Vigor precisa estar entre zero e o máximo rolado.');
            }
            $vitalValues[$vital . '_current'] = $current;
            $vitalValues[$vital . '_max'] = $maximum;
        }
        $fields = [
            'strength', 'defense', 'accuracy', 'intelligence', 'perception', 'determination',
            'initiative', 'mobility', 'resistance', 'luck', 'stealth',
            'sanity_current', 'sanity_max', 'faith', 'fury_current', 'fury_max',
            'life_current', 'life_max', 'vigor_current', 'vigor_max',
            'wound_points', 'corruption_points', 'experience_points',
        ];
        $portraitUpdate = isset($data['portrait']) && is_string($data['portrait'])
            ? ', portrait = :portrait'
            : '';
        $statement = Database::connection()->prepare(
            'UPDATE characters
             SET user_id = :user_id, faction_id = :faction_id, name = :name, origin = :origin, role_name = :role_name,
                 rank_name = :rank_name, age = :age, backstory = :backstory, personality = :personality,
                 objectives = :objectives, status = :status, wound_points = :wound_points,
                 corruption_points = :corruption_points, experience_points = :experience_points,
                 life_current = :life_current, life_max = :life_max,
                 vigor_current = :vigor_current, vigor_max = :vigor_max,
                 strength = :strength, defense = :defense, accuracy = :accuracy,
                 intelligence = :intelligence, perception = :perception, determination = :determination,
                 initiative = :initiative, mobility = :mobility, resistance = :resistance,
                 luck = :luck, stealth = :stealth,
                 sanity_current = :sanity_current, sanity_max = :sanity_max, faith = :faith,
                 fury_current = :fury_current, fury_max = :fury_max' . $portraitUpdate . '
             WHERE campaign_id = :campaign_id AND id = :character_id'
        );
        $params = [
            'user_id' => $data['user_id'],
            'faction_id' => $data['faction_id'],
            'name' => $data['name'],
            'origin' => $data['origin'],
            'role_name' => $data['role_name'],
            'rank_name' => $data['rank_name'],
            'age' => $data['age'],
            'backstory' => $data['backstory'],
            'personality' => $data['personality'],
            'objectives' => $data['objectives'],
            'status' => $data['status'],
            'wound_points' => $data['wound_points'],
            'corruption_points' => $data['corruption_points'],
            'experience_points' => $data['experience_points'],
            'life_current' => $vitalValues['life_current'],
            'life_max' => $vitalValues['life_max'],
            'vigor_current' => $vitalValues['vigor_current'],
            'vigor_max' => $vitalValues['vigor_max'],
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'strength' => $data['strength'] ?? 0,
            'defense' => $data['defense'] ?? 0,
            'accuracy' => $data['accuracy'] ?? 0,
            'intelligence' => $data['intelligence'] ?? 0,
            'perception' => $data['perception'] ?? 0,
            'determination' => $data['determination'] ?? 0,
            'initiative' => $data['initiative'] ?? 0,
            'mobility' => $data['mobility'] ?? 0,
            'resistance' => $data['resistance'] ?? 0,
            'luck' => $data['luck'] ?? 0,
            'stealth' => $data['stealth'] ?? 0,
            'sanity_current' => $data['sanity_current'] ?? 100,
            'sanity_max' => $data['sanity_max'] ?? 100,
            'faith' => $data['faith'] ?? 0,
            'fury_current' => $data['fury_current'] ?? 0,
            'fury_max' => $data['fury_max'] ?? 100,
        ];
        if (isset($data['portrait']) && is_string($data['portrait'])) {
            $params['portrait'] = $data['portrait'];
        }
        $statement->execute($params);
        $newValues = $params;
        foreach ($fields as $field) {
            $old = $maximums[$field] ?? null;
            $new = $field === 'life_current'
                ? $vitalValues['life_current']
                : ($field === 'life_max'
                    ? $vitalValues['life_max']
                    : ($field === 'vigor_current'
                        ? $vitalValues['vigor_current']
                        : ($field === 'vigor_max'
                            ? $vitalValues['vigor_max']
                            : ($newValues[$field] ?? null))));
            if ((string) $old !== (string) $new) {
                $this->logStatusChange($campaignId, $characterId, (int) ($data['changed_by'] ?? 0), $field, $old, $new);
            }
        }
        return $statement->rowCount() > 0 || $this->existsInCampaign($campaignId, $characterId);
    }

    public function updateRejectedPlayerCharacter(int $campaignId, int $characterId, int $userId, array $data): bool
    {
        $existing = Database::connection()->prepare(
            'SELECT faction_id FROM characters
             WHERE id = :character_id AND campaign_id = :campaign_id
               AND user_id = :user_id AND approval_status = "rejected"'
        );
        $existing->execute([
            'character_id' => $characterId,
            'campaign_id' => $campaignId,
            'user_id' => $userId,
        ]);
        $existingFactionId = $existing->fetchColumn();
        if ($existingFactionId === false) {
            return false;
        }
        $factionChanged = $existingFactionId === null
            || (int) $existingFactionId !== (int) $data['faction_id'];
        $resetVitals = $factionChanged
            ? ', life_current = NULL, life_max = NULL, vigor_current = NULL, vigor_max = NULL'
            : '';
        $portraitUpdate = isset($data['portrait']) && is_string($data['portrait'])
            ? ', portrait = :portrait'
            : '';
        $statement = Database::connection()->prepare(
            'UPDATE characters
             SET faction_id = :faction_id, name = :name, origin = :origin, role_name = :role_name,
                 rank_name = :rank_name, age = :age, backstory = :backstory,
                 personality = :personality, objectives = :objectives' . $resetVitals . $portraitUpdate . ', approval_status = "pending"
             WHERE id = :character_id AND campaign_id = :campaign_id
               AND user_id = :user_id AND approval_status = "rejected"'
        );
        $params = [
            'faction_id' => $data['faction_id'],
            'name' => $data['name'],
            'origin' => $data['origin'],
            'role_name' => $data['role_name'],
            'rank_name' => $data['rank_name'],
            'age' => $data['age'],
            'backstory' => $data['backstory'],
            'personality' => $data['personality'],
            'objectives' => $data['objectives'],
            'character_id' => $characterId,
            'campaign_id' => $campaignId,
            'user_id' => $userId,
        ];
        if (isset($data['portrait']) && is_string($data['portrait'])) {
            $params['portrait'] = $data['portrait'];
        }
        $statement->execute($params);
        if ($statement->rowCount() > 0) {
            return true;
        }
        $check = Database::connection()->prepare(
            'SELECT 1 FROM characters
             WHERE id = :character_id AND campaign_id = :campaign_id
               AND user_id = :user_id AND approval_status = "pending"'
        );
        $check->execute([
            'character_id' => $characterId,
            'campaign_id' => $campaignId,
            'user_id' => $userId,
        ]);
        return (bool) $check->fetchColumn();
    }

    public function resetPendingVitals(int $campaignId, array $factionIds): void
    {
        $factionIds = array_values(array_unique(array_filter(
            array_map('intval', $factionIds),
            static fn(int $factionId): bool => $factionId > 0
        )));
        if ($factionIds === []) {
            return;
        }

        $placeholders = [];
        $params = ['campaign_id' => $campaignId];
        foreach ($factionIds as $index => $factionId) {
            $placeholder = 'faction_' . $index;
            $placeholders[] = ':' . $placeholder;
            $params[$placeholder] = $factionId;
        }
        $statement = Database::connection()->prepare(
            'UPDATE characters
             SET life_current = NULL, life_max = NULL, vigor_current = NULL, vigor_max = NULL
             WHERE campaign_id = :campaign_id AND approval_status = "pending"
               AND faction_id IN (' . implode(', ', $placeholders) . ')'
        );
        $statement->execute($params);
    }

    public function setApproval(int $campaignId, int $characterId, string $approval): bool
    {
        if (!in_array($approval, ['pending', 'approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Status de aprovação inválido.');
        }
        $statement = Database::connection()->prepare(
            'UPDATE characters SET approval_status = :approval
             WHERE campaign_id = :campaign_id AND id = :character_id'
        );
        $statement->execute([
            'approval' => $approval,
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
        ]);
        return $statement->rowCount() > 0 || $this->existsInCampaign($campaignId, $characterId);
    }

    public function setVitalRoll(
        int $campaignId,
        int $characterId,
        int $userId,
        string $vital,
        int $total
    ): bool {
        $columns = [
            'life' => ['life_current', 'life_max'],
            'vigor' => ['vigor_current', 'vigor_max'],
        ];
        if (!isset($columns[$vital]) || $total < 1 || $total > 11000) {
            throw new InvalidArgumentException('Atributo ou resultado de rolagem inválido.');
        }
        [$currentColumn, $maximumColumn] = $columns[$vital];
        $statement = Database::connection()->prepare(
            "UPDATE characters
             SET {$currentColumn} = :current_value, {$maximumColumn} = :maximum_value
             WHERE campaign_id = :campaign_id AND id = :character_id AND user_id = :user_id
               AND approval_status IN ('pending', 'approved')
               AND {$maximumColumn} IS NULL"
        );
        $statement->execute([
            'current_value' => $total,
            'maximum_value' => $total,
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'user_id' => $userId,
        ]);
        if ($statement->rowCount() > 0) {
            return true;
        }
        $check = Database::connection()->prepare(
            "SELECT 1 FROM characters
             WHERE campaign_id = :campaign_id AND id = :character_id AND user_id = :user_id
               AND {$currentColumn} = :current_value AND {$maximumColumn} = :maximum_value
               AND approval_status = 'pending'"
        );
        $check->execute([
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'user_id' => $userId,
            'current_value' => $total,
            'maximum_value' => $total,
        ]);
        return (bool) $check->fetchColumn();
    }

    public function wounds(int $campaignId, int $characterId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, description, severity, effects, created_at, updated_at
             FROM character_critical_wounds
             WHERE campaign_id = :campaign_id AND character_id = :character_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['campaign_id' => $campaignId, 'character_id' => $characterId]);
        return $statement->fetchAll();
    }

    public function addWound(int $campaignId, int $characterId, int $createdBy, array $data): int
    {
        if (!$this->existsInCampaign($campaignId, $characterId)) {
            throw new DomainException('Personagem não encontrado nesta mesa.');
        }
        $statement = Database::connection()->prepare(
            'INSERT INTO character_critical_wounds
             (character_id, campaign_id, description, severity, effects, created_by)
             VALUES (:character_id, :campaign_id, :description, :severity, :effects, :created_by)'
        );
        $statement->execute([
            'character_id' => $characterId,
            'campaign_id' => $campaignId,
            'description' => $data['description'],
            'severity' => $data['severity'],
            'effects' => $data['effects'],
            'created_by' => $createdBy,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateWound(int $campaignId, int $characterId, int $woundId, array $data): bool
    {
        $statement = Database::connection()->prepare(
            'UPDATE character_critical_wounds
             SET description = :description, severity = :severity, effects = :effects
             WHERE campaign_id = :campaign_id AND character_id = :character_id AND id = :wound_id'
        );
        $statement->execute([
            'description' => $data['description'],
            'severity' => $data['severity'],
            'effects' => $data['effects'],
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'wound_id' => $woundId,
        ]);
        return $statement->rowCount() > 0 || $this->woundExists($campaignId, $characterId, $woundId);
    }

    public function removeWound(int $campaignId, int $characterId, int $woundId): bool
    {
        $statement = Database::connection()->prepare(
            'DELETE FROM character_critical_wounds
             WHERE campaign_id = :campaign_id AND character_id = :character_id AND id = :wound_id'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'wound_id' => $woundId,
        ]);
        return $statement->rowCount() > 0;
    }

    public function history(int $campaignId, int $characterId, int $limit = 50): array
    {
        $statement = Database::connection()->prepare(
            'SELECT h.field_name, h.old_value, h.new_value, h.created_at, u.name AS changed_by_name
             FROM character_status_history h
             JOIN users u ON u.id = h.changed_by
             WHERE h.campaign_id = :campaign_id AND h.character_id = :character_id
             ORDER BY h.created_at DESC, h.id DESC
             LIMIT :limit'
        );
        $statement->bindValue('campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue('character_id', $characterId, PDO::PARAM_INT);
        $statement->bindValue('limit', max(1, min(200, $limit)), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    private function logStatusChange(
        int $campaignId,
        int $characterId,
        int $changedBy,
        string $field,
        mixed $old,
        mixed $new
    ): void {
        if ($changedBy < 1) {
            return;
        }
        $statement = Database::connection()->prepare(
            'INSERT INTO character_status_history
             (campaign_id, character_id, changed_by, field_name, old_value, new_value)
             VALUES (:campaign_id, :character_id, :changed_by, :field_name, :old_value, :new_value)'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'changed_by' => $changedBy,
            'field_name' => $field,
            'old_value' => $old === null ? null : (string) $old,
            'new_value' => $new === null ? null : (string) $new,
        ]);
    }

    private function woundExists(int $campaignId, int $characterId, int $woundId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM character_critical_wounds
             WHERE campaign_id = :campaign_id AND character_id = :character_id AND id = :wound_id'
        );
        $statement->execute([
            'campaign_id' => $campaignId,
            'character_id' => $characterId,
            'wound_id' => $woundId,
        ]);
        return (bool) $statement->fetchColumn();
    }

    private function existsInCampaign(int $campaignId, int $characterId): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT 1 FROM characters WHERE id = :character_id AND campaign_id = :campaign_id'
        );
        $statement->execute(['character_id' => $characterId, 'campaign_id' => $campaignId]);
        return (bool) $statement->fetchColumn();
    }
}
