<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignMission.php';
require BASE_PATH . '/app/Models/CampaignNpc.php';
require BASE_PATH . '/app/Models/CampaignCharacter.php';

$db = Database::connection();
$userId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if ($userId < 1) {
    throw new RuntimeException('Create a user before running this integration test.');
}

$db->beginTransaction();
try {
    $campaignId = (new Campaign())->create('Mission relation test', '', $userId);
    $npcId = (new CampaignNpc())->create($campaignId, [
        'faction_id' => null,
        'name' => 'Relation test NPC',
        'npc_type' => 'contact',
        'description' => '',
        'history' => '',
        'personality' => '',
        'objectives' => '',
        'skills' => '',
        'equipment' => '',
        'status' => 'active',
        'visibility' => 'participants',
    ]);
    $characterInsert = $db->prepare(
        'INSERT INTO characters (user_id, campaign_id, name, approval_status)
         VALUES (:user_id, :campaign_id, "Relation test character", "approved")'
    );
    $characterInsert->execute(['user_id' => $userId, 'campaign_id' => $campaignId]);
    $characterId = (int) $db->lastInsertId();

    $missionData = [
        'name' => 'Relation test operation',
        'code' => '',
        'description' => '',
        'objective' => '',
        'secondary_objectives' => '',
        'location' => '',
        'threat_level' => '',
        'enemy_faction_id' => null,
        'rewards' => '',
        'consequences' => '',
        'status' => 'pending',
        'visibility' => 'participants',
        'npc_ids' => [$npcId],
        'character_ids' => [$characterId],
    ];
    $model = new CampaignMission();
    $missionId = $model->create($campaignId, $missionData);
    $missions = $model->all($campaignId);
    if (
        count($missions) !== 1
        || (int) $missions[0]['id'] !== $missionId
        || (int) $missions[0]['npc_ids'] !== $npcId
        || (int) $missions[0]['character_ids'] !== $characterId
        || $missions[0]['npc_names'] !== 'Relation test NPC'
        || $missions[0]['character_names'] !== 'Relation test character'
    ) {
        throw new RuntimeException('Mission relationships were not saved or listed correctly.');
    }

    $missionData['npc_ids'] = [];
    $missionData['character_ids'] = [];
    $missionData['result'] = 'Completed safely';
    if (!$model->update($campaignId, $missionId, $missionData)) {
        throw new RuntimeException('An existing mission update was reported as missing.');
    }
    $updated = $model->all($campaignId)[0];
    if ($updated['npc_ids'] !== null || $updated['character_ids'] !== null || $updated['result'] !== 'Completed safely') {
        throw new RuntimeException('Mission relationships were not updated correctly.');
    }

    echo "CampaignMissionRelationsTest: OK\n";
} finally {
    $db->rollBack();
}
