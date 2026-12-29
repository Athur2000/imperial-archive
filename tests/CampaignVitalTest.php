<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignCharacter.php';

$db = Database::connection();
$masterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
$playerRoleId = (int) $db->query('SELECT id FROM roles WHERE name = "player"')->fetchColumn();
$factionIds = [];
foreach ($db->query('SELECT id, name FROM factions') as $faction) {
    $factionIds[$faction['name']] = (int) $faction['id'];
}
if ($masterId < 1 || $playerRoleId < 1 || !isset($factionIds['Thousand Sons'], $factionIds['Adeptus Astartes'])) {
    throw new RuntimeException('Seed a master, player role, and test factions before running this test.');
}

$db->beginTransaction();
try {
    $userInsert = $db->prepare(
        'INSERT INTO users (name, email, password_hash, role_id)
         VALUES ("Vital test player", :email, :password_hash, :role_id)'
    );
    $userInsert->execute([
        'email' => 'icc-vitals-' . bin2hex(random_bytes(8)) . '@example.invalid',
        'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'role_id' => $playerRoleId,
    ]);
    $playerId = (int) $db->lastInsertId();
    $campaignId = (new Campaign())->create('Campaign vital test', '', $masterId);
    (new Campaign())->updateSettings($campaignId, [
        'name' => 'Campaign vital test',
        'description' => '',
        'status' => 'active',
        'rules' => [
            'privacy' => 'private',
            'allowed_factions' => [],
            'editable_fields' => [],
            'vital_dice_by_faction' => [
                (string) $factionIds['Thousand Sons'] => ['life' => '1d10+2', 'vigor' => '2d6+3'],
            ],
            'vital_dice_by_faction_name' => [
                'Thousand Sons' => ['life' => '1d10+2', 'vigor' => '2d6+3'],
            ],
        ],
    ]);
    $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
        ->execute(['campaign_id' => $campaignId, 'user_id' => $playerId]);

    $model = new CampaignCharacter();
    $characterData = [
        'user_id' => $playerId,
        'faction_id' => $factionIds['Thousand Sons'],
        'name' => 'Vital test character',
        'origin' => '',
        'role_name' => '',
        'rank_name' => '',
        'age' => '',
        'backstory' => '',
        'personality' => '',
        'objectives' => '',
        'status' => 'active',
        'wound_points' => 0,
        'corruption_points' => 0,
        'experience_points' => 0,
    ];
    $characterId = $model->create($campaignId, $characterData);

    if ($model->setVitalRoll($campaignId, $characterId, $playerId, 'life', 12) !== true
        || $model->setVitalRoll($campaignId, $characterId, $playerId, 'vigor', 8) !== true
        || $model->setVitalRoll($campaignId, $characterId, $playerId, 'life', 10)) {
        throw new RuntimeException('Pending players could not roll vitals or a vital reroll was allowed.');
    }

    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ((int) $character['life_current'] !== 12 || (int) $character['life_max'] !== 12
        || (int) $character['vigor_current'] !== 8 || (int) $character['vigor_max'] !== 8) {
        throw new RuntimeException('Vital rolls did not set both current and maximum values.');
    }

    $model->resetPendingVitals($campaignId, [$factionIds['Adeptus Astartes']]);
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ((int) $character['life_max'] !== 12 || (int) $character['vigor_max'] !== 8) {
        throw new RuntimeException('Changing another faction reset unrelated pending rolls.');
    }
    $model->resetPendingVitals($campaignId, [$factionIds['Thousand Sons']]);
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ($character['life_max'] !== null || $character['vigor_max'] !== null) {
        throw new RuntimeException('Changed faction rules did not reset pending rolls.');
    }
    $model->setVitalRoll($campaignId, $characterId, $playerId, 'life', 10);
    $model->setVitalRoll($campaignId, $characterId, $playerId, 'vigor', 8);

    if (!$model->setApproval($campaignId, $characterId, 'approved')) {
        throw new RuntimeException('The completed character could not be approved.');
    }
    if ($model->setVitalRoll($campaignId, $characterId, $playerId, 'life', 9)) {
        throw new RuntimeException('An approved character was allowed to reroll an assigned vital.');
    }
    $model->update($campaignId, $characterId, array_merge($characterData, [
        'faction_id' => $factionIds['Adeptus Astartes'],
        'life_current' => 10,
        'vigor_current' => 8,
    ]));
    $character = $model->forPlayerInCampaign($campaignId, $playerId);
    if ($character['life_max'] !== null || $character['vigor_max'] !== null) {
        throw new RuntimeException('Changing a character faction did not clear its old vital rolls.');
    }

    $secondCampaignId = (new Campaign())->create('Unrolled vital test', '', $masterId);
    $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
        ->execute(['campaign_id' => $secondCampaignId, 'user_id' => $playerId]);
    $secondCharacterData = array_merge($characterData, [
        'faction_id' => $factionIds['Thousand Sons'],
        'name' => 'Unrolled vital character',
    ]);
    $unrolledCharacterId = $model->create($secondCampaignId, $secondCharacterData);
    if (!$model->setApproval($secondCampaignId, $unrolledCharacterId, 'approved')) {
        throw new RuntimeException('A character with manually assigned vitals by the GM could not be approved.');
    }
    $model->setApproval($secondCampaignId, $unrolledCharacterId, 'rejected');
    $secondCharacterData['faction_id'] = $factionIds['Adeptus Astartes'];
    if (!$model->updateRejectedPlayerCharacter($secondCampaignId, $unrolledCharacterId, $playerId, $secondCharacterData)) {
        throw new RuntimeException('The rejected character could not be resubmitted after changing faction.');
    }
    $character = $model->forPlayerInCampaign($secondCampaignId, $playerId);
    if ($character['approval_status'] !== 'pending'
        || $character['life_max'] !== null || $character['vigor_max'] !== null) {
        throw new RuntimeException('Changing faction while resubmitting did not clear stale vital rolls.');
    }

    echo "CampaignVitalTest: OK\n";
} finally {
    $db->rollBack();
}
