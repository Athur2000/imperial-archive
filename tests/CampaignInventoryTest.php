<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/CampaignInventory.php';

$db = Database::connection();
$userId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if ($userId < 1) {
    throw new RuntimeException('Create a user before running this integration test.');
}

$db->beginTransaction();
try {
    $campaignId = (new Campaign())->create('Inventory test campaign', '', $userId);
    $character = $db->prepare(
        'INSERT INTO characters (user_id, campaign_id, name) VALUES (:user_id, :campaign_id, "Inventory test character")'
    );
    $character->execute(['user_id' => $userId, 'campaign_id' => $campaignId]);
    $characterId = (int) $db->lastInsertId();
    $model = new CampaignInventory();
    $itemId = $model->createItem([
        'name' => 'Inventory test item',
        'category' => 'test',
        'description' => '',
        'weight' => null,
        'effects' => '',
        'modifiers' => '',
        'requirements' => '',
    ]);

    $model->grant($campaignId, $characterId, $itemId, 2, $userId);
    if (!$model->update($campaignId, $characterId, $itemId, 5, true, $userId)) {
        throw new RuntimeException('An inventory update was not applied.');
    }
    if (!$model->update($campaignId, $characterId, $itemId, 5, true, $userId)) {
        throw new RuntimeException('An unchanged inventory row was reported as missing.');
    }
    $history = $model->history($campaignId);
    if (count($history) !== 2 || (int) $history[0]['quantity'] !== 5) {
        throw new RuntimeException('Inventory changes were not audited correctly.');
    }
    if (!$model->remove($campaignId, $characterId, $itemId, $userId)
        || $model->remove($campaignId, $characterId, $itemId, $userId)) {
        throw new RuntimeException('Inventory removal did not report the expected result.');
    }
    $history = $model->history($campaignId);
    if (count($history) !== 3 || $history[0]['action'] !== 'removed' || (int) $history[0]['quantity'] !== 5) {
        throw new RuntimeException('Inventory removal was not recorded with the prior quantity.');
    }

    echo "CampaignInventoryTest: OK\n";
} finally {
    $db->rollBack();
}
