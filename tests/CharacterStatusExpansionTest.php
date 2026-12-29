<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignCharacter.php';

$db = Database::connection();
$masterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
$playerRoleId = (int) $db->query('SELECT id FROM roles WHERE name = "player"')->fetchColumn();
$factionId = (int) $db->query('SELECT id FROM factions ORDER BY id LIMIT 1')->fetchColumn();
if ($masterId < 1 || $playerRoleId < 1 || $factionId < 1) {
    throw new RuntimeException('Seed a master, player role, and faction before running this test.');
}

$db->beginTransaction();
try {
    $userInsert = $db->prepare(
        'INSERT INTO users (name, email, password_hash, role_id)
         VALUES ("Status test player", :email, :password_hash, :role_id)'
    );
    $userInsert->execute([
        'email' => 'status-' . bin2hex(random_bytes(8)) . '@example.invalid',
        'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'role_id' => $playerRoleId,
    ]);
    $playerId = (int) $db->lastInsertId();
    $campaignId = (new Campaign())->create('Character status test', '', $masterId);
    $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
        ->execute(['campaign_id' => $campaignId, 'user_id' => $playerId]);

    $model = new CampaignCharacter();
    $data = [
        'user_id' => $playerId,
        'faction_id' => $factionId,
        'name' => 'Status test character',
        'origin' => '',
        'role_name' => '',
        'rank_name' => '',
        'age' => '',
        'backstory' => '',
        'personality' => '',
        'objectives' => '',
        'status' => 'active',
        'wound_points' => 0,
        'corruption_points' => 12,
        'experience_points' => 0,
        'strength' => 40,
        'defense' => 35,
        'accuracy' => 38,
        'intelligence' => 42,
        'perception' => 31,
        'determination' => 44,
        'initiative' => 29,
        'mobility' => 33,
        'resistance' => 36,
        'luck' => 20,
        'stealth' => 27,
        'sanity_current' => 80,
        'sanity_max' => 100,
        'faith' => 50,
        'fury_current' => 25,
        'fury_max' => 100,
    ];
    $characterId = $model->create($campaignId, $data);
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ((int) $character['strength'] !== 40
        || (int) $character['corruption_points'] !== 12
        || (int) $character['sanity_current'] !== 80
        || (int) $character['fury_max'] !== 100) {
        throw new RuntimeException('Expanded status values were not persisted on character creation.');
    }

    $model->update($campaignId, $characterId, array_merge($data, [
        'faction_id' => $factionId,
        'changed_by' => $masterId,
        'life_current' => 75,
        'life_max' => 100,
        'vigor_current' => 40,
        'vigor_max' => 50,
        'sanity_current' => 65,
        'corruption_points' => 18,
    ]));
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ((int) $character['sanity_current'] !== 65
        || (int) $character['corruption_points'] !== 18
        || (int) $character['life_current'] !== 75
        || (int) $character['life_max'] !== 100
        || (int) $character['vigor_current'] !== 40
        || (int) $character['vigor_max'] !== 50) {
        throw new RuntimeException('Master status and vital updates were not persisted.');
    }
    if ($model->history($campaignId, $characterId) === []) {
        throw new RuntimeException('Status history was not recorded.');
    }

    $woundId = $model->addWound($campaignId, $characterId, $masterId, [
        'description' => 'Perna lesionada',
        'severity' => 'grave',
        'effects' => 'Mobilidade reduzida',
    ]);
    $wounds = $model->wounds($campaignId, $characterId);
    if (count($wounds) !== 1 || (int) $wounds[0]['id'] !== $woundId) {
        throw new RuntimeException('Critical wound was not persisted.');
    }
    if (!$model->updateWound($campaignId, $characterId, $woundId, [
        'description' => 'Perna gravemente lesionada',
        'severity' => 'critica',
        'effects' => 'Mobilidade comprometida',
    ]) || !$model->removeWound($campaignId, $characterId, $woundId)
        || $model->wounds($campaignId, $characterId) !== []) {
        throw new RuntimeException('Critical wound update/removal failed.');
    }

    echo "CharacterStatusExpansionTest: OK\n";
} finally {
    $db->rollBack();
}
