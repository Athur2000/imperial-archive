<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Models/Campaign.php';
require BASE_PATH . '/app/Models/DiceRoll.php';

$db = Database::connection();
$masterId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
$roleId = (int) $db->query('SELECT id FROM roles ORDER BY id LIMIT 1')->fetchColumn();
if ($masterId < 1 || $roleId < 1) {
    throw new RuntimeException('Seed a user and a role before running this integration test.');
}

$db->beginTransaction();
try {
    $playerInsert = $db->prepare(
        'INSERT INTO users (name, email, password_hash, role_id)
         VALUES ("Dice test player", :email, :password_hash, :role_id)'
    );
    $playerInsert->execute([
        'email' => 'icc-dice-' . bin2hex(random_bytes(8)) . '@example.invalid',
        'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        'role_id' => $roleId,
    ]);
    $playerId = (int) $db->lastInsertId();
    $campaignId = (new Campaign())->create('Dice privacy test', '', $masterId);
    $db->prepare('INSERT INTO campaign_players (campaign_id, user_id) VALUES (:campaign_id, :user_id)')
        ->execute(['campaign_id' => $campaignId, 'user_id' => $playerId]);

    $rolls = new DiceRoll();
    $baseRoll = [
        'campaign_id' => $campaignId,
        'expression' => '1d20',
        'dice_type' => 'd20',
        'dice_count' => 1,
        'modifier' => 0,
        'mode' => 'normal',
        'individual_results' => [12],
        'total' => 12,
    ];
    $rolls->create($baseRoll + ['user_id' => $masterId, 'visibility' => 'public']);
    $rolls->create($baseRoll + ['user_id' => $masterId, 'visibility' => 'private']);
    $rolls->create($baseRoll + ['user_id' => $masterId, 'visibility' => 'gm']);
    $rolls->create($baseRoll + ['user_id' => $playerId, 'visibility' => 'private']);

    $playerHistory = $rolls->recentForCampaign($campaignId, $playerId, false);
    $masterHistory = $rolls->recentForCampaign($campaignId, $masterId, true);
    $playerVisibilities = array_column($playerHistory, 'visibility');
    if (
        count($playerHistory) !== 2
        || !in_array('public', $playerVisibilities, true)
        || !in_array('private', $playerVisibilities, true)
        || count($masterHistory) !== 4
    ) {
        throw new RuntimeException('Campaign roll history exposed or hid rolls incorrectly.');
    }

    $rolls->clearForCampaign($campaignId);
    if (count($rolls->recentForCampaign($campaignId, $masterId, true)) !== 0) {
        throw new RuntimeException('The campaign roll history was not cleared.');
    }

    echo "CampaignDiceRollTest: OK\n";
} finally {
    $db->rollBack();
}
